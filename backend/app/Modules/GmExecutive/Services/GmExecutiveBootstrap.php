<?php

namespace App\Modules\GmExecutive\Services;

use App\Modules\SaasPlatform\Models\Tenant;
use App\Modules\TenantOwner\Services\TenantOwnerBootstrap;
use Illuminate\Support\Facades\DB;

class GmExecutiveBootstrap
{
    /**
     * Idempotently seed realistic GM / Executive data (locked night-audit KPI snapshots,
     * versioned budgets, 30/90-day forecasts, alerts, approval requests, delegations,
     * saved reports, schedules, and STR benchmarks) for the given tenant.
     */
    public static function ensureInitialized(int $tenantId): void
    {
        // Ensure tenant properties exist first
        $tenant = Tenant::find($tenantId);
        if ($tenant) {
            (new TenantOwnerBootstrap())->ensureSeeded($tenant);
        }

        if (DB::table('kpi_snapshots')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $now = now();
        $properties = DB::table('properties')
            ->where('tenant_id', $tenantId)
            ->orderBy('id')
            ->get();

        $primaryProp = $properties->first();
        $primaryPropId = $primaryProp?->id;

        // 1. Seed 14 days of night-audit locked KPI snapshots per property
        foreach ($properties as $idx => $prop) {
            $scale = $idx === 0 ? 1.0 : 0.72;
            for ($d = 14; $d >= 1; $d--) {
                $date = $now->copy()->subDays($d)->toDateString();
                $isWeekend = in_array($now->copy()->subDays($d)->dayOfWeek, [5, 6], true);
                $occ = min(98, round((($isWeekend ? 86 : 74) + (($d * 3) % 9) - ($idx * 4)), 2));
                $adr = (int) round((1850000 + ($isWeekend ? 220000 : 0)) * ($idx === 0 ? 1.0 : 0.85)); // BDT paisa (~18,500 BDT)
                $revpar = (int) round($adr * ($occ / 100));
                $roomRev = (int) round($revpar * (int) round(120 * $scale));
                $fbRev = (int) round($roomRev * 0.34);
                $spaRev = (int) round($roomRev * 0.11);
                $eventRev = (int) round($roomRev * ($isWeekend ? 0.22 : 0.09));
                $otherRev = (int) round($roomRev * 0.05);
                $totalRev = $roomRev + $fbRev + $spaRev + $eventRev + $otherRev;
                $payroll = (int) round($totalRev * 0.26);
                $utility = (int) round($totalRev * 0.07);
                $totalCost = (int) round($totalRev * 0.54);
                $gop = $totalRev - $totalCost;
                $totalRooms = max(20, (int) round(120 * $scale));
                $trevpar = (int) round($totalRev / $totalRooms);
                $goppar = (int) round($gop / $totalRooms);

                DB::table('kpi_snapshots')->insert([
                    'tenant_id' => $tenantId,
                    'property_id' => $prop->id,
                    'snapshot_date' => $date,
                    'occupancy_pct' => $occ,
                    'adr_cents' => $adr,
                    'revpar_cents' => $revpar,
                    'goppar_cents' => $goppar,
                    'trevpar_cents' => $trevpar,
                    'room_revenue_cents' => $roomRev,
                    'fb_revenue_cents' => $fbRev,
                    'spa_revenue_cents' => $spaRev,
                    'event_revenue_cents' => $eventRev,
                    'other_revenue_cents' => $otherRev,
                    'total_revenue_cents' => $totalRev,
                    'total_cost_cents' => $totalCost,
                    'payroll_cents' => $payroll,
                    'utility_cents' => $utility,
                    'gop_cents' => $gop,
                    'arrivals' => (int) round(24 * $scale),
                    'departures' => (int) round(21 * $scale),
                    'in_house' => (int) round($totalRooms * ($occ / 100)),
                    'available_rooms' => max(0, $totalRooms - (int) round($totalRooms * ($occ / 100)) - 2),
                    'ooo_rooms' => 2,
                    'no_shows' => $d % 3 === 0 ? 2 : 1,
                    'cancellations' => $d % 2 === 0 ? 3 : 2,
                    'avg_los' => $isWeekend ? 2.4 : 1.9,
                    'avg_lead_days' => $isWeekend ? 18.5 : 12.2,
                    'guest_rating' => $idx === 0 ? 4.72 : 4.54,
                    'nps_score' => $idx === 0 ? 68 : 57,
                    'is_locked' => true,
                    'locked_at' => $now->copy()->subDays($d - 1)->setTime(2, 15),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Daily Flash Report (yesterday locked)
        DB::table('daily_flash_reports')->insert([
            'tenant_id' => $tenantId,
            'property_id' => $primaryPropId,
            'report_date' => $now->copy()->subDay()->toDateString(),
            'summary_json' => json_encode([
                'occupancy_pct' => 84.5,
                'adr_cents' => 1940000,
                'revpar_cents' => 1639300,
                'gop_margin_pct' => 46.2,
                'night_audit_status' => 'Balanced & Locked',
            ]),
            'generated_by' => 'Night Audit Engine',
            'is_locked' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 3. Versioned Annual Budget + Department Budget Lines
        $budgetId = DB::table('budgets')->insertGetId([
            'tenant_id' => $tenantId,
            'property_id' => $primaryPropId,
            'fiscal_year' => (int) $now->year,
            'name' => 'FY ' . $now->year . ' Operating Budget (Mid-Year Revised)',
            'version' => 2,
            'status' => 'active',
            'currency' => 'BDT',
            'approved_by' => 'Board & Chairman',
            'notes' => 'Version 2 incorporates Q4 corporate conference demand & revised utility tariffs.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $deptTargets = [
            ['Room', 520000000, 548000000, 145000000, 141000000, 78.0, 1880000, 'Strong weekend ADR pickup (+5.4%)'],
            ['F&B', 195000000, 189000000, 108000000, 112000000, 78.0, 0, 'Seafood food-cost spike (+1.9%)'],
            ['Spa', 62000000, 67500000, 26000000, 25500000, 78.0, 0, 'Ayurveda couple package outperforming'],
            ['Banquet', 110000000, 124000000, 48000000, 51000000, 78.0, 0, '3 corporate summits added in MTD'],
            ['Laundry', 24000000, 22800000, 9500000, 9200000, 78.0, 0, 'In-line with business traveler mix'],
            ['Other', 18000000, 19200000, 6500000, 6200000, 78.0, 0, 'Airport limousine fleet utilization up'],
        ];

        foreach ($deptTargets as $row) {
            DB::table('budget_lines')->insert([
                'tenant_id' => $tenantId,
                'budget_id' => $budgetId,
                'month' => (int) $now->month,
                'department' => $row[0],
                'revenue_target_cents' => $row[1],
                'actual_revenue_cents' => $row[2],
                'cost_target_cents' => $row[3],
                'actual_cost_cents' => $row[4],
                'occupancy_target_pct' => $row[5],
                'adr_target_cents' => $row[6],
                'variance_note' => $row[7],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 4. 30-day & 90-day Forecasts (Base, Upside, Downside scenarios)
        $forecastRows = [
            [30, 'base', 2410, 185, 81.4, 1960000, 574200000, 92.5],
            [30, 'upside', 2410, 260, 86.2, 2080000, 645100000, 84.0],
            [30, 'downside', 2410, 95, 74.0, 1820000, 484800000, 86.5],
            [90, 'base', 6120, 640, 79.8, 1995000, 1719000000, 88.2],
            [90, 'upside', 6120, 890, 85.1, 2110000, 1938000000, 78.5],
            [90, 'downside', 6120, 310, 71.5, 1810000, 1397000000, 81.0],
        ];
        foreach ($forecastRows as $f) {
            DB::table('forecasts')->insert([
                'tenant_id' => $tenantId,
                'property_id' => $primaryPropId,
                'forecast_date' => $now->toDateString(),
                'horizon_days' => $f[0],
                'scenario' => $f[1],
                'on_the_books_rooms' => $f[2],
                'pickup_rooms' => $f[3],
                'predicted_occupancy_pct' => $f[4],
                'predicted_adr_cents' => $f[5],
                'predicted_revenue_cents' => $f[6],
                'confidence_pct' => $f[7],
                'model_source' => 'Rust RMS AI v2',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 5. Alert Rules + Active Executive Alerts
        $ruleRows = [
            ['OVERBOOKING_RISK', 'Overbooking Threshold', 'overbooking', 'net_availability', '<', 3, 'critical'],
            ['AR_OVERDUE_60', 'Corporate AR > 60 Days', 'finance', 'overdue_ar_bdt', '>', 500000, 'high'],
            ['DISCOUNT_ANOMALY', 'High Manual Discount Anomaly', 'anomaly', 'discount_pct', '>', 20, 'high'],
            ['STOCK_EXPIRY', 'Perishable Inventory Low / Expiring', 'inventory', 'days_to_expiry', '<', 5, 'medium'],
            ['OVERTIME_CAP', 'Department Overtime Cap', 'hr', 'overtime_hours_week', '>', 40, 'medium'],
            ['LICENSE_EXPIRY', 'Alcohol / Fire Safety License Renewal', 'license', 'days_to_expiry', '<', 30, 'high'],
        ];
        $ruleIds = [];
        foreach ($ruleRows as $r) {
            $ruleIds[$r[0]] = DB::table('alert_rules')->insertGetId([
                'tenant_id' => $tenantId,
                'code' => $r[0],
                'name' => $r[1],
                'category' => $r[2],
                'metric' => $r[3],
                'comparison_op' => $r[4],
                'threshold_value' => $r[5],
                'severity' => $r[6],
                'is_active' => true,
                'notify_channels_json' => json_encode(['dashboard', 'email', 'whatsapp']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $alertRows = [
            ['OVERBOOKING_RISK', 'overbooking', 'critical', 'Deluxe King Overbooking Risk (+2 rooms) on Friday', 'OTA Booking.com pickup spiked after corporate group block. Recommend closing discounted OTA tier.', '+2 overbooked', 'open'],
            ['AR_OVERDUE_60', 'finance', 'high', 'Corporate Account Overdue: Apex Textiles Ltd (BDT 845,000)', 'Invoice INV-2026-4102 is 42 days past due and exceeds credit limit.', 'BDT 845,000', 'open'],
            ['DISCOUNT_ANOMALY', 'anomaly', 'high', 'Unusual POS Void & 25% Discount at Sky Lounge Bar', '3 consecutive void transactions by shift cashier #14 totaling BDT 48,500.', 'BDT 48,500', 'open'],
            ['STOCK_EXPIRY', 'inventory', 'medium', 'Imported Salmon & Dairy Stock Below Par Level', 'Main Kitchen stock covers only 1.5 days; urgent PO pending GM approval.', '1.5 days cover', 'open'],
            ['LICENSE_EXPIRY', 'license', 'high', 'Bar Liquor Permit & Fire NOC Renewal Due in 22 Days', 'Compliance documents ready for Director signature.', '22 days left', 'acknowledged'],
        ];
        foreach ($alertRows as $a) {
            DB::table('alerts')->insert([
                'tenant_id' => $tenantId,
                'property_id' => $primaryPropId,
                'alert_rule_id' => $ruleIds[$a[0]] ?? null,
                'category' => $a[1],
                'severity' => $a[2],
                'title' => $a[3],
                'details' => $a[4],
                'metric_value' => $a[5],
                'status' => $a[6],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 6. Approval Requests (Discount, Refund, Comp, Rate Override, PO, Leave, Overtime)
        // Note: requested_by_user_id set to 9901..9906 so the logged-in GM can legitimately approve/reject
        // while self-approval protection is actively enforced if a user requests & tries to approve their own.
        $approvals = [
            ['discount', 'APR-2026-101', '22% Corporate Group Discount — Grameenphone Summit (18 rooms)', 'Front Office', 34200000, 9901, 'Tariq Hasan (Front Office Mgr)', 'Repeat enterprise client guaranteeing BDT 1.5M banquet spend.', 'high'],
            ['po', 'APR-2026-102', 'Urgent Kitchen Seafood & Imported Dairy PO #PO-8842', 'Procurement', 28500000, 9902, 'Farhana Akter (Purchase Mgr)', 'Weekend buffet occupancy reached 91%; stock below par.', 'urgent'],
            ['refund', 'APR-2026-103', 'Partial Folio Refund — AC Noise Complaint (Suite 602)', 'Guest Relations', 8500000, 9903, 'Nadia Islam (Duty Manager)', 'Guest relocated to Presidential Wing; 50% night refund promised.', 'high'],
            ['rate_override', 'APR-2026-104', 'Rate Override Below Floor for Diplomatic Delegation (5 nights)', 'Revenue', 19000000, 9904, 'Kamrul Chowdhury (Revenue Mgr)', 'Embassy annual contract renewal incentive.', 'normal'],
            ['complimentary', 'APR-2026-105', 'Complimentary Spa Couple Package for VVIP Anniversary', 'Spa & Wellness', 3200000, 9905, 'Sadia Rahman (Spa Director)', 'Loyalty Platinum member (14th stay this year).', 'normal'],
            ['overtime', 'APR-2026-106', 'Housekeeping Weekend Overtime (6 attendants, 24 hrs)', 'Housekeeping', 1800000, 9906, 'Rafiq Mia (Exec Housekeeper)', 'Back-to-back wedding checkout & corporate arrival turnover.', 'normal'],
        ];
        foreach ($approvals as $ap) {
            DB::table('approval_requests')->insert([
                'tenant_id' => $tenantId,
                'property_id' => $primaryPropId,
                'request_type' => $ap[0],
                'reference_code' => $ap[1],
                'title' => $ap[2],
                'department' => $ap[3],
                'amount_cents' => $ap[4],
                'currency' => 'BDT',
                'requested_by_user_id' => $ap[5],
                'requested_by_name' => $ap[6],
                'reason' => $ap[7],
                'priority' => $ap[8],
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 7. Approval Delegation sample
        DB::table('approval_delegations')->insert([
            'tenant_id' => $tenantId,
            'delegator_name' => 'General Manager',
            'delegate_name' => 'Resident Manager (Ashraf Ali)',
            'starts_at' => $now->copy()->addDays(10)->toDateString(),
            'ends_at' => $now->copy()->addDays(14)->toDateString(),
            'scopes_json' => json_encode(['discount', 'complimentary', 'leave']),
            'is_active' => true,
            'reason' => 'Scheduled annual tourism board summit travel',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 8. Saved Reports & Schedules
        $reports = [
            ['DAILY_FLASH', 'Daily Executive Flash Report', 'daily_flash', 'email', 'daily', '07:30', 'pdf'],
            ['WEEKLY_MGMT', 'Weekly Management & Department Scorecard', 'weekly_mgmt', 'whatsapp', 'weekly', '08:30', 'pdf'],
            ['MONTHLY_BOARD', 'Monthly Board P&L, GOP & STR Benchmark Pack', 'monthly_board', 'email', 'monthly', '09:00', 'excel'],
        ];
        foreach ($reports as $rep) {
            $repId = DB::table('saved_reports')->insertGetId([
                'tenant_id' => $tenantId,
                'code' => $rep[0],
                'name' => $rep[1],
                'report_type' => $rep[2],
                'config_json' => json_encode(['include_gop' => true, 'include_str' => true]),
                'shared_with_json' => json_encode(['owner@hotel.com', 'gm@hotel.com', 'finance@hotel.com']),
                'last_run_at' => $now->copy()->subHours(6),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('report_schedules')->insert([
                'tenant_id' => $tenantId,
                'saved_report_id' => $repId,
                'channel' => $rep[3],
                'recipients_json' => json_encode(['gm@aureliahms.com', '+8801711000001']),
                'frequency' => $rep[4],
                'run_time' => $rep[5],
                'format' => $rep[6],
                'is_active' => true,
                'last_sent_at' => $now->copy()->subHours(6),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 9. STR / Comp Set Benchmark Data
        foreach ($properties as $idx => $prop) {
            $hOcc = $idx === 0 ? 84.5 : 76.2;
            $cOcc = $idx === 0 ? 77.8 : 74.0;
            $hAdr = $idx === 0 ? 1940000 : 1620000;
            $cAdr = $idx === 0 ? 1820000 : 1590000;
            $hRev = (int) round($hAdr * ($hOcc / 100));
            $cRev = (int) round($cAdr * ($cOcc / 100));

            DB::table('benchmark_data')->insert([
                'tenant_id' => $tenantId,
                'property_id' => $prop->id,
                'snapshot_date' => $now->copy()->subDay()->toDateString(),
                'comp_set_name' => $idx === 0 ? 'Dhaka Gulshan 5-Star Comp Set' : 'Cox\'s Bazar Luxury Resort Comp Set',
                'hotel_occ_pct' => $hOcc,
                'comp_occ_pct' => $cOcc,
                'hotel_adr_cents' => $hAdr,
                'comp_adr_cents' => $cAdr,
                'hotel_revpar_cents' => $hRev,
                'comp_revpar_cents' => $cRev,
                'mpi_index' => round(($hOcc / max(1, $cOcc)) * 100, 2),
                'ari_index' => round(($hAdr / max(1, $cAdr)) * 100, 2),
                'rgi_index' => round(($hRev / max(1, $cRev)) * 100, 2),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}

