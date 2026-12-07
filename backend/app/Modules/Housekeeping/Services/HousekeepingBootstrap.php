<?php

namespace App\Modules\Housekeeping\Services;

use App\Modules\FrontDesk\Services\FrontDeskBootstrap;
use Illuminate\Support\Facades\DB;

class HousekeepingBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        // Ensure Front Desk rooms/guests/folios exist so real-time sync works seamlessly
        FrontDeskBootstrap::ensureInitialized($tenantId);

        if (DB::table('housekeeping_tasks')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $now = now();
        $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get();

        // 1. Attendant & Technician Shifts
        $shifts = [
            ['Sultana Parvin', 'Room Attendant', 'Floor 1', 'Morning (07:00-15:00)', 14, 9, '102', 'active'],
            ['Mizanur Rahman', 'Room Attendant', 'Floor 2', 'Morning (07:00-15:00)', 14, 11, '202', 'active'],
            ['Ayesha Siddiqua', 'Floor Supervisor', 'Floors 1-3', 'Morning (07:00-15:00)', 20, 14, '302', 'active'],
            ['Engr. Jahangir Alam', 'HVAC Technician', 'All Floors', 'Morning (07:00-15:00)', 10, 6, 'Chiller', 'active'],
            ['Kamal Uddin', 'Electrical Tech', 'All Floors', 'Morning (07:00-15:00)', 10, 7, 'Room 202', 'active'],
        ];
        foreach ($shifts as $s) {
            DB::table('attendant_shifts')->insert([
                'tenant_id' => $tenantId,
                'staff_name' => $s[0],
                'role' => $s[1],
                'assigned_floor' => $s[2],
                'shift_name' => $s[3],
                'credit_quota' => $s[4],
                'credits_completed' => $s[5],
                'current_room' => $s[6],
                'status' => $s[7],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Housekeeping Tasks
        $r0 = $rooms->get(0);
        $r1 = $rooms->get(1) ?? $r0;
        $r2 = $rooms->get(2) ?? $r0;
        $r3 = $rooms->get(3) ?? $r0;
        $r4 = $rooms->get(4) ?? $r0;
        $r5 = $rooms->get(5) ?? $r0;

        $taskSeeds = [
            [$r5?->id, $r5?->room_number ?? '302', 'Floor 3', 'departure', 'vip', 4, 'Sultana Parvin', 'done', false, 'VVIP Ambassador arrival 14:30 — green tea & floral setup'],
            [$r3?->id, $r3?->room_number ?? '202', 'Floor 2', 'departure', 'early_checkin', 2, 'Mizanur Rahman', 'started', false, 'Early check-in requested at 12:30'],
            [$r4?->id, $r4?->room_number ?? '301', 'Floor 3', 'stay_over', 'normal', 1, 'Sultana Parvin', 'assigned', false, 'Stay-over daily refresh — Executive Suite'],
            [$r1?->id, $r1?->room_number ?? '102', 'Floor 1', 'turndown', 'normal', 1, 'Mizanur Rahman', 'assigned', true, 'Green option: Guest opted to reuse linen'],
        ];
        $taskIds = [];
        foreach ($taskSeeds as $idx => $t) {
            $tid = DB::table('housekeeping_tasks')->insertGetId([
                'tenant_id' => $tenantId,
                'room_id' => $t[0],
                'room_number' => $t[1],
                'floor_label' => $t[2],
                'task_type' => $t[3],
                'priority' => $t[4],
                'credit_points' => $t[5],
                'assigned_staff' => $t[6],
                'status' => $t[7],
                'green_opt_out' => $t[8],
                'guest_notes' => $t[9],
                'started_at' => in_array($t[7], ['started', 'done'], true) ? $now->copy()->subMinutes(35) : null,
                'completed_at' => $t[7] === 'done' ? $now->copy()->subMinutes(5) : null,
                'duration_minutes' => $t[7] === 'done' ? 30 : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $taskIds[] = $tid;
        }

        // 3. Inspections (Pending & Passed)
        DB::table('inspections')->insert([
            [
                'tenant_id' => $tenantId,
                'room_id' => $r5?->id,
                'room_number' => $r5?->room_number ?? '302',
                'housekeeping_task_id' => $taskIds[0],
                'attendant_name' => 'Sultana Parvin',
                'inspector_name' => 'Ayesha Siddiqua',
                'score_pct' => 0,
                'status' => 'pending',
                'notes' => 'Awaiting final VVIP inspection before Front Desk release',
                'inspected_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id' => $tenantId,
                'room_id' => $r0?->id,
                'room_number' => $r0?->room_number ?? '101',
                'housekeeping_task_id' => null,
                'attendant_name' => 'Mizanur Rahman',
                'inspector_name' => 'Ayesha Siddiqua',
                'score_pct' => 98,
                'status' => 'passed',
                'notes' => 'Spotless bedroom, bathroom & minibar par verified',
                'inspected_at' => $now->copy()->subHours(2),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // 4. Minibar Items & Linen Stock
        $minibars = [
            ['MB-EVN', 'Evian Mineral Water 500ml', 45000, 2, 180],
            ['MB-PRG', 'Pringles Original 110g', 55000, 1, 95],
            ['MB-RBL', 'Red Bull Energy Drink', 65000, 2, 120],
            ['MB-TOB', 'Toblerone Swiss Chocolate 100g', 75000, 1, 64],
            ['MB-ESP', 'Nespresso Luxury Capsule Pack', 90000, 4, 210],
        ];
        foreach ($minibars as $mb) {
            DB::table('minibar_items')->insert([
                'tenant_id' => $tenantId,
                'sku' => $mb[0],
                'name' => $mb[1],
                'price_cents' => $mb[2],
                'par_level_per_room' => $mb[3],
                'store_stock' => $mb[4],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $linens = [
            ['LIN-KS', 'King Bedsheet 400TC Egyptian Cotton', 240, 280000, 110, 92, 34, 4],
            ['LIN-BT', 'Bath Towel 650GSM Plush White', 360, 120000, 145, 130, 78, 7],
            ['LIN-RB', 'VIP Waffle Bathrobe', 120, 350000, 42, 48, 28, 2],
            ['LIN-PC', 'Hypoallergenic Pillow Case', 400, 65000, 195, 140, 62, 3],
        ];
        foreach ($linens as $ln) {
            $lid = DB::table('linen_items')->insertGetId([
                'tenant_id' => $tenantId,
                'code' => $ln[0],
                'name' => $ln[1],
                'par_level' => $ln[2],
                'unit_cost_cents' => $ln[3],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('linen_stock')->insert([
                'tenant_id' => $tenantId,
                'linen_item_id' => $lid,
                'clean_in_store' => $ln[4],
                'in_rooms' => $ln[5],
                'in_laundry' => $ln[6],
                'damaged_count' => $ln[7],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('laundry_batches')->insert([
            'tenant_id' => $tenantId,
            'batch_code' => 'LND-2026-089',
            'piece_count' => 202,
            'weight_kg' => 118.5,
            'status' => 'washing',
            'sent_at' => $now->copy()->subHours(3),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 5. Public Area Cleaning Zones
        $zones = [
            ['Grand Lobby & Atrium', 'Every 2 Hours', 'Rashedul Islam', 'clean'],
            ['Rooftop Pool Deck & Cabanas', 'Every 3 Hours', 'Sumon Mia', 'due'],
            ['Main Restaurant & Washrooms', 'Every 1 Hour', 'Rashedul Islam', 'in_progress'],
            ['Grand Ballroom Pre-Function', 'Daily Deep Clean', 'Sumon Mia', 'clean'],
        ];
        foreach ($zones as $z) {
            DB::table('cleaning_zones')->insert([
                'tenant_id' => $tenantId,
                'zone_name' => $z[0],
                'frequency' => $z[1],
                'assigned_staff' => $z[2],
                'status' => $z[3],
                'last_cleaned_at' => $now->copy()->subMinutes(70),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 6. Maintenance Requests & Work Orders
        $mr1 = DB::table('maintenance_requests')->insertGetId([
            'tenant_id' => $tenantId,
            'room_id' => $r3?->id,
            'location_label' => 'Room ' . ($r3?->room_number ?? '202'),
            'category' => 'hvac',
            'priority' => 'high',
            'title' => 'AC Thermostat Display Flickering & Low Cooling',
            'description' => 'Reported by housekeeping during departure clean.',
            'reported_by' => 'Mizanur Rahman',
            'assigned_technician' => 'Engr. Jahangir Alam',
            'sla_minutes' => 45,
            'sla_due_at' => $now->copy()->addMinutes(20),
            'sla_breached' => false,
            'status' => 'in_progress',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('maintenance_requests')->insert([
            'tenant_id' => $tenantId,
            'room_id' => null,
            'location_label' => 'Main Kitchen Walk-In Chiller',
            'category' => 'electrical',
            'priority' => 'urgent',
            'title' => 'Compressor Relay Tripping Periodically',
            'description' => 'Requires immediate relay replacement before dinner prep.',
            'reported_by' => 'Executive Chef',
            'assigned_technician' => 'Kamal Uddin',
            'sla_minutes' => 30,
            'sla_due_at' => $now->copy()->subMinutes(10),
            'sla_breached' => true,
            'status' => 'assigned',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('work_orders')->insert([
            'tenant_id' => $tenantId,
            'maintenance_request_id' => $mr1,
            'wo_number' => 'WO-2026-501',
            'title' => 'Replace AC Thermostat Sensor & Check Refrigerant',
            'location_label' => 'Room ' . ($r3?->room_number ?? '202'),
            'technician_name' => 'Engr. Jahangir Alam',
            'labor_minutes' => 35,
            'parts_cost_cents' => 450000,
            'labor_cost_cents' => 150000,
            'requires_approval' => false,
            'status' => 'in_progress',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 7. Assets, PM Schedules, Utilities & Spare Parts
        $a1 = DB::table('assets')->insertGetId([
            'tenant_id' => $tenantId,
            'asset_tag' => 'AST-HVAC-01',
            'name' => 'York Centrifugal Chiller 450TR',
            'category' => 'HVAC',
            'location' => 'Basement Plant Room',
            'serial_number' => 'YK-2024-88120',
            'purchase_date' => '2024-03-15',
            'purchase_cost_cents' => 1850000000,
            'warranty_expiry' => '2027-03-15',
            'amc_expiry' => '2027-01-31',
            'breakdown_count' => 1,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $a2 = DB::table('assets')->insertGetId([
            'tenant_id' => $tenantId,
            'asset_tag' => 'AST-LIFT-02',
            'name' => 'Otis Gen2 Guest Elevator #2',
            'category' => 'Elevator',
            'location' => 'Main Tower Core',
            'serial_number' => 'OT-99214-BD',
            'purchase_date' => '2023-11-01',
            'purchase_cost_cents' => 920000000,
            'warranty_expiry' => '2026-11-01',
            'amc_expiry' => '2027-06-30',
            'breakdown_count' => 0,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pm_schedules')->insert([
            [
                'tenant_id' => $tenantId,
                'asset_id' => $a1,
                'title' => 'Monthly Chiller Condenser Tube & Pressure Check',
                'frequency' => 'monthly',
                'next_due_date' => $now->copy()->addDays(4)->toDateString(),
                'last_completed_date' => $now->copy()->subDays(26)->toDateString(),
                'assigned_to' => 'Engr. Jahangir Alam',
                'status' => 'scheduled',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id' => $tenantId,
                'asset_id' => $a2,
                'title' => 'Quarterly Elevator Safety Brake & Fire Recall Test',
                'frequency' => 'quarterly',
                'next_due_date' => $now->copy()->subDays(1)->toDateString(),
                'last_completed_date' => $now->copy()->subDays(92)->toDateString(),
                'assigned_to' => 'Otis AMC Engineer',
                'status' => 'overdue',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('meter_readings')->insert([
            [
                'tenant_id' => $tenantId,
                'utility_type' => 'electricity',
                'meter_name' => 'Main DESCO HT Meter',
                'reading_value' => 48290.50,
                'unit' => 'kWh',
                'is_anomaly' => false,
                'recorded_by' => 'Chief Engineer',
                'recorded_at' => $now->copy()->subHours(2),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id' => $tenantId,
                'utility_type' => 'water',
                'meter_name' => 'WASA Main Reservoir',
                'reading_value' => 1420.00,
                'unit' => 'm3',
                'is_anomaly' => true,
                'recorded_by' => 'Shift Tech',
                'recorded_at' => $now->copy()->subHours(1),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('spare_parts')->insert([
            ['tenant_id' => $tenantId, 'sku' => 'SP-AC-01', 'name' => 'Digital HVAC Thermostat Module', 'category' => 'HVAC', 'stock_qty' => 4, 'reorder_level' => 6, 'unit_cost_cents' => 450000, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'sku' => 'SP-EL-09', 'name' => 'Philips Warm LED Downlight 12W', 'category' => 'Electrical', 'stock_qty' => 42, 'reorder_level' => 20, 'unit_cost_cents' => 65000, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'sku' => 'SP-PL-04', 'name' => 'Grohe Concealed Flush Valve Kit', 'category' => 'Plumbing', 'stock_qty' => 3, 'reorder_level' => 5, 'unit_cost_cents' => 820000, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}

