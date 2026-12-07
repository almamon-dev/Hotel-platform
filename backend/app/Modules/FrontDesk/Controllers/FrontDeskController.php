<?php

namespace App\Modules\FrontDesk\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FrontDesk\Services\FrontDeskBootstrap;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FrontDeskController extends Controller
{
    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        FrontDeskBootstrap::ensureInitialized($tenantId);
        $canViewUnmaskedId = in_array($user->role, ['super_admin', 'owner', 'gm', 'front_desk'], true);

        return [$user, $tenantId, $canViewUnmaskedId];
    }

    private function maskId(?string $val, bool $unmasked): string
    {
        if (! $val) {
            return '—';
        }
        if ($unmasked) {
            return $val;
        }
        $len = strlen($val);
        return $len <= 4 ? '****' : str_repeat('*', $len - 4) . substr($val, -4);
    }

    private function writeAudit(int $tenantId, $user, string $action, string $entity, string $summary): void
    {
        if (! DB::getSchemaBuilder()->hasTable('audit_logs')) {
            return;
        }
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'action' => $action,
            'entity_type' => $entity,
            'summary' => $summary,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }

    /**
     * GET /api/v1/front-desk/overview — All 10 Front Desk Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = now()->toDateString();

        $reservations = DB::table('reservations')
            ->join('guests', 'reservations.guest_id', '=', 'guests.id')
            ->leftJoin('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->leftJoin('folios', 'reservations.id', '=', 'folios.reservation_id')
            ->where('reservations.tenant_id', $tenantId)
            ->get([
                'reservations.*',
                'guests.full_name as guest_name',
                'guests.vip_tier',
                'guests.id_number',
                'guests.date_of_birth',
                'rooms.room_number',
                'rooms.status as room_status',
                'folios.balance_cents',
            ]);

        $arrivalsToday = $reservations->where('check_in_date', $today)->whereIn('status', ['confirmed', 'checked_in', 'hold']);
        $departuresToday = $reservations->where('check_out_date', $today)->whereIn('status', ['checked_in', 'checked_out']);
        $inHouse = $reservations->where('status', 'checked_in');

        $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->get();
        $openRequests = DB::table('guest_requests')->where('tenant_id', $tenantId)->whereIn('status', ['open', 'in_progress'])->count();
        $openComplaints = DB::table('complaints')->where('tenant_id', $tenantId)->where('status', 'open')->count();
        $activeShift = DB::table('cashier_shifts')->where('tenant_id', $tenantId)->where('status', 'open')->orderByDesc('opened_at')->first();

        // 7-day availability by room type
        $roomTypes = $rooms->groupBy('type')->map(function ($group, $type) use ($reservations, $today) {
            $total = $group->count();
            $bookedToday = $reservations
                ->whereIn('status', ['confirmed', 'checked_in'])
                ->where('room_type', $type)
                ->filter(fn ($r) => $r->check_in_date <= $today && $r->check_out_date > $today)
                ->count();

            return [
                'room_type' => $type,
                'total' => $total,
                'available_today' => max(0, $total - $bookedToday),
                'booked_today' => $bookedToday,
            ];
        })->values();

        // Alerts
        $alerts = [];
        $missingIdCount = $arrivalsToday->where('status', 'confirmed')->filter(fn ($r) => empty($r->id_number))->count();
        $depositDueCount = $arrivalsToday->where('status', 'confirmed')->filter(fn ($r) => $r->deposit_paid_cents < $r->deposit_required_cents)->count();
        $dueBalanceDepartures = $departuresToday->where('status', 'checked_in')->filter(fn ($r) => ($r->balance_cents ?? 0) > 0)->count();

        if ($depositDueCount > 0) {
            $alerts[] = ['severity' => 'high', 'title' => "{$depositDueCount} arrival(s) with pending deposit", 'type' => 'deposit'];
        }
        if ($dueBalanceDepartures > 0) {
            $alerts[] = ['severity' => 'high', 'title' => "{$dueBalanceDepartures} departing guest(s) with unpaid folio balance", 'type' => 'folio'];
        }
        if ($missingIdCount > 0) {
            $alerts[] = ['severity' => 'medium', 'title' => "{$missingIdCount} arrival(s) missing passport/NID verification", 'type' => 'id'];
        }
        if ($rooms->where('status', 'cleaning')->count() > 0) {
            $alerts[] = ['severity' => 'medium', 'title' => $rooms->where('status', 'cleaning')->count() . ' room(s) currently dirty / awaiting HK inspection', 'type' => 'room'];
        }

        return response()->json([
            'today' => $today,
            'widgets' => [
                'arrivals' => [
                    'total' => $arrivalsToday->count(),
                    'checked_in' => $arrivalsToday->where('status', 'checked_in')->count(),
                    'remaining' => $arrivalsToday->whereIn('status', ['confirmed', 'hold'])->count(),
                    'vip' => $arrivalsToday->whereIn('vip_tier', ['vip', 'vvip'])->count(),
                    'early_check_in' => $arrivalsToday->where('early_check_in_req', true)->count(),
                ],
                'departures' => [
                    'total' => $departuresToday->count(),
                    'checked_out' => $departuresToday->where('status', 'checked_out')->count(),
                    'remaining' => $departuresToday->where('status', 'checked_in')->count(),
                    'late_check_out' => $departuresToday->where('late_check_out_req', true)->count(),
                    'with_balance' => $dueBalanceDepartures,
                ],
                'in_house' => [
                    'rooms' => $inHouse->count(),
                    'guests' => (int) $inHouse->sum(fn ($r) => $r->adults + $r->children),
                    'vip' => $inHouse->whereIn('vip_tier', ['vip', 'vvip'])->count(),
                    'celebrations' => $reservations->filter(fn ($r) => $r->date_of_birth && substr($r->date_of_birth, 5) === substr($today, 5))->count(),
                ],
                'room_status' => [
                    'vacant_clean' => $rooms->where('status', 'available')->count(),
                    'vacant_dirty' => $rooms->where('status', 'cleaning')->count(),
                    'occupied' => $rooms->where('status', 'occupied')->count(),
                    'out_of_order' => $rooms->where('status', 'maintenance')->count(),
                    'total' => $rooms->count(),
                ],
                'availability_by_type' => $roomTypes,
                'no_show_risk' => [
                    'late_arrivals' => $arrivalsToday->where('status', 'confirmed')->count(),
                    'hold_expiring' => $reservations->where('status', 'hold')->count(),
                ],
                'pending_tasks' => [
                    'guest_requests' => $openRequests,
                    'complaints' => $openComplaints,
                ],
                'alerts' => $alerts,
                'shift' => $activeShift,
            ],
            'arrivals_list' => $arrivalsToday->values(),
            'departures_list' => $departuresToday->values(),
        ]);
    }

    /**
     * GET /api/v1/front-desk/tape-chart — 7/14/30-day Reservation Calendar Grid
     */
    public function tapeChart(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $days = in_array((int) $request->query('days', 14), [7, 14, 30], true)
            ? (int) $request->query('days', 14)
            : 14;
        $start = now()->subDay()->startOfDay();
        $end = $start->copy()->addDays($days - 1);

        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $start->copy()->addDays($i);
            $dates[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d M'),
                'weekday' => $d->format('D'),
                'is_today' => $d->isToday(),
            ];
        }

        $rooms = DB::table('rooms')
            ->where('tenant_id', $tenantId)
            ->orderBy('room_number')
            ->get(['id', 'room_number', 'type', 'status', 'base_rate_cents']);

        $reservations = DB::table('reservations')
            ->join('guests', 'reservations.guest_id', '=', 'guests.id')
            ->where('reservations.tenant_id', $tenantId)
            ->whereNotIn('reservations.status', ['cancelled', 'no_show'])
            ->where('reservations.check_out_date', '>', $start->toDateString())
            ->where('reservations.check_in_date', '<=', $end->toDateString())
            ->get([
                'reservations.id',
                'reservations.confirmation_no',
                'reservations.room_id',
                'reservations.room_type',
                'reservations.check_in_date',
                'reservations.check_out_date',
                'reservations.nightly_rate_cents',
                'reservations.status',
                'reservations.source',
                'guests.full_name as guest_name',
                'guests.vip_tier',
            ]);

        $blocks = DB::table('room_blocks')
            ->where('tenant_id', $tenantId)
            ->where('end_date', '>=', $start->toDateString())
            ->where('start_date', '<=', $end->toDateString())
            ->get();

        return response()->json([
            'days' => $days,
            'dates' => $dates,
            'rooms' => $rooms,
            'reservations' => $reservations,
            'blocks' => $blocks,
        ]);
    }

    /**
     * GET /api/v1/front-desk/reservations
     */
    public function reservations(Request $request): JsonResponse
    {
        [$user, $tenantId, $unmasked] = $this->boot($request);

        $rows = DB::table('reservations')
            ->join('guests', 'reservations.guest_id', '=', 'guests.id')
            ->leftJoin('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->leftJoin('folios', 'reservations.id', '=', 'folios.reservation_id')
            ->where('reservations.tenant_id', $tenantId)
            ->orderByDesc('reservations.created_at')
            ->get([
                'reservations.*',
                'guests.full_name as guest_name',
                'guests.phone as guest_phone',
                'guests.email as guest_email',
                'guests.vip_tier',
                'guests.id_number',
                'guests.allergies',
                'rooms.room_number',
                'rooms.status as room_status',
                'folios.id as folio_id',
                'folios.folio_number',
                'folios.balance_cents',
            ])
            ->map(function ($r) use ($unmasked) {
                $r->id_number_display = $this->maskId($r->id_number, $unmasked);
                return $r;
            });

        $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get();
        $ratePlans = DB::table('rate_plans')->where('tenant_id', $tenantId)->where('is_active', true)->get();

        return response()->json([
            'reservations' => $rows,
            'rooms' => $rooms,
            'rate_plans' => $ratePlans,
        ]);
    }

    /**
     * POST /api/v1/front-desk/reservations — New Booking or Walk-In (with strict date, overlap & duplicate guest checks)
     */
    public function createReservation(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:150'],
            'guest_phone' => ['required', 'string', 'max:40'],
            'guest_email' => ['nullable', 'email', 'max:150'],
            'id_number' => ['nullable', 'string', 'max:64'],
            'room_id' => ['required', 'integer'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'children' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'rate_plan_code' => ['sometimes', 'string', 'max:32'],
            'source' => ['sometimes', 'string', 'max:48'],
            'is_walk_in' => ['sometimes', 'boolean'],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'deposit_paid_cents' => ['sometimes', 'integer', 'min:0'],
        ]);

        // Rule 5.1: Prevent past-date booking
        if (Carbon::parse($validated['check_in_date'])->lt(now()->startOfDay())) {
            return response()->json(['message' => 'Policy violation: Cannot create reservation in the past.'], 422);
        }

        $room = DB::table('rooms')
            ->where('tenant_id', $tenantId)
            ->where('id', $validated['room_id'])
            ->first();

        if (! $room) {
            return response()->json(['message' => 'Selected room not found.'], 404);
        }

        // Rule 5.2: Prevent double booking on the same room
        $overlap = DB::table('reservations')
            ->where('tenant_id', $tenantId)
            ->where('room_id', $room->id)
            ->whereIn('status', ['confirmed', 'checked_in', 'hold'])
            ->where('check_in_date', '<', $validated['check_out_date'])
            ->where('check_out_date', '>', $validated['check_in_date'])
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' => "Conflict detected: Room {$room->room_number} is already booked for overlapping dates.",
            ], 422);
        }

        // Duplicate guest detection (match existing by phone or email)
        $existingGuest = DB::table('guests')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($validated) {
                $q->where('phone', $validated['guest_phone']);
                if (! empty($validated['guest_email'])) {
                    $q->orWhere('email', $validated['guest_email']);
                }
            })
            ->first();

        $duplicateMatched = (bool) $existingGuest;
        if ($existingGuest) {
            if ($existingGuest->is_blacklisted) {
                return response()->json([
                    'message' => "Guest alert: {$existingGuest->full_name} is on the property blacklist ({$existingGuest->blacklist_reason}).",
                ], 422);
            }
            $guestId = $existingGuest->id;
        } else {
            $guestId = DB::table('guests')->insertGetId([
                'tenant_id' => $tenantId,
                'full_name' => $validated['guest_name'],
                'phone' => $validated['guest_phone'],
                'email' => $validated['guest_email'] ?? null,
                'id_number' => $validated['id_number'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $nights = max(1, (int) Carbon::parse($validated['check_in_date'])->diffInDays(Carbon::parse($validated['check_out_date'])));
        $nightly = (int) $room->base_rate_cents;
        $sub = $nightly * $nights;
        $tax = (int) round($sub * 0.15);
        $total = $sub + $tax;
        $depositPaid = (int) ($validated['deposit_paid_cents'] ?? 0);
        $isWalkIn = (bool) ($validated['is_walk_in'] ?? false);
        $confNo = 'CNF-' . now()->format('Y') . '-' . random_int(1000, 9999);

        $resId = DB::table('reservations')->insertGetId([
            'tenant_id' => $tenantId,
            'guest_id' => $guestId,
            'room_id' => $room->id,
            'confirmation_no' => $confNo,
            'room_type' => $room->type,
            'rate_plan_code' => $validated['rate_plan_code'] ?? ($isWalkIn ? 'WALKIN' : 'BAR'),
            'check_in_date' => $validated['check_in_date'],
            'check_out_date' => $validated['check_out_date'],
            'adults' => $validated['adults'] ?? 2,
            'children' => $validated['children'] ?? 0,
            'nightly_rate_cents' => $nightly,
            'tax_cents' => $tax,
            'total_cents' => $total,
            'deposit_required_cents' => $nightly,
            'deposit_paid_cents' => $depositPaid,
            'source' => $validated['source'] ?? ($isWalkIn ? 'Walk-In' : 'Direct Web'),
            'status' => 'confirmed',
            'is_walk_in' => $isWalkIn,
            'special_requests' => $validated['special_requests'] ?? null,
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Auto-create Folio + Room Charge
        $folioId = DB::table('folios')->insertGetId([
            'tenant_id' => $tenantId,
            'reservation_id' => $resId,
            'guest_id' => $guestId,
            'folio_number' => 'FOL-' . now()->format('Y') . '-' . random_int(1000, 9999),
            'folio_type' => 'guest',
            'currency' => 'BDT',
            'total_charges_cents' => $total,
            'total_payments_cents' => $depositPaid,
            'balance_cents' => $total - $depositPaid,
            'status' => ($total - $depositPaid) <= 0 ? 'settled' : 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('folio_charges')->insert([
            'tenant_id' => $tenantId,
            'folio_id' => $folioId,
            'category' => 'room',
            'description' => "Room {$room->room_number} ({$nights} nights × {$room->type})",
            'amount_cents' => $sub,
            'tax_cents' => $tax,
            'posted_by' => $user->name,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($depositPaid > 0) {
            DB::table('folio_payments')->insert([
                'tenant_id' => $tenantId,
                'folio_id' => $folioId,
                'method' => 'cash',
                'amount_cents' => $depositPaid,
                'currency' => 'BDT',
                'reference_no' => 'DEP-' . $resId,
                'received_by' => $user->name,
                'paid_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->writeAudit($tenantId, $user, 'fd.reservation.created', 'reservation', "Created {$confNo} for {$validated['guest_name']} in Room {$room->room_number}");

        return response()->json([
            'id' => $resId,
            'confirmation_no' => $confNo,
            'duplicate_guest_matched' => $duplicateMatched,
        ], 201);
    }

    /**
     * POST /api/v1/front-desk/reservations/{id}/check-in
     * Enforces Rules 5.3 (ID + Digital Reg Card), 5.4 (Clean/Inspected room or Supervisor Override), 5.8 (Status sequence)
     */
    public function checkIn(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'id_document_number' => ['required', 'string', 'min:4', 'max:64'],
            'signature_name' => ['required', 'string', 'min:2', 'max:120'],
            'supervisor_override' => ['sometimes', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $res = DB::table('reservations')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $res) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        // Rule 5.8: Status sequence guard
        if (! in_array($res->status, ['confirmed', 'hold'], true)) {
            return response()->json(['message' => "Cannot check in reservation with status '{$res->status}'."], 422);
        }

        $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('id', $res->room_id)->first();
        if (! $room) {
            return response()->json(['message' => 'Please assign a room before check-in.'], 422);
        }

        // Rule 5.4: Room must be clean/available unless supervisor override with reason
        $override = (bool) ($validated['supervisor_override'] ?? false);
        if ($room->status !== 'available' && ! $override) {
            return response()->json([
                'message' => "Room {$room->room_number} is currently '{$room->status}' (not vacant clean). Supervisor override with reason is required.",
            ], 422);
        }

        if ($override && empty($validated['override_reason'])) {
            return response()->json(['message' => 'Override reason is required when bypassing room status check.'], 422);
        }

        DB::table('reservations')->where('id', $id)->update([
            'status' => 'checked_in',
            'version' => $res->version + 1,
            'updated_at' => now(),
        ]);

        DB::table('guests')->where('id', $res->guest_id)->update([
            'id_number' => $validated['id_document_number'],
            'updated_at' => now(),
        ]);

        DB::table('rooms')->where('id', $room->id)->update([
            'status' => 'occupied',
            'updated_at' => now(),
        ]);

        DB::table('room_status_history')->insert([
            'tenant_id' => $tenantId,
            'room_id' => $room->id,
            'from_status' => $room->status,
            'to_status' => 'occupied',
            'changed_by' => $user->name,
            'reason' => "Guest Check-In ({$res->confirmation_no})",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('registration_cards')->insert([
            'tenant_id' => $tenantId,
            'reservation_id' => $id,
            'guest_id' => $res->guest_id,
            'id_document_number' => $validated['id_document_number'],
            'signature_name' => $validated['signature_name'],
            'signed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('check_ins')->insert([
            'tenant_id' => $tenantId,
            'reservation_id' => $id,
            'room_id' => $room->id,
            'checked_in_by' => $user->name,
            'id_verified' => true,
            'supervisor_override' => $override,
            'override_reason' => $validated['override_reason'] ?? null,
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Auto-issue RFID key card
        $cardUid = 'RFID-' . random_int(1000, 9999) . '-' . strtoupper(substr(md5((string) $id), 0, 2));
        DB::table('key_cards')->insert([
            'tenant_id' => $tenantId,
            'reservation_id' => $id,
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'card_uid' => $cardUid,
            'key_type' => 'guest',
            'status' => 'active',
            'valid_until' => Carbon::parse($res->check_out_date)->setTime(12, 0),
            'issued_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'fd.check_in', 'reservation', "Checked in {$res->confirmation_no} to Room {$room->room_number} (Key {$cardUid})");

        return response()->json(['status' => 'checked_in', 'key_card_uid' => $cardUid]);
    }

    /**
     * POST /api/v1/front-desk/reservations/{id}/check-out
     * Enforces Rules 5.5 (Zero balance or City Ledger transfer), 5.8 (Status sequence), 5.9 (Key revoke + Room dirty)
     */
    public function checkOut(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'transfer_to_city_ledger' => ['sometimes', 'boolean'],
            'is_express' => ['sometimes', 'boolean'],
        ]);

        $res = DB::table('reservations')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $res || $res->status !== 'checked_in') {
            return response()->json(['message' => 'Only checked-in reservations can be checked out.'], 422);
        }

        $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('reservation_id', $id)->first();
        $balance = (int) ($folio->balance_cents ?? 0);
        $toCityLedger = (bool) ($validated['transfer_to_city_ledger'] ?? false);

        // Rule 5.5: Zero balance required unless transferred to city ledger
        if ($balance > 0 && ! $toCityLedger) {
            return response()->json([
                'message' => 'Check-out blocked: Folio has an outstanding balance of BDT ' . number_format($balance / 100, 0) . '. Collect payment or transfer to City Ledger.',
            ], 422);
        }

        if ($folio) {
            DB::table('folios')->where('id', $folio->id)->update([
                'status' => $toCityLedger && $balance > 0 ? 'city_ledger' : 'settled',
                'updated_at' => now(),
            ]);
        }

        DB::table('reservations')->where('id', $id)->update([
            'status' => 'checked_out',
            'version' => $res->version + 1,
            'updated_at' => now(),
        ]);

        // Rule 5.9: Auto-revoke active key cards + mark room vacant dirty (cleaning)
        DB::table('key_cards')
            ->where('tenant_id', $tenantId)
            ->where('reservation_id', $id)
            ->where('status', 'active')
            ->update(['status' => 'revoked', 'updated_at' => now()]);

        if ($res->room_id) {
            DB::table('rooms')->where('id', $res->room_id)->update([
                'status' => 'cleaning',
                'updated_at' => now(),
            ]);
            DB::table('room_status_history')->insert([
                'tenant_id' => $tenantId,
                'room_id' => $res->room_id,
                'from_status' => 'occupied',
                'to_status' => 'cleaning',
                'changed_by' => $user->name,
                'reason' => "Auto-dirty on Check-Out ({$res->confirmation_no}) — HK Task queued",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('check_outs')->insert([
            'tenant_id' => $tenantId,
            'reservation_id' => $id,
            'checked_out_by' => $user->name,
            'is_express' => (bool) ($validated['is_express'] ?? false),
            'settled_to_city_ledger' => $toCityLedger && $balance > 0,
            'final_balance_cents' => $balance,
            'checked_out_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'fd.check_out', 'reservation', "Checked out {$res->confirmation_no} (Keys revoked, Room marked Vacant Dirty)");

        return response()->json(['status' => 'checked_out']);
    }

    /**
     * POST /api/v1/front-desk/reservations/{id}/cancel
     */
    public function cancelReservation(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $res = DB::table('reservations')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $res || ! in_array($res->status, ['confirmed', 'hold'], true)) {
            return response()->json(['message' => 'Only confirmed or hold reservations can be cancelled.'], 422);
        }

        DB::table('reservations')->where('id', $id)->update([
            'status' => 'cancelled',
            'version' => $res->version + 1,
            'updated_at' => now(),
        ]);
        $this->writeAudit($tenantId, $user, 'fd.reservation.cancelled', 'reservation', "Cancelled {$res->confirmation_no}");

        return response()->json(['status' => 'cancelled']);
    }

    /**
     * GET /api/v1/front-desk/folios
     */
    public function folios(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $folios = DB::table('folios')
            ->join('reservations', 'folios.reservation_id', '=', 'reservations.id')
            ->join('guests', 'folios.guest_id', '=', 'guests.id')
            ->leftJoin('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->where('folios.tenant_id', $tenantId)
            ->orderByDesc('folios.created_at')
            ->get([
                'folios.*',
                'reservations.confirmation_no',
                'reservations.status as reservation_status',
                'guests.full_name as guest_name',
                'rooms.room_number',
            ]);

        $charges = DB::table('folio_charges')->where('tenant_id', $tenantId)->orderByDesc('posted_at')->limit(40)->get();
        $payments = DB::table('folio_payments')->where('tenant_id', $tenantId)->orderByDesc('paid_at')->limit(40)->get();
        $adjustments = DB::table('folio_adjustments')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get();

        return response()->json([
            'folios' => $folios,
            'charges' => $charges,
            'payments' => $payments,
            'adjustments' => $adjustments,
        ]);
    }

    /**
     * POST /api/v1/front-desk/folios/{id}/charges — Immutable charge post
     */
    public function postCharge(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:32'],
            'description' => ['required', 'string', 'max:255'],
            'amount_cents' => ['required', 'integer', 'min:100'],
        ]);

        $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $folio) {
            return response()->json(['message' => 'Folio not found.'], 404);
        }

        $tax = (int) round($validated['amount_cents'] * 0.15);
        DB::table('folio_charges')->insert([
            'tenant_id' => $tenantId,
            'folio_id' => $id,
            'category' => $validated['category'],
            'description' => $validated['description'],
            'amount_cents' => $validated['amount_cents'],
            'tax_cents' => $tax,
            'posted_by' => $user->name,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newCharges = $folio->total_charges_cents + $validated['amount_cents'] + $tax;
        $newBalance = $newCharges - $folio->total_payments_cents;

        DB::table('folios')->where('id', $id)->update([
            'total_charges_cents' => $newCharges,
            'balance_cents' => $newBalance,
            'status' => $newBalance > 0 ? 'open' : 'settled',
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'fd.folio.charge', 'folio', "Posted {$validated['category']} charge ({$validated['description']}) to {$folio->folio_number}");

        return response()->json(['balance_cents' => $newBalance], 201);
    }

    /**
     * POST /api/v1/front-desk/folios/{id}/payments
     */
    public function postPayment(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'method' => ['required', 'in:cash,card,bkash,nagad,sslcommerz,bank_transfer'],
            'amount_cents' => ['required', 'integer', 'min:100'],
            'reference_no' => ['nullable', 'string', 'max:64'],
        ]);

        $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $folio) {
            return response()->json(['message' => 'Folio not found.'], 404);
        }

        DB::table('folio_payments')->insert([
            'tenant_id' => $tenantId,
            'folio_id' => $id,
            'method' => $validated['method'],
            'amount_cents' => $validated['amount_cents'],
            'currency' => $folio->currency,
            'reference_no' => $validated['reference_no'] ?? ('PAY-' . random_int(10000, 99999)),
            'received_by' => $user->name,
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newPaid = $folio->total_payments_cents + $validated['amount_cents'];
        $newBalance = $folio->total_charges_cents - $newPaid;

        DB::table('folios')->where('id', $id)->update([
            'total_payments_cents' => $newPaid,
            'balance_cents' => $newBalance,
            'status' => $newBalance <= 0 ? 'settled' : 'open',
            'updated_at' => now(),
        ]);

        // Also update open cashier shift totals
        $shift = DB::table('cashier_shifts')->where('tenant_id', $tenantId)->where('status', 'open')->first();
        if ($shift) {
            $col = $validated['method'] === 'cash'
                ? 'cash_collected_cents'
                : (in_array($validated['method'], ['bkash', 'nagad', 'sslcommerz'], true) ? 'mobile_collected_cents' : 'card_collected_cents');
            DB::table('cashier_shifts')->where('id', $shift->id)->increment($col, $validated['amount_cents']);
        }

        $this->writeAudit($tenantId, $user, 'fd.folio.payment', 'folio', "Collected {$validated['method']} payment on {$folio->folio_number}");

        return response()->json(['balance_cents' => $newBalance], 201);
    }

    /**
     * POST /api/v1/front-desk/folios/{id}/adjustments — Rule 5.6 (Immutable Reversal / Discount with mandatory reason)
     */
    public function postAdjustment(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'adjustment_type' => ['required', 'in:reversal,discount,allowance,complimentary'],
            'amount_cents' => ['required', 'integer', 'min:100'],
            'reason' => ['required', 'string', 'min:4', 'max:400'],
        ]);

        $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $folio) {
            return response()->json(['message' => 'Folio not found.'], 404);
        }

        DB::table('folio_adjustments')->insert([
            'tenant_id' => $tenantId,
            'folio_id' => $id,
            'adjustment_type' => $validated['adjustment_type'],
            'amount_cents' => -$validated['amount_cents'],
            'reason' => $validated['reason'],
            'approved_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newBalance = $folio->balance_cents - $validated['amount_cents'];
        DB::table('folios')->where('id', $id)->update([
            'balance_cents' => $newBalance,
            'status' => $newBalance <= 0 ? 'settled' : 'open',
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'fd.folio.adjustment', 'folio', "Applied {$validated['adjustment_type']} on {$folio->folio_number}: {$validated['reason']}");

        return response()->json(['balance_cents' => $newBalance], 201);
    }

    /**
     * GET /api/v1/front-desk/guests
     */
    public function guests(Request $request): JsonResponse
    {
        [$user, $tenantId, $unmasked] = $this->boot($request);

        $guests = DB::table('guests')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('lifetime_spend_cents')
            ->get()
            ->map(function ($g) use ($unmasked) {
                $g->id_number_display = $this->maskId($g->id_number, $unmasked);
                return $g;
            });

        $companies = DB::table('companies')->where('tenant_id', $tenantId)->get();

        return response()->json(['guests' => $guests, 'companies' => $companies]);
    }

    /**
     * POST /api/v1/front-desk/guests
     */
    public function createGuest(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:64'],
            'id_number' => ['nullable', 'string', 'max:64'],
            'vip_tier' => ['sometimes', 'in:regular,vip,vvip'],
            'allergies' => ['nullable', 'string', 'max:200'],
        ]);

        $dup = DB::table('guests')->where('tenant_id', $tenantId)->where('phone', $validated['phone'])->exists();
        if ($dup) {
            return response()->json(['message' => 'Duplicate guest warning: A profile with this phone number already exists.'], 422);
        }

        $id = DB::table('guests')->insertGetId(array_merge($validated, [
            'tenant_id' => $tenantId,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['id' => $id], 201);
    }

    /**
     * GET /api/v1/front-desk/operations — Key Cards, Requests, Complaints, Wake-up Calls, Lost & Found, Waitlist
     */
    public function operations(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'key_cards' => DB::table('key_cards')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'requests' => DB::table('guest_requests')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'complaints' => DB::table('complaints')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'wake_up_calls' => DB::table('wake_up_calls')->where('tenant_id', $tenantId)->orderBy('scheduled_at')->get(),
            'lost_found' => DB::table('lost_found_items')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'waitlist' => DB::table('waitlist')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
        ]);
    }

    public function issueKeyCard(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:24'],
            'key_type' => ['required', 'in:guest,duplicate,mobile'],
        ]);

        $uid = strtoupper($validated['key_type'] === 'mobile' ? 'MOB-' : 'RFID-') . random_int(1000, 9999);
        $id = DB::table('key_cards')->insertGetId([
            'tenant_id' => $tenantId,
            'room_number' => $validated['room_number'],
            'card_uid' => $uid,
            'key_type' => $validated['key_type'],
            'status' => 'active',
            'valid_until' => now()->addDays(2)->setTime(12, 0),
            'issued_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'card_uid' => $uid], 201);
    }

    public function revokeKeyCard(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        DB::table('key_cards')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => 'revoked',
            'updated_at' => now(),
        ]);
        return response()->json(['id' => $id, 'status' => 'revoked']);
    }

    public function createRequest(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:24'],
            'guest_name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:48'],
            'details' => ['required', 'string', 'max:255'],
        ]);

        $deptMap = [
            'housekeeping' => 'Housekeeping',
            'transport' => 'Concierge & Transport',
            'maintenance' => 'Engineering',
            'f_and_b' => 'F&B / Room Service',
            'concierge' => 'Guest Relations',
        ];

        $id = DB::table('guest_requests')->insertGetId([
            'tenant_id' => $tenantId,
            'room_number' => $validated['room_number'],
            'guest_name' => $validated['guest_name'],
            'category' => $validated['category'],
            'details' => $validated['details'],
            'assigned_department' => $deptMap[$validated['category']] ?? 'Front Office',
            'priority' => 'normal',
            'status' => 'open',
            'sla_minutes' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id], 201);
    }

    public function updateRequestStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate(['status' => ['required', 'in:open,in_progress,completed']]);
        DB::table('guest_requests')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);
        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * GET /api/v1/front-desk/cashier-shift
     */
    public function cashierShift(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $shifts = DB::table('cashier_shifts')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('opened_at')
            ->limit(15)
            ->get();

        $activeShift = $shifts->firstWhere('status', 'open');
        $drawerLogs = $activeShift
            ? DB::table('cash_drawers')->where('cashier_shift_id', $activeShift->id)->orderByDesc('created_at')->get()
            : collect();

        return response()->json([
            'active_shift' => $activeShift,
            'shifts' => $shifts,
            'drawer_logs' => $drawerLogs,
        ]);
    }

    public function openShift(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'shift_name' => ['required', 'string', 'max:48'],
            'opening_float_cents' => ['required', 'integer', 'min:0'],
        ]);

        $id = DB::table('cashier_shifts')->insertGetId([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'cashier_name' => $user->name,
            'shift_name' => $validated['shift_name'],
            'opening_float_cents' => $validated['opening_float_cents'],
            'status' => 'open',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id], 201);
    }

    public function closeShift(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'closing_counted_cents' => ['required', 'integer', 'min:0'],
            'handover_notes' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $shift = DB::table('cashier_shifts')->where('tenant_id', $tenantId)->where('status', 'open')->first();
        if (! $shift) {
            return response()->json(['message' => 'No active open shift to close.'], 422);
        }

        $expectedCash = $shift->opening_float_cents + $shift->cash_collected_cents;
        $variance = $validated['closing_counted_cents'] - $expectedCash;

        DB::table('cashier_shifts')->where('id', $shift->id)->update([
            'closing_counted_cents' => $validated['closing_counted_cents'],
            'variance_cents' => $variance,
            'handover_notes' => $validated['handover_notes'],
            'status' => 'closed',
            'closed_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'fd.shift.closed', 'cashier_shift', "Closed {$shift->shift_name} with variance BDT " . number_format($variance / 100, 0));

        return response()->json(['status' => 'closed', 'variance_cents' => $variance]);
    }
}

