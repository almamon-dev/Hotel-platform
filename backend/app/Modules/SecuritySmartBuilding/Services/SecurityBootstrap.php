<?php

namespace App\Modules\SecuritySmartBuilding\Services;

use Illuminate\Support\Facades\DB;

class SecurityBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('guard_posts')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $nowUtc = now()->utc();

        // 1. Blacklist
        DB::table('security_blacklist')->insert([
            [
                'tenant_id' => $tenantId,
                'full_name' => 'Kamrul Hasan',
                'id_number' => 'NID-99887766',
                'phone' => '+8801700009999',
                'reason' => 'Previous property theft & aggressive behavior (2025)',
                'severity' => 'critical',
                'is_active' => true,
                'added_by' => 'Security Manager',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 2. Visitors
        DB::table('visitors')->insert([
            [
                'tenant_id' => $tenantId,
                'full_name' => 'Tanvir Ahmed',
                'phone' => '+8801711223344',
                'id_type' => 'NID',
                'id_number' => 'NID-44556677',
                'photo_url' => 'https://api.dicebear.com/9.x/initials/svg?seed=TA',
                'company' => 'Apex Systems',
                'is_pre_registered' => true,
                'qr_code' => 'QR-VPASS-1042',
                'host_type' => 'guest',
                'host_name' => 'Mr. Rafiq (Suite 402)',
                'host_room_no' => '402',
                'host_approved' => true,
                'purpose' => 'Business Meeting',
                'visitor_type' => 'guest_visitor',
                'overnight_allowed' => false,
                'expected_exit_utc' => $nowUtc->copy()->addHours(3),
                'check_in_utc' => $nowUtc->copy()->subHour(),
                'badge_code' => 'VPASS-1042',
                'allowed_zones' => json_encode(['Lobby', '4th Floor']),
                'status' => 'checked_in',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'full_name' => 'Sajid HVAC Tech',
                'phone' => '+8801811223344',
                'id_type' => 'Company ID',
                'id_number' => 'CONT-2026-09',
                'photo_url' => 'https://api.dicebear.com/9.x/initials/svg?seed=SH',
                'company' => 'CoolAir Engineering',
                'is_pre_registered' => false,
                'qr_code' => 'QR-VPASS-1043',
                'host_type' => 'department',
                'host_name' => 'Chief Engineer',
                'host_room_no' => null,
                'host_approved' => true,
                'purpose' => 'Chiller Maintenance',
                'visitor_type' => 'contractor',
                'overnight_allowed' => false,
                'expected_exit_utc' => $nowUtc->copy()->addHours(2),
                'check_in_utc' => $nowUtc->copy()->subMinutes(40),
                'badge_code' => 'VPASS-1043',
                'allowed_zones' => json_encode(['Loading Dock', 'Plant Room']),
                'status' => 'checked_in',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 3. Access Groups & Devices & Logs
        DB::table('access_groups')->insert([
            [
                'tenant_id' => $tenantId,
                'name' => 'Front Office & Guest Wing',
                'code' => 'GRP-FO',
                'allowed_zones' => json_encode(['Lobby', 'Guest Floors 1-8', 'Key Cabinet']),
                'shift_window' => '06:00-22:00 UTC',
                'is_restricted' => false,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'name' => 'High Security Vault & Server Room',
                'code' => 'GRP-SEC-HIGH',
                'allowed_zones' => json_encode(['Cash Room', 'Server Room', 'CCTV Control']),
                'shift_window' => '00:00-23:59 UTC',
                'is_restricted' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        $doorCashId = DB::table('access_devices')->insertGetId([
            'tenant_id' => $tenantId,
            'device_code' => 'DR-CASH-01',
            'name' => 'Finance Cash Room Door',
            'location' => 'B1 Finance Wing',
            'zone' => 'Cash Room',
            'device_type' => 'door_lock',
            'vendor_adapter' => 'assa_abloy',
            'status' => 'locked',
            'last_heartbeat_utc' => $nowUtc,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        DB::table('access_devices')->insert([
            [
                'tenant_id' => $tenantId,
                'device_code' => 'DR-SRV-01',
                'name' => 'Main Server Room Biometric',
                'location' => 'B1 IT Core',
                'zone' => 'Server Room',
                'device_type' => 'door_lock',
                'vendor_adapter' => 'salto',
                'status' => 'locked',
                'last_heartbeat_utc' => $nowUtc,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'device_code' => 'FP-MAIN-01',
                'name' => 'Simplex Fire Alarm Panel',
                'location' => 'Control Room',
                'zone' => 'Life Safety',
                'device_type' => 'fire_panel',
                'vendor_adapter' => 'simplex',
                'status' => 'online',
                'last_heartbeat_utc' => $nowUtc,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('access_logs')->insert([
            [
                'tenant_id' => $tenantId,
                'device_id' => $doorCashId,
                'actor_type' => 'staff',
                'actor_name' => 'Nadia (Finance Controller)',
                'card_uid' => 'CARD-FIN-102',
                'method' => 'card',
                'result' => 'granted',
                'reason' => 'Authorized shift access',
                'event_utc' => $nowUtc->copy()->subMinutes(25),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'device_id' => $doorCashId,
                'actor_type' => 'staff',
                'actor_name' => 'Terminated Temp Staff #44',
                'card_uid' => 'CARD-EXP-044',
                'method' => 'card',
                'result' => 'denied',
                'reason' => 'Card deactivated by HR offboarding',
                'event_utc' => $nowUtc->copy()->subMinutes(10),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 4. Keys
        DB::table('key_registry')->insert([
            [
                'tenant_id' => $tenantId,
                'key_code' => 'MK-EXEC-01',
                'key_type' => 'master_key',
                'label' => 'Grand Master Key #1',
                'room_or_zone' => 'All Guest Floors',
                'status' => 'issued',
                'current_holder' => 'Duty Supervisor Rahim',
                'issued_utc' => $nowUtc->copy()->subHours(2),
                'due_utc' => $nowUtc->copy()->addHours(6),
                'last_reason' => 'Night inspection & emergency readiness',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'key_code' => 'KEY-STR-04',
                'key_type' => 'cabinet',
                'label' => 'Beverage Store Key',
                'room_or_zone' => 'B1 F&B Store',
                'status' => 'available',
                'current_holder' => null,
                'issued_utc' => null,
                'due_utc' => null,
                'last_reason' => 'Returned on schedule',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 5. CCTV
        DB::table('cctv_cameras')->insert([
            [
                'tenant_id' => $tenantId,
                'camera_code' => 'CAM-LOB-01',
                'name' => 'Main Lobby Entrance PTZ',
                'location' => 'Ground Floor Lobby',
                'zone' => 'Public',
                'vendor_adapter' => 'hikvision',
                'status' => 'online',
                'recording_status' => 'recording',
                'retention_days' => 30,
                'is_blind_spot_flagged' => false,
                'last_motion_utc' => $nowUtc->copy()->subMinutes(2),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'camera_code' => 'CAM-DOCK-02',
                'name' => 'Loading Dock Rear',
                'location' => 'B1 Loading Bay',
                'zone' => 'Back-of-House',
                'vendor_adapter' => 'hikvision',
                'status' => 'offline',
                'recording_status' => 'stopped',
                'retention_days' => 30,
                'is_blind_spot_flagged' => true,
                'last_motion_utc' => $nowUtc->copy()->subHours(3),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 6. Guard Posts, Guards, Patrol Routes
        $postLobbyId = DB::table('guard_posts')->insertGetId([
            'tenant_id' => $tenantId,
            'post_code' => 'PST-LOB',
            'name' => 'Main Lobby & Concierge',
            'location' => 'Ground Floor',
            'required_guards' => 2,
            'active_guards' => 2,
            'shift_name' => 'Evening',
            'status' => 'covered',
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        DB::table('guard_posts')->insert([
            [
                'tenant_id' => $tenantId,
                'post_code' => 'PST-DOCK',
                'name' => 'Loading Dock & Gate 2',
                'location' => 'B1 Service Gate',
                'required_guards' => 2,
                'active_guards' => 1,
                'shift_name' => 'Evening',
                'status' => 'shortage',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('guards')->insert([
            [
                'tenant_id' => $tenantId,
                'badge_no' => 'GRD-101',
                'full_name' => 'Md. Karim Uddin',
                'phone' => '+8801712000101',
                'vendor_type' => 'in_house',
                'vendor_company' => null,
                'assigned_post_id' => $postLobbyId,
                'shift_name' => 'Evening',
                'license_expiry' => $nowUtc->copy()->addMonths(8)->toDateString(),
                'equipment_issued' => 'VHF Radio #04, Torch, Bodycam',
                'duty_status' => 'on_duty',
                'last_ping_utc' => $nowUtc->copy()->subMinutes(1),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'badge_no' => 'GRD-205',
                'full_name' => 'Suman Mia',
                'phone' => '+8801712000205',
                'vendor_type' => 'outsourced',
                'vendor_company' => 'Elite Guard BD',
                'assigned_post_id' => $postLobbyId,
                'shift_name' => 'Evening',
                'license_expiry' => $nowUtc->copy()->addDays(20)->toDateString(),
                'equipment_issued' => 'VHF Radio #09, Metal Detector',
                'duty_status' => 'patrol',
                'last_ping_utc' => $nowUtc->copy()->subMinutes(4),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('patrol_routes')->insert([
            [
                'tenant_id' => $tenantId,
                'route_code' => 'PAT-PERIMETER',
                'name' => 'Outer Perimeter & Parking QR Route',
                'frequency_minutes' => 60,
                'checkpoints_json' => json_encode(['Gate 1', 'Basement Parking', 'Loading Dock', 'Pool Deck']),
                'last_completed_utc' => $nowUtc->copy()->subMinutes(35),
                'missed_count' => 0,
                'status' => 'on_schedule',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'route_code' => 'PAT-ROOF',
                'name' => 'Rooftop & Chiller Plant NFC',
                'frequency_minutes' => 90,
                'checkpoints_json' => json_encode(['Roof Stairwell', 'Helipad Gate', 'Water Tank']),
                'last_completed_utc' => $nowUtc->copy()->subHours(2),
                'missed_count' => 1,
                'status' => 'missed_alert',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 7. Alarms & Incidents
        DB::table('alarm_events')->insert([
            [
                'tenant_id' => $tenantId,
                'alarm_code' => 'ALM-DOOR-412',
                'source_type' => 'door_held',
                'severity' => 'high',
                'location' => 'Service Stairwell 4F',
                'zone' => 'Floor 4',
                'vendor_adapter' => 'assa_abloy',
                'raw_payload' => json_encode(['door_name' => 'Service Stairwell 4F', 'held_seconds' => 145]),
                'status' => 'active',
                'triggered_utc' => $nowUtc->copy()->subMinutes(5),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'alarm_code' => 'ALM-PAT-02',
                'source_type' => 'patrol_missed',
                'severity' => 'warning',
                'location' => 'Rooftop & Chiller Plant',
                'zone' => 'Roof',
                'vendor_adapter' => 'patrol_nfc',
                'raw_payload' => json_encode(['route_code' => 'PAT-ROOF']),
                'status' => 'acknowledged',
                'triggered_utc' => $nowUtc->copy()->subMinutes(20),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('incidents')->insert([
            [
                'tenant_id' => $tenantId,
                'incident_code' => 'INC-' . date('Ymd') . '-101',
                'category' => 'suspicious',
                'severity' => 'medium',
                'title' => 'Unattended bag near Lobby Lounge',
                'description' => 'Guest reported unattended black backpack near coffee bar; area cordoned and owner located.',
                'location' => 'Ground Floor Lobby Lounge',
                'involved_parties' => 'Guest Room 308',
                'witnesses' => 'Lobby Concierge',
                'status' => 'investigating',
                'reported_by' => 'Control Room',
                'assigned_to' => 'Duty Supervisor Rahim',
                'gm_escalated' => false,
                'emergency_services_called' => false,
                'reported_utc' => $nowUtc->copy()->subMinutes(45),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 8. Emergency Procedures & Safety Equipment
        DB::table('emergency_procedures')->insert([
            [
                'tenant_id' => $tenantId,
                'emergency_type' => 'fire',
                'title' => 'Fire Alarm & Evacuation Protocol',
                'steps_json' => json_encode([
                    '1. Verify fire zone on Simplex panel & dispatch nearest guard.',
                    '2. Unlock magnetic fire exit doors & recall elevators to Ground Floor.',
                    '3. Trigger mass notification to guests/staff & call Fire Service (16163).',
                    '4. Conduct in-house guest headcount at North Lawn Assembly Point.',
                ]),
                'assembly_point' => 'North Lawn Assembly Point A',
                'floor_warden' => 'Duty Security Supervisor',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('safety_equipment')->insert([
            [
                'tenant_id' => $tenantId,
                'equip_code' => 'EXT-LOB-01',
                'equip_type' => 'extinguisher',
                'location' => 'Main Lobby East Pillar',
                'last_inspected' => $nowUtc->copy()->subDays(20)->toDateString(),
                'next_due' => $nowUtc->copy()->addDays(10)->toDateString(),
                'status' => 'ok',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'equip_code' => 'SPR-KIT-02',
                'equip_type' => 'sprinkler',
                'location' => 'Main Kitchen Hood',
                'last_inspected' => $nowUtc->copy()->subDays(85)->toDateString(),
                'next_due' => $nowUtc->copy()->addDays(5)->toDateString(),
                'status' => 'due_soon',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // 9. Property / Parking / Lost & Found
        DB::table('property_parking_logs')->insert([
            [
                'tenant_id' => $tenantId,
                'record_type' => 'lost_found',
                'reference_code' => 'LF-2026-08',
                'subject_name' => 'Housekeeping Handover',
                'item_or_plate' => 'Silver Rolex Watch (Room 512)',
                'location_or_slot' => 'Security Vault Locker 3',
                'status' => 'open',
                'notes' => 'Guest departed; Front Desk notified.',
                'logged_utc' => $nowUtc->copy()->subHours(1),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'record_type' => 'parking_valet',
                'reference_code' => 'VAL-881',
                'subject_name' => 'VIP Guest Mr. Hossain',
                'item_or_plate' => 'DHK-GA-11-9088 (Mercedes S-Class)',
                'location_or_slot' => 'VIP Slot V-01',
                'status' => 'parked',
                'notes' => 'VIP arrival escort completed',
                'logged_utc' => $nowUtc->copy()->subMinutes(50),
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);
    }
}

