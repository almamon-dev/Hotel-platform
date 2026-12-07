<?php

namespace App\Modules\RevenueManagement\Services;

use Illuminate\Support\Facades\DB;

class RevenueBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('rms_rate_plans')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        DB::transaction(function () use ($tenantId): void {
            $now = now();
            $today = date('Y-m-d');

            // 1. Rate Plans & Packages
            DB::table('rms_rate_plans')->insert([
                ['tenant_id' => $tenantId, 'code' => 'BAR', 'name' => 'Best Available Rate (Flexible)', 'plan_type' => 'bar', 'meal_plan' => 'BB', 'cancellation_policy' => 'Free cancel up to 24h before arrival', 'derived_offset_pct' => 0.00, 'channels' => 'Direct,Booking.com,Expedia,Agoda', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'NONREF', 'name' => 'Advance Purchase Non-Refundable', 'plan_type' => 'non_refundable', 'meal_plan' => 'BB', 'cancellation_policy' => 'Non-refundable, full prepayment', 'derived_offset_pct' => -15.00, 'channels' => 'Direct,Booking.com,Expedia', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'CORP', 'name' => 'Corporate Negotiated Rate', 'plan_type' => 'corporate', 'meal_plan' => 'BB', 'cancellation_policy' => 'Free cancel until 18:00 day of arrival', 'derived_offset_pct' => -12.00, 'channels' => 'Direct,GDS Sabre', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'SPAPKG', 'name' => 'Wellness Retreat (Room + Spa + Dinner)', 'plan_type' => 'package', 'meal_plan' => 'HB', 'cancellation_policy' => 'Free cancel 48h prior', 'derived_offset_pct' => 25.00, 'channels' => 'Direct', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 2. 7-Day Rate Calendar (Deluxe King & Executive Suite) + Pickup/Pace
            $roomTypes = [
                ['name' => 'Deluxe King', 'base' => 1200000, 'floor' => 850000, 'ceiling' => 1950000, 'total' => 24],
                ['name' => 'Executive Suite', 'base' => 2200000, 'floor' => 1600000, 'ceiling' => 3500000, 'total' => 10],
            ];

            for ($d = 0; $d < 7; $d++) {
                $stayDate = date('Y-m-d', strtotime("+{$d} days"));
                $isWeekend = in_array((int) date('N', strtotime($stayDate)), [5, 6], true);
                $demand = $isWeekend ? 'high' : ($d === 2 ? 'peak' : 'medium');
                $mult = $demand === 'peak' ? 1.15 : ($demand === 'high' ? 1.08 : 1.00);

                foreach ($roomTypes as $rt) {
                    $sold = $demand === 'peak' ? (int) round($rt['total'] * 0.88) : ($demand === 'high' ? (int) round($rt['total'] * 0.78) : (int) round($rt['total'] * 0.62));
                    DB::table('rms_rates')->insert([
                        'tenant_id' => $tenantId,
                        'stay_date' => $stayDate,
                        'room_type' => $rt['name'],
                        'rate_plan_code' => 'BAR',
                        'rate_cents' => (int) round($rt['base'] * $mult),
                        'floor_cents' => $rt['floor'],
                        'ceiling_cents' => $rt['ceiling'],
                        'rooms_total' => $rt['total'],
                        'rooms_sold' => $sold,
                        'demand_level' => $demand,
                        'sync_status' => 'synced',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $otb = $demand === 'peak' ? 30 : ($demand === 'high' ? 27 : 21);
                $adr = $demand === 'peak' ? 1580000 : ($demand === 'high' ? 1480000 : 1360000);
                DB::table('rms_pickup_pace')->insert([
                    'tenant_id' => $tenantId,
                    'stay_date' => $stayDate,
                    'event_name' => $d === 2 ? 'Dhaka Corporate Tech Summit' : ($isWeekend ? 'Weekend Leisure Peak' : null),
                    'otb_rooms' => $otb,
                    'ly_otb_rooms' => max(12, $otb - 4),
                    'pickup_1d' => 3 + ($d % 3),
                    'pickup_3d' => 7 + ($d % 4),
                    'pickup_7d' => 14 + ($d % 5),
                    'adr_cents' => $adr,
                    'forecast_revenue_cents' => $otb * $adr,
                    'budget_revenue_cents' => 24 * 1350000,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Restrictions
            DB::table('rms_restrictions')->insert([
                ['tenant_id' => $tenantId, 'stay_date' => date('Y-m-d', strtotime('+2 days')), 'room_type' => 'Deluxe King', 'channel' => 'Booking.com', 'min_stay' => 2, 'max_stay' => 14, 'cta' => false, 'ctd' => false, 'stop_sell' => false, 'overbooking_limit' => 2, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'stay_date' => date('Y-m-d', strtotime('+2 days')), 'room_type' => 'Executive Suite', 'channel' => 'ALL', 'min_stay' => 2, 'max_stay' => 10, 'cta' => true, 'ctd' => false, 'stop_sell' => false, 'overbooking_limit' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 4. Competitor Rates & Rate Parity + STR Indices
            DB::table('rms_competitor_rates')->insert([
                ['tenant_id' => $tenantId, 'stay_date' => $today, 'competitor_name' => 'Pan Pacific Sonargaon', 'room_type' => 'Deluxe King', 'our_rate_cents' => 1200000, 'comp_rate_cents' => 1280000, 'comp_available' => true, 'parity_violation' => false, 'ota_source' => 'Booking.com', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'stay_date' => $today, 'competitor_name' => 'InterContinental Dhaka', 'room_type' => 'Deluxe King', 'our_rate_cents' => 1200000, 'comp_rate_cents' => 1350000, 'comp_available' => true, 'parity_violation' => true, 'ota_source' => 'Agoda', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'stay_date' => date('Y-m-d', strtotime('+2 days')), 'competitor_name' => 'Radisson Blu Water Garden', 'room_type' => 'Executive Suite', 'our_rate_cents' => 2530000, 'comp_rate_cents' => 2420000, 'comp_available' => true, 'parity_violation' => false, 'ota_source' => 'Expedia', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('rms_market_indices')->insert([
                ['tenant_id' => $tenantId, 'period_label' => 'Today', 'mpi' => 108.40, 'ari' => 104.20, 'rgi' => 112.95, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'period_label' => 'MTD', 'mpi' => 105.10, 'ari' => 102.80, 'rgi' => 108.04, 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 5. Dynamic Pricing Rules & Recommendations
            DB::table('rms_pricing_rules')->insert([
                ['tenant_id' => $tenantId, 'name' => 'High Occupancy Yield Boost', 'condition_summary' => 'Occupancy >= 80% within 7 days', 'adjustment_pct' => 8.00, 'mode' => 'approval_required', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'name' => 'Low Pace Midweek Stimulus', 'condition_summary' => 'Occupancy < 45% within 5 days', 'adjustment_pct' => -10.00, 'mode' => 'advisory', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('rms_pricing_recommendations')->insert([
                ['tenant_id' => $tenantId, 'stay_date' => date('Y-m-d', strtotime('+2 days')), 'room_type' => 'Deluxe King', 'current_rate_cents' => 1380000, 'recommended_rate_cents' => 1490000, 'rationale' => 'Summit date at 88% OTB occupancy (+8% yield opportunity)', 'created_by_id' => 99901, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'stay_date' => date('Y-m-d', strtotime('+4 days')), 'room_type' => 'Executive Suite', 'current_rate_cents' => 2376000, 'recommended_rate_cents' => 2550000, 'rationale' => 'Weekend demand high; competitor rates +6% higher', 'created_by_id' => 99901, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 6. Channel Performance, Group Displacement & Promotions
            DB::table('rms_channel_performance')->insert([
                ['tenant_id' => $tenantId, 'channel_name' => 'Direct Website & Walk-in', 'channel_type' => 'direct', 'room_nights' => 310, 'gross_revenue_cents' => 428000000, 'commission_cents' => 0, 'cancel_rate_pct' => 3.20, 'sync_status' => 'healthy', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'channel_name' => 'Booking.com', 'channel_type' => 'ota', 'room_nights' => 245, 'gross_revenue_cents' => 348000000, 'commission_cents' => 52200000, 'cancel_rate_pct' => 14.50, 'sync_status' => 'healthy', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'channel_name' => 'Expedia & Agoda', 'channel_type' => 'ota', 'room_nights' => 135, 'gross_revenue_cents' => 189000000, 'commission_cents' => 30240000, 'cancel_rate_pct' => 11.80, 'sync_status' => 'warning', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'channel_name' => 'Corporate & Sabre GDS', 'channel_type' => 'corporate', 'room_nights' => 160, 'gross_revenue_cents' => 211000000, 'commission_cents' => 10550000, 'cancel_rate_pct' => 4.10, 'sync_status' => 'healthy', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('rms_group_requests')->insert([
                ['tenant_id' => $tenantId, 'group_name' => 'SAARC Fintech Conference Block', 'arrival_date' => date('Y-m-d', strtotime('+12 days')), 'room_nights' => 45, 'quoted_adr_cents' => 1120000, 'catering_revenue_cents' => 18500000, 'displaced_transient_cents' => 42000000, 'net_displacement_gain_cents' => 26900000, 'status' => 'evaluating', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('rms_promotions')->insert([
                ['tenant_id' => $tenantId, 'code' => 'DIRECT10', 'title' => 'Direct Web Exclusive 10% Off + Breakfast', 'discount_pct' => 10.00, 'channel' => 'Direct Website', 'bookings_count' => 84, 'revenue_generated_cents' => 108500000, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('rms_audit_logs')->insert([
                ['tenant_id' => $tenantId, 'actor_name' => 'RMS Engine', 'action' => 'bootstrap.seeded', 'entity_ref' => $today, 'summary' => 'Initialized 7-day Rate Calendar, Restrictions, Pickup/Pace, STR Indices & Pricing Engine.', 'created_at' => $now],
            ]);
        });
    }
}

