<?php

namespace App\Modules\BookingDistribution\Services;

use Illuminate\Support\Facades\DB;

class BookingEngineBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('be_settings')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $nowUtc = now()->utc();

        DB::table('be_settings')->insert([
            'tenant_id' => $tenantId,
            'hotel_name' => 'Grand Horizon Hotel & Resort',
            'tagline' => 'Best Price Guaranteed · Direct Booking Perks',
            'primary_color' => '#0f172a',
            'custom_domain' => 'book.grandhorizon.com',
            'currency' => 'BDT',
            'tax_pct' => 15.00,
            'service_charge_pct' => 10.00,
            'same_day_cutoff_utc' => '16:00',
            'hold_minutes' => 10,
            'ota_commission_pct' => 18.00,
            'direct_perks_json' => json_encode(['Complimentary Breakfast', 'Late Check-out (2 PM)', 'Welcome Drink']),
            'is_maintenance_mode' => false,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        DB::table('be_addons')->insert([
            [
                'tenant_id' => $tenantId,
                'code' => 'ADD-AIRPORT',
                'name' => 'Private Airport Pickup (Sedan)',
                'category' => 'transfer',
                'price_cents' => 250000,
                'per_unit' => 'stay',
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'code' => 'ADD-SPA',
                'name' => '60-Min Signature Aromatherapy Spa',
                'category' => 'spa',
                'price_cents' => 350000,
                'per_unit' => 'person',
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'code' => 'ADD-EARLY',
                'name' => 'Guaranteed Early Check-in (10:00 AM)',
                'category' => 'checkin',
                'price_cents' => 150000,
                'per_unit' => 'stay',
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'code' => 'ADD-DINNER',
                'name' => 'Candlelight Buffet Dinner for Two',
                'category' => 'dining',
                'price_cents' => 420000,
                'per_unit' => 'night',
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        DB::table('promo_codes')->insert([
            [
                'tenant_id' => $tenantId,
                'code' => 'DIRECT10',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_nights' => 1,
                'max_uses' => 500,
                'used_count' => 12,
                'valid_from' => $nowUtc->copy()->subDays(10)->toDateString(),
                'valid_until' => $nowUtc->copy()->addDays(90)->toDateString(),
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
            [
                'tenant_id' => $tenantId,
                'code' => 'LONGSTAY15',
                'discount_type' => 'percent',
                'discount_value' => 15,
                'min_nights' => 3,
                'max_uses' => 200,
                'used_count' => 4,
                'valid_from' => $nowUtc->copy()->subDays(10)->toDateString(),
                'valid_until' => $nowUtc->copy()->addDays(90)->toDateString(),
                'is_active' => true,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ],
        ]);

        // Ensure at least some analytics events exist for the funnel
        DB::table('be_analytics_events')->insert([
            ['tenant_id' => $tenantId, 'session_id' => 'seed-1', 'event_type' => 'page_view', 'device_type' => 'mobile', 'created_at' => $nowUtc->copy()->subHours(3)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-1', 'event_type' => 'search', 'device_type' => 'mobile', 'created_at' => $nowUtc->copy()->subHours(3)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-1', 'event_type' => 'select_room', 'device_type' => 'mobile', 'created_at' => $nowUtc->copy()->subHours(2)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-1', 'event_type' => 'booking_confirmed', 'device_type' => 'mobile', 'created_at' => $nowUtc->copy()->subHours(2)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-2', 'event_type' => 'page_view', 'device_type' => 'desktop', 'created_at' => $nowUtc->copy()->subHours(1)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-2', 'event_type' => 'search', 'device_type' => 'desktop', 'created_at' => $nowUtc->copy()->subHours(1)],
            ['tenant_id' => $tenantId, 'session_id' => 'seed-2', 'event_type' => 'abandoned_cart', 'device_type' => 'desktop', 'created_at' => $nowUtc->copy()->subMinutes(40)],
        ]);
    }
}

