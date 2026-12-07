<?php

namespace App\Modules\SpaWellness\Services;

use Illuminate\Support\Facades\DB;

class LeisureBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('bookable_resources')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        DB::transaction(function () use ($tenantId): void {
            $now = now();
            $today = date('Y-m-d');

            // 1. Unified Bookable Resources across all 4 Departments
            $resSpaTherapist = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'spa', 'resource_type' => 'therapist', 'code' => 'TH-01', 'name' => 'Maya Gurung (Senior Therapist)', 'capacity' => 1, 'status' => 'available', 'doc_expiry_date' => '2027-08-01', 'created_at' => $now, 'updated_at' => $now]);
            $resSpaRoom = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'spa', 'resource_type' => 'spa_room', 'code' => 'SR-01', 'name' => 'Lotus Couple Suite', 'capacity' => 2, 'status' => 'available', 'created_at' => $now, 'updated_at' => $now]);
            $resBallroom = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'events', 'resource_type' => 'venue_hall', 'code' => 'VH-01', 'name' => 'Grand Ballroom (Divisible)', 'capacity' => 600, 'status' => 'available', 'created_at' => $now, 'updated_at' => $now]);
            $resLimousine = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'transport', 'resource_type' => 'vehicle', 'code' => 'TR-01', 'name' => 'Mercedes E-Class (DHAKA-GA-19-4421)', 'capacity' => 3, 'status' => 'available', 'doc_expiry_date' => '2027-05-15', 'created_at' => $now, 'updated_at' => $now]);
            $resTrainer = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'gym', 'resource_type' => 'trainer', 'code' => 'PT-01', 'name' => 'Coach Arif (Certified PT)', 'capacity' => 1, 'status' => 'available', 'doc_expiry_date' => '2027-03-10', 'created_at' => $now, 'updated_at' => $now]);
            $resCabana = DB::table('bookable_resources')->insertGetId(['tenant_id' => $tenantId, 'department' => 'gym', 'resource_type' => 'cabana', 'code' => 'CB-01', 'name' => 'Infinity Poolside Cabana #1', 'capacity' => 4, 'status' => 'available', 'created_at' => $now, 'updated_at' => $now]);

            // 2. Seed UTC Resource Bookings via Engine
            $engine = new ResourceBookingEngine;
            $engine->bookSlot($tenantId, [
                'department' => 'spa',
                'resource_id' => $resSpaTherapist,
                'secondary_resource_id' => $resSpaRoom,
                'guest_type' => 'in_house',
                'room_no' => '802',
                'guest_name' => 'Sarah Al-Mansoor',
                'service_name' => 'Balinese Aromatherapy (60m)',
                'start_utc' => $today.' 09:00:00',
                'end_utc' => $today.' 10:15:00',
                'amount_cents' => 850000,
                'commission_cents' => 85000,
                'charged_to_folio' => true,
                'health_form_signed' => true,
            ], 'Spa Reception');

            $engine->bookSlot($tenantId, [
                'department' => 'events',
                'resource_id' => $resBallroom,
                'guest_type' => 'external',
                'guest_name' => 'Apex Telecom Annual Gala',
                'service_name' => 'Grand Ballroom Full-Day Banquet',
                'start_utc' => $today.' 12:00:00',
                'end_utc' => $today.' 18:00:00',
                'amount_cents' => 45000000,
                'charged_to_folio' => false,
            ], 'Events Manager');

            $engine->bookSlot($tenantId, [
                'department' => 'transport',
                'resource_id' => $resLimousine,
                'guest_type' => 'in_house',
                'room_no' => '901',
                'guest_name' => 'Dr. Farhan Ahmed (EK585)',
                'service_name' => 'DAC Airport VIP Pickup',
                'start_utc' => $today.' 14:00:00',
                'end_utc' => $today.' 15:30:00',
                'amount_cents' => 450000,
                'charged_to_folio' => true,
            ], 'Concierge');

            $engine->bookSlot($tenantId, [
                'department' => 'gym',
                'resource_id' => $resTrainer,
                'secondary_resource_id' => $resCabana,
                'guest_type' => 'member',
                'guest_name' => 'Tanvir Hossain (#MEM-401)',
                'service_name' => 'Personal Training + Pool Cabana',
                'start_utc' => $today.' 11:00:00',
                'end_utc' => $today.' 12:00:00',
                'amount_cents' => 300000,
                'commission_cents' => 60000,
                'charged_to_folio' => false,
            ], 'Gym Front Desk');

            // 3. Department Specific Data
            DB::table('spa_treatments')->insert([
                ['tenant_id' => $tenantId, 'code' => 'SPA-01', 'name' => 'Balinese Aromatherapy Massage', 'category' => 'massage', 'duration_mins' => 60, 'buffer_mins' => 15, 'price_cents' => 850000, 'commission_pct' => 10.0, 'contraindication' => 'Avoid deep tissue during 1st trimester pregnancy', 'requires_health_form' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'SPA-02', 'name' => 'Hot Stone Detox Therapy', 'category' => 'ayurveda', 'duration_mins' => 75, 'buffer_mins' => 15, 'price_cents' => 1100000, 'commission_pct' => 12.0, 'contraindication' => 'Not advised for severe hypertension', 'requires_health_form' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('event_leads')->insert([
                ['tenant_id' => $tenantId, 'lead_no' => 'EVT-2026-19', 'client_name' => 'Apex Telecom Annual Gala', 'event_type' => 'corporate', 'venue_name' => 'Grand Ballroom (Divisible)', 'event_date' => $today, 'guest_count' => 350, 'stage' => 'confirmed', 'quoted_cents' => 45000000, 'advance_paid_cents' => 22500000, 'beo_version' => 2, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'lead_no' => 'EVT-2026-24', 'client_name' => 'Karim & Ayesha Wedding Reception', 'event_type' => 'wedding', 'venue_name' => 'Grand Ballroom (Divisible)', 'event_date' => date('Y-m-d', strtotime('+14 days')), 'guest_count' => 500, 'stage' => 'proposal', 'quoted_cents' => 85000000, 'advance_paid_cents' => 0, 'beo_version' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('transport_fleet')->insert([
                ['tenant_id' => $tenantId, 'plate_no' => 'DHAKA-GA-19-4421', 'vehicle_type' => 'limousine', 'model' => 'Mercedes-Benz E-Class', 'driver_name' => 'Md. Jewel Mia', 'license_expiry' => '2027-05-15', 'fitness_expiry' => '2027-02-10', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'plate_no' => 'DHAKA-CHA-14-8812', 'vehicle_type' => 'suv', 'model' => 'Toyota Prado VX', 'driver_name' => 'Salim Reza', 'license_expiry' => '2027-09-01', 'fitness_expiry' => date('Y-m-d', strtotime('+12 days')), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('concierge_requests')->insert([
                ['tenant_id' => $tenantId, 'req_no' => 'CON-2026-08', 'guest_name' => 'Dr. Farhan Ahmed', 'room_no' => '901', 'category' => 'airport_pickup', 'details' => 'Flight EK585 tracking — VIP meet & greet board', 'status' => 'dispatched', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('gym_memberships')->insert([
                ['tenant_id' => $tenantId, 'member_code' => 'MEM-401', 'member_name' => 'Tanvir Hossain', 'plan_name' => 'Annual Platinum', 'expiry_date' => '2027-06-30', 'balance_due_cents' => 0, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'member_code' => 'MEM-412', 'member_name' => 'Farzana Karim', 'plan_name' => 'Quarterly Wellness', 'expiry_date' => date('Y-m-d', strtotime('+5 days')), 'balance_due_cents' => 1500000, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('pool_status_logs')->insert([
                ['tenant_id' => $tenantId, 'pool_name' => 'Infinity Rooftop Pool', 'lifeguard_on_duty' => true, 'lifeguard_name' => 'Hasibul Islam (Certified)', 'ph_level' => 7.4, 'chlorine_ppm' => 1.8, 'temp_c' => 27.5, 'current_count' => 12, 'max_capacity' => 40, 'is_open' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        });
    }
}

