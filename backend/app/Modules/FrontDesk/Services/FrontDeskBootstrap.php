<?php

namespace App\Modules\FrontDesk\Services;

use Illuminate\Support\Facades\DB;

class FrontDeskBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('guests')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $now = now();
        $today = $now->toDateString();

        // Ensure at least 6 rooms exist for this tenant
        $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get();
        if ($rooms->isEmpty()) {
            $seedRooms = [
                ['101', 'Deluxe King', 1650000, 'available'],
                ['102', 'Deluxe King', 1650000, 'occupied'],
                ['201', 'Premier Twin', 1780000, 'available'],
                ['202', 'Premier Twin', 1780000, 'cleaning'],
                ['301', 'Executive Suite', 2650000, 'occupied'],
                ['302', 'Presidential Villa', 5400000, 'available'],
            ];
            foreach ($seedRooms as $r) {
                DB::table('rooms')->insert([
                    'tenant_id' => $tenantId,
                    'room_number' => $r[0],
                    'type' => $r[1],
                    'base_rate_cents' => $r[2],
                    'status' => $r[3],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get();
        }

        // 1. Companies
        $corpId = DB::table('companies')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => 'Grameenphone Corporate Travel',
            'code' => 'CORP-GP',
            'contact_person' => 'Mahmudul Hasan',
            'email' => 'travel@grameenphone.com',
            'phone' => '+8801711000100',
            'corporate_discount_pct' => 15.0,
            'credit_limit_cents' => 250000000,
            'city_ledger_balance_cents' => 42500000,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 2. Rate Plans
        $plans = [
            ['BAR', 'Best Available Rate (BB)', 'BB', 0, 'Free cancellation up to 24h prior'],
            ['CORP15', 'Corporate Negotiated (-15%)', 'BB', 15, 'Free cancellation until 18:00 arrival day'],
            ['ADV20', 'Advance Purchase Non-Ref (-20%)', 'RO', 20, 'Non-refundable, full prepayment'],
            ['WALKIN', 'Walk-In Rack Rate', 'BB', 0, 'Immediate check-in'],
        ];
        foreach ($plans as $p) {
            DB::table('rate_plans')->insert([
                'tenant_id' => $tenantId,
                'code' => $p[0],
                'name' => $p[1],
                'meal_plan' => $p[2],
                'discount_pct' => $p[3],
                'cancellation_policy' => $p[4],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Guests (VIP, VVIP, Birthday today, Corporate, Regular)
        $guestSeeds = [
            ['H.E. Ambassador Kenji Sato', 'k.sato@embassy.jp', '+81-90-4411-9001', 'Japanese', 'passport', 'JP99812044', 'vvip', 'Diamond', 14800, false, null, 'Shellfish', $now->copy()->subYears(48)->toDateString(), 12, 185000000],
            ['Dr. Nusrat Jahan', 'nusrat@apextextiles.com', '+8801711223344', 'Bangladeshi', 'passport', 'A04481922', 'vip', 'Platinum', 8200, false, null, 'Dust / Feather pillow', null, 8, 94000000],
            ['Mr. David Chen', 'd.chen@apac-ventures.sg', '+65-9122-3344', 'Singaporean', 'passport', 'K8812093E', 'vip', 'Gold', 4500, false, null, null, null, 5, 62000000],
            ['Ms. Farzana Rahman', 'farzana.r@gmail.com', '+8801819556677', 'Bangladeshi', 'nid', '1992269401234', 'regular', 'Silver', 1200, false, null, null, null, 2, 24000000],
            ['Mr. Robert Miller', 'r.miller@ukmail.co.uk', '+44-7700-900123', 'British', 'passport', '533910284', 'regular', 'Gold', 3100, false, null, 'Peanuts', null, 3, 41000000],
        ];
        $guestIds = [];
        foreach ($guestSeeds as $g) {
            $gid = DB::table('guests')->insertGetId([
                'tenant_id' => $tenantId,
                'company_id' => $g[6] === 'vip' ? $corpId : null,
                'full_name' => $g[0],
                'email' => $g[1],
                'phone' => $g[2],
                'nationality' => $g[3],
                'id_type' => $g[4],
                'id_number' => $g[5],
                'vip_tier' => $g[6],
                'loyalty_tier' => $g[7],
                'loyalty_points' => $g[8],
                'is_blacklisted' => $g[9],
                'blacklist_reason' => $g[10],
                'allergies' => $g[11],
                'date_of_birth' => $g[12],
                'total_stays' => $g[13],
                'lifetime_spend_cents' => $g[14],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $guestIds[] = $gid;
        }

        // 4. Reservations covering Arrivals Today, In-House, Departures Today, Future Tape Chart
        $r0 = $rooms->get(0);
        $r1 = $rooms->get(1) ?? $r0;
        $r2 = $rooms->get(2) ?? $r0;
        $r3 = $rooms->get(3) ?? $r0;
        $r4 = $rooms->get(4) ?? $r0;
        $r5 = $rooms->get(5) ?? $r0;

        $resSeeds = [
            // Today's Arrival (VVIP, Pre-checked-in, Early check-in)
            [$guestIds[0], $r5?->id, 'CNF-2026-801', $r5?->type ?? 'Presidential Villa', 'BAR', $today, $now->copy()->addDays(3)->toDateString(), 5400000, 'confirmed', true, true, false, '14:30', 'Diplomatic arrival, green tea welcome', 'Direct Web', 5400000],
            // Today's Arrival (VIP, Pending ID & Deposit)
            [$guestIds[1], $r0?->id, 'CNF-2026-802', $r0?->type ?? 'Deluxe King', 'CORP15', $today, $now->copy()->addDays(2)->toDateString(), 1650000, 'confirmed', false, false, false, '16:00', 'Hypoallergenic pillows, high floor', 'Corporate', 0],
            // In-House Guest
            [$guestIds[2], $r4?->id, 'CNF-2026-803', $r4?->type ?? 'Executive Suite', 'BAR', $now->copy()->subDays(1)->toDateString(), $now->copy()->addDays(2)->toDateString(), 2650000, 'checked_in', true, false, false, 'In-House', 'Executive lounge access', 'Booking.com', 2650000],
            // Today's Departure (With Balance Due + Late Check-out request)
            [$guestIds[3], $r1?->id, 'CNF-2026-804', $r1?->type ?? 'Deluxe King', 'BAR', $now->copy()->subDays(2)->toDateString(), $today, 1650000, 'checked_in', false, false, true, '15:00', 'Requested late checkout 15:00', 'Direct Web', 1650000],
            // Upcoming Tape Chart Reservation (+2 to +5 days)
            [$guestIds[4], $r2?->id, 'CNF-2026-805', $r2?->type ?? 'Premier Twin', 'ADV20', $now->copy()->addDays(2)->toDateString(), $now->copy()->addDays(5)->toDateString(), 1780000, 'confirmed', false, false, false, '13:00', 'Airport pickup required', 'Expedia', 1780000],
        ];

        $resIds = [];
        foreach ($resSeeds as $idx => $rs) {
            $nights = max(1, (int) \Carbon\Carbon::parse($rs[5])->diffInDays(\Carbon\Carbon::parse($rs[6])));
            $sub = $rs[7] * $nights;
            $tax = (int) round($sub * 0.15);
            $total = $sub + $tax;

            $resId = DB::table('reservations')->insertGetId([
                'tenant_id' => $tenantId,
                'guest_id' => $rs[0],
                'company_id' => $idx === 1 ? $corpId : null,
                'room_id' => $rs[1],
                'confirmation_no' => $rs[2],
                'room_type' => $rs[3],
                'rate_plan_code' => $rs[4],
                'check_in_date' => $rs[5],
                'check_out_date' => $rs[6],
                'adults' => 2,
                'children' => 0,
                'nightly_rate_cents' => $rs[7],
                'tax_cents' => $tax,
                'total_cents' => $total,
                'deposit_required_cents' => $rs[7],
                'deposit_paid_cents' => $rs[15],
                'source' => $rs[14],
                'status' => $rs[8],
                'is_walk_in' => false,
                'is_pre_checked_in' => $rs[9],
                'early_check_in_req' => $rs[10],
                'late_check_out_req' => $rs[11],
                'eta' => $rs[12],
                'special_requests' => $rs[13],
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $resIds[] = $resId;

            // Create Folio for each reservation
            $folioId = DB::table('folios')->insertGetId([
                'tenant_id' => $tenantId,
                'reservation_id' => $resId,
                'guest_id' => $rs[0],
                'company_id' => $idx === 1 ? $corpId : null,
                'folio_number' => 'FOL-2026-' . (401 + $idx),
                'folio_type' => 'guest',
                'currency' => 'BDT',
                'total_charges_cents' => $total,
                'total_payments_cents' => $rs[15],
                'balance_cents' => $total - $rs[15],
                'status' => ($total - $rs[15]) <= 0 ? 'settled' : 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('folio_charges')->insert([
                'tenant_id' => $tenantId,
                'folio_id' => $folioId,
                'category' => 'room',
                'description' => "Room Accommodation ({$nights} nights × {$rs[3]})",
                'amount_cents' => $sub,
                'tax_cents' => $tax,
                'posted_by' => 'PMS Auto-Post',
                'posted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($rs[15] > 0) {
                DB::table('folio_payments')->insert([
                    'tenant_id' => $tenantId,
                    'folio_id' => $folioId,
                    'method' => $idx === 0 ? 'card' : 'bkash',
                    'amount_cents' => $rs[15],
                    'currency' => 'BDT',
                    'reference_no' => 'TXN-' . (9001 + $idx),
                    'received_by' => 'Front Desk Cashier',
                    'paid_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 5. Key Cards for checked-in rooms
        DB::table('key_cards')->insert([
            [
                'tenant_id' => $tenantId,
                'reservation_id' => $resIds[2],
                'room_id' => $r4?->id,
                'room_number' => $r4?->room_number ?? '301',
                'card_uid' => 'RFID-8842-A',
                'key_type' => 'guest',
                'status' => 'active',
                'valid_until' => $now->copy()->addDays(2)->setTime(12, 0),
                'issued_by' => 'Front Desk Agent',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id' => $tenantId,
                'reservation_id' => $resIds[3],
                'room_id' => $r1?->id,
                'room_number' => $r1?->room_number ?? '102',
                'card_uid' => 'RFID-8843-B',
                'key_type' => 'mobile',
                'status' => 'active',
                'valid_until' => $now->copy()->setTime(15, 0),
                'issued_by' => 'Mobile App Auto-Issue',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // 6. Guest Requests, Complaints, Wake-up Calls, Lost & Found, Waitlist
        DB::table('guest_requests')->insert([
            [
                'tenant_id' => $tenantId,
                'reservation_id' => $resIds[2],
                'room_number' => $r4?->room_number ?? '301',
                'guest_name' => 'Mr. David Chen',
                'category' => 'transport',
                'details' => 'Airport Mercedes S-Class drop-off tomorrow at 06:30 AM',
                'assigned_department' => 'Concierge & Transport',
                'priority' => 'high',
                'status' => 'open',
                'sla_minutes' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tenant_id' => $tenantId,
                'reservation_id' => $resIds[3],
                'room_number' => $r1?->room_number ?? '102',
                'guest_name' => 'Ms. Farzana Rahman',
                'category' => 'housekeeping',
                'details' => 'Extra feather-free pillow & iron board requested',
                'assigned_department' => 'Housekeeping',
                'priority' => 'normal',
                'status' => 'in_progress',
                'sla_minutes' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('wake_up_calls')->insert([
            'tenant_id' => $tenantId,
            'room_number' => $r4?->room_number ?? '301',
            'guest_name' => 'Mr. David Chen',
            'scheduled_at' => $now->copy()->addDay()->setTime(5, 30),
            'status' => 'scheduled',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('lost_found_items')->insert([
            'tenant_id' => $tenantId,
            'item_name' => 'Apple AirPods Pro (White Case)',
            'found_location' => 'Executive Lounge Sofa #3',
            'found_by' => 'Sumon (Lobby Attendant)',
            'guest_name' => 'Mr. David Chen',
            'status' => 'guest_notified',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('waitlist')->insert([
            'tenant_id' => $tenantId,
            'guest_name' => 'Engr. Kamrul Islam',
            'phone' => '+8801711998877',
            'room_type' => 'Presidential Villa',
            'check_in_date' => $now->copy()->addDays(1)->toDateString(),
            'check_out_date' => $now->copy()->addDays(3)->toDateString(),
            'priority' => 'vip',
            'status' => 'waiting',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 7. Active Cashier Shift
        $shiftId = DB::table('cashier_shifts')->insertGetId([
            'tenant_id' => $tenantId,
            'cashier_name' => 'Rasheda Akter (Front Desk)',
            'shift_name' => 'Morning Shift (07:00 - 15:00)',
            'opening_float_cents' => 5000000,
            'cash_collected_cents' => 18500000,
            'card_collected_cents' => 54000000,
            'mobile_collected_cents' => 16500000,
            'variance_cents' => 0,
            'handover_notes' => 'VVIP Ambassador Kenji Sato arriving at 14:30 (Room 302 inspected). Room 102 late checkout 15:00.',
            'status' => 'open',
            'opened_at' => $now->copy()->setTime(7, 0),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('cash_drawers')->insert([
            'tenant_id' => $tenantId,
            'cashier_shift_id' => $shiftId,
            'entry_type' => 'float',
            'amount_cents' => 5000000,
            'note' => 'Morning opening float verified by Supervisor',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

