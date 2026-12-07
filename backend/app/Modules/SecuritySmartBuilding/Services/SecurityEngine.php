<?php

namespace App\Modules\SecuritySmartBuilding\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SecurityEngine
{
    public static function logAudit(int $tenantId, string $actor, ?string $role, string $action, string $targetType, ?string $targetId, string $details): void
    {
        DB::table('security_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'actor' => $actor,
            'role' => $role,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details,
            'created_at' => now()->utc(),
        ]);
    }

    public static function registerVisitor(int $tenantId, array $data, string $actor, ?string $role): array
    {
        $idNumber = trim((string) ($data['id_number'] ?? ''));
        $photoUrl = trim((string) ($data['photo_url'] ?? ''));
        $fullName = trim((string) ($data['full_name'] ?? ''));

        if ($idNumber === '' || $photoUrl === '') {
            throw ValidationException::withMessages([
                'id_number' => ['Visitor ID number and photo capture are mandatory before entry.'],
            ]);
        }

        // Blacklist check
        $blacklistHit = DB::table('security_blacklist')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where(function ($q) use ($idNumber, $fullName, $data) {
                $q->where('id_number', $idNumber)
                  ->orWhereRaw('LOWER(full_name) = ?', [strtolower($fullName)]);
                if (!empty($data['phone'])) {
                    $q->orWhere('phone', $data['phone']);
                }
            })
            ->first();

        $nowUtc = now()->utc();
        $hostType = (string) ($data['host_type'] ?? 'guest');
        $hostApproved = (bool) ($data['host_approved'] ?? ($hostType !== 'guest'));

        if ($blacklistHit) {
            $id = DB::table('visitors')->insertGetId([
                'tenant_id' => $tenantId,
                'full_name' => $fullName,
                'phone' => $data['phone'] ?? null,
                'id_type' => $data['id_type'] ?? 'NID',
                'id_number' => $idNumber,
                'photo_url' => $photoUrl,
                'company' => $data['company'] ?? null,
                'is_pre_registered' => (bool) ($data['is_pre_registered'] ?? false),
                'qr_code' => 'BLK-' . strtoupper(substr(md5($idNumber . $nowUtc), 0, 8)),
                'host_type' => $hostType,
                'host_name' => $data['host_name'] ?? 'Front Desk',
                'host_room_no' => $data['host_room_no'] ?? null,
                'host_approved' => false,
                'purpose' => $data['purpose'] ?? 'Visit',
                'visitor_type' => $data['visitor_type'] ?? 'guest_visitor',
                'overnight_allowed' => false,
                'status' => 'denied_blacklist',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            DB::table('alarm_events')->insert([
                'tenant_id' => $tenantId,
                'alarm_code' => 'ALM-BLK-' . rand(100, 999),
                'source_type' => 'blacklist_hit',
                'severity' => 'critical',
                'location' => 'Main Gate / Reception',
                'zone' => 'Perimeter',
                'vendor_adapter' => 'security_engine',
                'raw_payload' => json_encode([
                    'visitor_id' => $id,
                    'full_name' => $fullName,
                    'id_number' => $idNumber,
                    'blacklist_reason' => $blacklistHit->reason,
                ]),
                'status' => 'active',
                'triggered_utc' => $nowUtc,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            self::logAudit($tenantId, $actor, $role, 'visitor_blacklist_denied', 'visitor', (string) $id, "Denied blacklisted visitor {$fullName} ({$blacklistHit->reason})");

            return ['id' => $id, 'status' => 'denied_blacklist', 'blacklist_reason' => $blacklistHit->reason];
        }

        $status = ($hostType === 'guest' && !$hostApproved) ? 'pending_host' : 'checked_in';
        $badgeCode = 'VPASS-' . str_pad((string) rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        $id = DB::table('visitors')->insertGetId([
            'tenant_id' => $tenantId,
            'full_name' => $fullName,
            'phone' => $data['phone'] ?? null,
            'id_type' => $data['id_type'] ?? 'NID',
            'id_number' => $idNumber,
            'photo_url' => $photoUrl,
            'company' => $data['company'] ?? null,
            'is_pre_registered' => (bool) ($data['is_pre_registered'] ?? false),
            'qr_code' => 'QR-' . $badgeCode,
            'host_type' => $hostType,
            'host_name' => $data['host_name'] ?? 'Front Desk',
            'host_room_no' => $data['host_room_no'] ?? null,
            'host_approved' => $hostApproved,
            'purpose' => $data['purpose'] ?? 'Guest Visit',
            'visitor_type' => $data['visitor_type'] ?? 'guest_visitor',
            'overnight_allowed' => (bool) ($data['overnight_allowed'] ?? false),
            'expected_exit_utc' => $data['expected_exit_utc'] ?? $nowUtc->copy()->addHours(4),
            'check_in_utc' => $status === 'checked_in' ? $nowUtc : null,
            'badge_code' => $badgeCode,
            'allowed_zones' => json_encode($data['allowed_zones'] ?? ['Lobby', 'Guest Wing']),
            'status' => $status,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        self::logAudit($tenantId, $actor, $role, 'visitor_registered', 'visitor', (string) $id, "Registered visitor {$fullName} ({$status})");

        return ['id' => $id, 'status' => $status, 'badge_code' => $badgeCode];
    }

    public static function checkoutVisitor(int $tenantId, int $visitorId, string $actor, ?string $role): void
    {
        $nowUtc = now()->utc();
        DB::table('visitors')
            ->where('tenant_id', $tenantId)
            ->where('id', $visitorId)
            ->update([
                'status' => 'checked_out',
                'check_out_utc' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
        self::logAudit($tenantId, $actor, $role, 'visitor_checkout', 'visitor', (string) $visitorId, 'Visitor checked out');
    }

    public static function issueOrReturnKey(int $tenantId, int $keyId, string $action, string $holderName, string $reason, string $actor, ?string $role): void
    {
        $key = DB::table('key_registry')->where('tenant_id', $tenantId)->where('id', $keyId)->first();
        if (!$key) {
            throw ValidationException::withMessages(['key_id' => ['Key not found.']]);
        }

        if (in_array($key->key_type, ['master_key', 'sub_master'], true) && trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Master key / Sub-master key usage requires a mandatory reason in the audit log.'],
            ]);
        }

        $nowUtc = now()->utc();
        if ($action === 'return') {
            DB::table('key_registry')->where('id', $keyId)->update([
                'status' => 'available',
                'current_holder' => null,
                'issued_utc' => null,
                'due_utc' => null,
                'last_reason' => $reason ?: 'Returned to cabinet',
                'updated_at' => $nowUtc,
            ]);
        } elseif ($action === 'lost_report') {
            DB::table('key_registry')->where('id', $keyId)->update([
                'status' => 'lost',
                'last_reason' => $reason ?: 'Reported lost - lock replacement required',
                'updated_at' => $nowUtc,
            ]);
        } else {
            DB::table('key_registry')->where('id', $keyId)->update([
                'status' => 'issued',
                'current_holder' => $holderName,
                'issued_utc' => $nowUtc,
                'due_utc' => $nowUtc->copy()->addHours(8),
                'last_reason' => $reason,
                'updated_at' => $nowUtc,
            ]);
        }

        DB::table('key_logs')->insert([
            'tenant_id' => $tenantId,
            'key_id' => $keyId,
            'action' => $action,
            'holder_name' => $holderName,
            'holder_role' => $role,
            'reason' => $reason ?: 'Standard key operation',
            'authorized_by' => $actor,
            'action_utc' => $nowUtc,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        self::logAudit($tenantId, $actor, $role, "key_{$action}", 'key_registry', (string) $keyId, "{$key->key_code} ({$key->key_type}): {$reason}");
    }

    public static function createIncident(int $tenantId, array $data, string $actor, ?string $role): int
    {
        $nowUtc = now()->utc();
        $severity = (string) ($data['severity'] ?? 'medium');
        $category = (string) ($data['category'] ?? 'suspicious');
        $gmEscalated = ($severity === 'critical') || ($severity === 'high' && in_array($category, ['fire', 'theft', 'medical'], true));

        $id = DB::table('incidents')->insertGetId([
            'tenant_id' => $tenantId,
            'incident_code' => 'INC-' . date('Ymd') . '-' . rand(100, 999),
            'category' => $category,
            'severity' => $severity,
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => $data['location'],
            'involved_parties' => $data['involved_parties'] ?? null,
            'witnesses' => $data['witnesses'] ?? null,
            'status' => 'open',
            'reported_by' => $actor,
            'assigned_to' => $data['assigned_to'] ?? 'Duty Supervisor',
            'gm_escalated' => $gmEscalated,
            'emergency_services_called' => (bool) ($data['emergency_services_called'] ?? false),
            'reported_utc' => $nowUtc,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        self::logAudit($tenantId, $actor, $role, 'incident_created', 'incident', (string) $id, "Created {$severity} {$category} incident at {$data['location']}" . ($gmEscalated ? ' [GM Escalated]' : ''));
        return $id;
    }

    public static function transitionIncident(int $tenantId, int $incidentId, string $nextStatus, ?string $resolutionNotes, string $actor, ?string $role): void
    {
        $incident = DB::table('incidents')->where('tenant_id', $tenantId)->where('id', $incidentId)->first();
        if (!$incident) {
            throw ValidationException::withMessages(['incident_id' => ['Incident not found.']]);
        }

        if (in_array($nextStatus, ['resolved', 'closed'], true) && trim((string) $resolutionNotes) === '' && trim((string) $incident->resolution_notes) === '') {
            throw ValidationException::withMessages([
                'resolution_notes' => ['Incidents cannot be resolved or closed without mandatory resolution details.'],
            ]);
        }

        $nowUtc = now()->utc();
        $updates = [
            'status' => $nextStatus,
            'updated_at' => $nowUtc,
        ];
        if (trim((string) $resolutionNotes) !== '') {
            $updates['resolution_notes'] = $resolutionNotes;
        }
        if ($nextStatus === 'resolved') {
            $updates['resolved_utc'] = $nowUtc;
        }
        if ($nextStatus === 'closed') {
            $updates['closed_utc'] = $nowUtc;
        }

        DB::table('incidents')->where('id', $incidentId)->update($updates);
        self::logAudit($tenantId, $actor, $role, 'incident_status_' . $nextStatus, 'incident', (string) $incidentId, "Transitioned {$incident->incident_code} to {$nextStatus}");
    }

    public static function ingestHardwareEvent(int $tenantId, string $vendorAdapter, array $payload, string $actor, ?string $role): array
    {
        $canonical = HardwareEventAdapter::normalize($vendorAdapter, $payload);
        $nowUtc = now()->utc();

        if ($canonical['category'] === 'access' && !in_array($canonical['event_type'], ['door_forced', 'door_held'], true)) {
            $id = DB::table('access_logs')->insertGetId([
                'tenant_id' => $tenantId,
                'actor_type' => 'staff',
                'actor_name' => $canonical['actor_name'],
                'card_uid' => $canonical['card_uid'],
                'method' => $canonical['method'],
                'result' => $canonical['event_type'],
                'reason' => "Normalized from {$canonical['vendor_adapter']}",
                'event_utc' => $nowUtc,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
            return ['type' => 'access_log', 'id' => $id, 'canonical' => $canonical];
        }

        $alarmId = DB::table('alarm_events')->insertGetId([
            'tenant_id' => $tenantId,
            'alarm_code' => 'ALM-' . strtoupper(substr($canonical['event_type'], 0, 4)) . '-' . rand(100, 999),
            'source_type' => $canonical['event_type'],
            'severity' => $canonical['severity'],
            'location' => $canonical['location'],
            'zone' => $canonical['zone'],
            'vendor_adapter' => $canonical['vendor_adapter'],
            'raw_payload' => json_encode($canonical['raw_payload']),
            'status' => 'active',
            'triggered_utc' => $nowUtc,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        self::logAudit($tenantId, $actor, $role, 'alarm_triggered', 'alarm_event', (string) $alarmId, "{$canonical['event_type']} at {$canonical['location']} via {$canonical['vendor_adapter']}");
        return ['type' => 'alarm_event', 'id' => $alarmId, 'canonical' => $canonical];
    }

    public static function updateAlarmStatus(int $tenantId, int $alarmId, string $status, ?string $assignedGuard, ?string $note, string $actor, ?string $role): void
    {
        $nowUtc = now()->utc();
        $updates = [
            'status' => $status,
            'updated_at' => $nowUtc,
        ];
        if ($status === 'acknowledged') {
            $updates['acknowledged_by'] = $actor;
        }
        if ($assignedGuard) {
            $updates['assigned_guard'] = $assignedGuard;
        }
        if ($note) {
            $updates['resolution_note'] = $note;
        }
        if ($status === 'resolved') {
            $updates['resolved_utc'] = $nowUtc;
        }

        DB::table('alarm_events')->where('tenant_id', $tenantId)->where('id', $alarmId)->update($updates);
        self::logAudit($tenantId, $actor, $role, "alarm_{$status}", 'alarm_event', (string) $alarmId, $note ?? "Alarm marked {$status}");
    }
}

