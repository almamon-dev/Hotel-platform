<?php

namespace App\Modules\TenantOwner\Services;

use App\Modules\SaasPlatform\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantOwnerBootstrap
{
    public function ensureSeeded(Tenant $tenant): void
    {
        $tid = $tenant->id;
        $now = now();

        if (! DB::table('properties')->where('tenant_id', $tid)->exists()) {
            $propId = DB::table('properties')->insertGetId([
                'tenant_id' => $tid,
                'name' => $tenant->name,
                'brand_group' => 'Flagship Collection',
                'address' => ($tenant->city ?? 'Dhaka') . ', ' . ($tenant->country ?? 'Bangladesh'),
                'city' => $tenant->city ?? 'Dhaka',
                'star_rating' => 5,
                'timezone' => 'Asia/Dhaka',
                'currency' => $tenant->currency ?: 'USD',
                'language' => 'en',
                'check_in_time' => '14:00',
                'check_out_time' => '12:00',
                'cancellation_policy' => 'Free cancellation up to 24h before check-in',
                'status' => 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $bldgId = DB::table('buildings')->insertGetId([
                'tenant_id' => $tid,
                'property_id' => $propId,
                'name' => 'Main Tower',
                'wing' => 'North Wing',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('floors')->insert([
                ['tenant_id' => $tid, 'building_id' => $bldgId, 'floor_number' => 1, 'label' => '1st Floor — Standard', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'building_id' => $bldgId, 'floor_number' => 2, 'label' => '2nd Floor — Deluxe', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'building_id' => $bldgId, 'floor_number' => 3, 'label' => '3rd Floor — Executive Suites', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('room_types')->insert([
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Standard Room', 'max_occupancy' => 2, 'base_rate_cents' => 9500, 'amenities' => json_encode(['Wi-Fi', 'AC', 'Smart TV']), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Deluxe Room', 'max_occupancy' => 3, 'base_rate_cents' => 14500, 'amenities' => json_encode(['Wi-Fi', 'Balcony', 'Minibar', 'Breakfast']), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Executive Suite', 'max_occupancy' => 4, 'base_rate_cents' => 26000, 'amenities' => json_encode(['Lounge Access', 'Jacuzzi', 'Butler']), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Presidential Penthouse', 'max_occupancy' => 4, 'base_rate_cents' => 39000, 'amenities' => json_encode(['Private Pool', 'Airport Limo', '24/7 Butler']), 'created_at' => $now, 'updated_at' => $now],
            ]);

            $frontDept = DB::table('departments')->insertGetId([
                'tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Front Office', 'cost_center_code' => 'CC-100', 'head_name' => 'Front Desk Lead', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $fbDept = DB::table('departments')->insertGetId([
                'tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Food & Beverage', 'cost_center_code' => 'CC-200', 'head_name' => 'F&B Director', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('departments')->insert([
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Housekeeping & Maintenance', 'cost_center_code' => 'CC-300', 'head_name' => 'Executive Housekeeper', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Finance & Accounts', 'cost_center_code' => 'CC-400', 'head_name' => 'Financial Controller', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'name' => 'Security & Engineering', 'cost_center_code' => 'CC-500', 'head_name' => 'Chief Security Officer', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('outlets')->insert([
                ['tenant_id' => $tid, 'property_id' => $propId, 'department_id' => $fbDept, 'name' => 'Aurelia All-Day Dining', 'type' => 'restaurant', 'revenue_center_code' => 'RC-201', 'open_hours' => '06:30 - 23:00', 'service_charge_pct' => 10.00, 'tax_pct' => 15.00, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'department_id' => $fbDept, 'name' => 'Skyline Rooftop Lounge', 'type' => 'bar', 'revenue_center_code' => 'RC-202', 'open_hours' => '17:00 - 01:00', 'service_charge_pct' => 10.00, 'tax_pct' => 15.00, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'property_id' => $propId, 'department_id' => $frontDept, 'name' => 'Grand Ballroom & Banquet', 'type' => 'banquet', 'revenue_center_code' => 'RC-301', 'open_hours' => '08:00 - 23:30', 'service_charge_pct' => 10.00, 'tax_pct' => 15.00, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! DB::table('roles')->where('tenant_id', $tid)->exists()) {
            DB::table('roles')->insert([
                ['tenant_id' => $tid, 'key' => 'owner', 'name' => 'Tenant Owner', 'is_system' => true, 'mask_sensitive_data' => false, 'max_discount_pct' => 100, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'gm', 'name' => 'GM / Executive', 'is_system' => true, 'mask_sensitive_data' => false, 'max_discount_pct' => 30, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'front_desk', 'name' => 'Front Desk', 'is_system' => true, 'mask_sensitive_data' => true, 'max_discount_pct' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'housekeeping', 'name' => 'Housekeeping & Maintenance', 'is_system' => true, 'mask_sensitive_data' => true, 'max_discount_pct' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'fb_pos', 'name' => 'F&B / POS', 'is_system' => true, 'mask_sensitive_data' => true, 'max_discount_pct' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'finance', 'name' => 'Finance', 'is_system' => true, 'mask_sensitive_data' => false, 'max_discount_pct' => 15, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'hr', 'name' => 'HR', 'is_system' => true, 'mask_sensitive_data' => false, 'max_discount_pct' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'key' => 'security', 'name' => 'Security', 'is_system' => true, 'mask_sensitive_data' => true, 'max_discount_pct' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('approval_rules')->insert([
                ['tenant_id' => $tid, 'rule_type' => 'discount', 'condition_label' => 'Discount > 10% on room folio', 'approver_role' => 'gm', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'rule_type' => 'refund', 'condition_label' => 'Guest refund > $200 / ৳20,000', 'approver_role' => 'finance', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'rule_type' => 'po', 'condition_label' => 'Purchase order > $1,000', 'approver_role' => 'owner', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! DB::table('tenant_settings')->where('tenant_id', $tid)->exists()) {
            DB::table('tenant_settings')->insert([
                'tenant_id' => $tid,
                'language' => 'en',
                'date_format' => 'Y-m-d',
                'require_2fa_for_admins' => true,
                'session_timeout_minutes' => 60,
                'invoice_prefix' => 'INV',
                'mushak_bin' => $tenant->bin_tin ?? '001245678-0101',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('branding')->insert([
                'tenant_id' => $tid,
                'primary_color' => '#0c2e4b',
                'accent_color' => '#006a4e',
                'font_family' => 'Plus Jakarta Sans',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('tax_rates')->insert([
                ['tenant_id' => $tid, 'name' => 'Bangladesh VAT (Mushak 6.3)', 'rate_pct' => 15.00, 'applies_to' => 'all', 'exempt_foreign_guests' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'name' => 'Hotel Service Charge', 'rate_pct' => 10.00, 'applies_to' => 'all', 'exempt_foreign_guests' => false, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('currencies')->insert([
                ['tenant_id' => $tid, 'code' => 'USD', 'symbol' => '$', 'is_base' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'code' => 'BDT', 'symbol' => '৳', 'is_base' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('exchange_rates')->insert([
                ['tenant_id' => $tid, 'from_currency' => 'USD', 'to_currency' => 'BDT', 'rate' => 119.5000, 'mode' => 'manual', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! DB::table('integrations')->where('tenant_id', $tid)->exists()) {
            DB::table('integrations')->insert([
                ['tenant_id' => $tid, 'category' => 'ota', 'provider' => 'Booking.com Channel Manager', 'status' => 'connected', 'last_synced_at' => $now->copy()->subMinutes(12), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'category' => 'payment', 'provider' => 'SSLCommerz + bKash / Nagad', 'status' => 'connected', 'last_synced_at' => $now->copy()->subMinutes(5), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'category' => 'messaging', 'provider' => 'SMS & WhatsApp Gateway', 'status' => 'connected', 'last_synced_at' => $now->copy()->subMinutes(18), 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tid, 'category' => 'hardware', 'provider' => 'RFID Smart Door Lock & Key Card', 'status' => 'disconnected', 'last_synced_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('backups')->insert([
                ['tenant_id' => $tid, 'label' => 'Daily Automated Snapshot — ' . now()->toDateString(), 'size_mb' => 48, 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (! DB::table('onboarding_steps')->where('tenant_id', $tid)->exists()) {
            $steps = [
                [1, 'create_property', 'Create Primary Property & Floors', true],
                [2, 'setup_rooms', 'Configure Room Types & Room Inventory', true],
                [3, 'configure_tax', 'Set Up VAT, Service Charge & Mushak BIN', true],
                [4, 'invite_staff', 'Create Staff Users & Assign Roles', true],
                [5, 'rate_plans', 'Configure Seasonal Rate Plans & Rust RMS', false],
                [6, 'payment_gateway', 'Connect bKash / Nagad / SSLCommerz', true],
                [7, 'ota_sync', 'Map Booking.com / Agoda OTA Channels', false],
                [8, 'test_booking', 'Complete End-to-End Test Check-In', true],
                [9, 'go_live', 'Verify Domain SSL & Go Live', false],
            ];
            foreach ($steps as [$order, $key, $title, $done]) {
                DB::table('onboarding_steps')->insert([
                    'tenant_id' => $tid,
                    'step_order' => $order,
                    'step_key' => $key,
                    'title' => $title,
                    'completed' => $done,
                    'completed_at' => $done ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}

