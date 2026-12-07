<?php

namespace App\Modules\SpaWellness\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class ResourceBookingEngine
{
    /**
     * Create a time-slot booking in UTC while enforcing:
     * - Resource active & non-expired license/certificate check
     * - Zero double-booking overlap on primary & secondary resources
     * - Spa health form requirement
     *
     * @param  array{
     *     department: string,
     *     resource_id: int,
     *     secondary_resource_id?: int|null,
     *     guest_type: string,
     *     room_no?: string|null,
     *     guest_name: string,
     *     service_name: string,
     *     start_utc: string,
     *     end_utc: string,
     *     amount_cents: int,
     *     commission_cents?: int,
     *     charged_to_folio?: bool,
     *     health_form_signed?: bool
     * }  $data
     */
    public function bookSlot(int $tenantId, array $data, string $actorName): object
    {
        $resource = DB::table('bookable_resources')
            ->where('tenant_id', $tenantId)
            ->where('id', (int) $data['resource_id'])
            ->first();

        if (! $resource) {
            throw new RuntimeException('Selected resource not found.');
        }

        if ($resource->status !== 'available') {
            throw new RuntimeException("Resource {$resource->name} is currently {$resource->status} and cannot be booked.");
        }

        if ($resource->doc_expiry_date && $resource->doc_expiry_date < date('Y-m-d')) {
            throw new RuntimeException("Resource {$resource->name} has expired license/certification ({$resource->doc_expiry_date}).");
        }

        if ($data['department'] === 'spa' && empty($data['health_form_signed'])) {
            throw new RuntimeException('Spa treatment cannot be booked without a signed Guest Health Profile & Contraindication check.');
        }

        $startUtc = $data['start_utc'];
        $endUtc = $data['end_utc'];

        if (strtotime($endUtc) <= strtotime($startUtc)) {
            throw new RuntimeException('End time must be after start time.');
        }

        // Check UTC overlap on primary or secondary resource
        $resourceIds = array_values(array_filter([
            (int) $data['resource_id'],
            isset($data['secondary_resource_id']) ? (int) $data['secondary_resource_id'] : null,
        ]));

        $conflict = DB::table('resource_bookings')
            ->where('tenant_id', $tenantId)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where(function ($q) use ($resourceIds): void {
                $q->whereIn('resource_id', $resourceIds)
                    ->orWhereIn('secondary_resource_id', $resourceIds);
            })
            ->where('start_utc', '<', $endUtc)
            ->where('end_utc', '>', $startUtc)
            ->first();

        if ($conflict) {
            throw new RuntimeException("Double-booking conflict! Resource already reserved under {$conflict->booking_ref} ({$conflict->start_utc} – {$conflict->end_utc} UTC).");
        }

        return DB::transaction(function () use ($tenantId, $data, $resource, $actorName) {
            $seq = DB::table('resource_bookings')->where('tenant_id', $tenantId)->count() + 1;
            $prefix = strtoupper(substr($data['department'], 0, 3));
            $ref = sprintf('%s-%s-%04d', $prefix, date('Ym'), $seq);
            $now = now();

            $id = DB::table('resource_bookings')->insertGetId([
                'tenant_id' => $tenantId,
                'booking_ref' => $ref,
                'department' => $data['department'],
                'resource_id' => (int) $data['resource_id'],
                'secondary_resource_id' => $data['secondary_resource_id'] ?? null,
                'guest_type' => $data['guest_type'] ?? 'in_house',
                'room_no' => $data['room_no'] ?? null,
                'guest_name' => $data['guest_name'],
                'service_name' => $data['service_name'],
                'start_utc' => $data['start_utc'],
                'end_utc' => $data['end_utc'],
                'amount_cents' => (int) $data['amount_cents'],
                'commission_cents' => (int) ($data['commission_cents'] ?? 0),
                'charged_to_folio' => (bool) ($data['charged_to_folio'] ?? false),
                'health_form_signed' => (bool) ($data['health_form_signed'] ?? true),
                'status' => 'confirmed',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->logAudit($tenantId, $actorName, $data['department'], 'booking.created', $ref, "Booked {$resource->name} for {$data['guest_name']} ({$data['service_name']})");

            return DB::table('resource_bookings')->where('id', $id)->first();
        });
    }

    public function logAudit(int $tenantId, string $actorName, string $department, string $action, ?string $entityRef, string $summary): void
    {
        DB::table('leisure_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'actor_name' => $actorName,
            'department' => $department,
            'action' => $action,
            'entity_ref' => $entityRef,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }
}

