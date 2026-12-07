<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Unified Bookable Resources (Therapist, Spa Room, Venue Hall, Vehicle, Driver, Trainer, Cabana)
        if (! Schema::hasTable('bookable_resources')) {
            Schema::create('bookable_resources', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('department', 24); // spa, events, transport, gym
                $table->string('resource_type', 32); // therapist, spa_room, venue_hall, vehicle, driver, trainer, cabana
                $table->string('code', 24);
                $table->string('name', 120);
                $table->unsignedSmallInteger('capacity')->default(1);
                $table->string('status', 24)->default('available'); // available, maintenance, out_of_service, expired_docs
                $table->date('doc_expiry_date')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 2. Unified UTC Time-Slot Resource Bookings (Overlap & Folio Rules Enforced)
        if (! Schema::hasTable('resource_bookings')) {
            Schema::create('resource_bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('booking_ref', 32);
                $table->string('department', 24); // spa, events, transport, gym
                $table->foreignId('resource_id')->constrained('bookable_resources')->restrictOnDelete();
                $table->unsignedBigInteger('secondary_resource_id')->nullable(); // e.g. Spa room + therapist
                $table->string('guest_type', 20)->default('in_house'); // in_house, external, member
                $table->string('room_no', 16)->nullable();
                $table->string('guest_name', 120);
                $table->string('service_name', 140);
                $table->timestamp('start_utc')->index();
                $table->timestamp('end_utc')->index();
                $table->unsignedBigInteger('amount_cents')->default(0);
                $table->unsignedBigInteger('commission_cents')->default(0);
                $table->boolean('charged_to_folio')->default(false);
                $table->boolean('health_form_signed')->default(true);
                $table->string('status', 24)->default('confirmed'); // tentative, confirmed, in_progress, completed, cancelled, no_show
                $table->timestamps();
                $table->unique(['tenant_id', 'booking_ref']);
            });
        }

        // 3. Spa Treatments & Health Forms
        if (! Schema::hasTable('spa_treatments')) {
            Schema::create('spa_treatments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 120);
                $table->string('category', 32); // massage, facial, hydrotherapy, ayurveda
                $table->unsignedSmallInteger('duration_mins')->default(60);
                $table->unsignedSmallInteger('buffer_mins')->default(15);
                $table->unsignedBigInteger('price_cents');
                $table->decimal('commission_pct', 5, 2)->default(10.00);
                $table->string('contraindication', 160)->nullable();
                $table->boolean('requires_health_form')->default(true);
                $table->timestamps();
            });
        }

        // 4. Banquet, Wedding & Events Pipeline + BEO
        if (! Schema::hasTable('event_leads')) {
            Schema::create('event_leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('lead_no', 32);
                $table->string('client_name', 140);
                $table->string('event_type', 48); // wedding, corporate, conference, gala
                $table->string('venue_name', 100);
                $table->date('event_date');
                $table->unsignedSmallInteger('guest_count')->default(100);
                $table->string('stage', 24)->default('proposal'); // inquiry, site_visit, proposal, negotiation, contract, confirmed
                $table->unsignedBigInteger('quoted_cents')->default(0);
                $table->unsignedBigInteger('advance_paid_cents')->default(0);
                $table->unsignedTinyInteger('beo_version')->default(1);
                $table->timestamps();
            });
        }

        // 5. Transport Fleet & Concierge Requests
        if (! Schema::hasTable('transport_fleet')) {
            Schema::create('transport_fleet', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('plate_no', 32);
                $table->string('vehicle_type', 32); // sedan, suv, limousine, microbus, coach
                $table->string('model', 100);
                $table->string('driver_name', 100);
                $table->date('license_expiry');
                $table->date('fitness_expiry');
                $table->string('status', 24)->default('active'); // active, maintenance, out_of_service
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('concierge_requests')) {
            Schema::create('concierge_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('req_no', 32);
                $table->string('guest_name', 120);
                $table->string('room_no', 16)->nullable();
                $table->string('category', 32); // airport_pickup, tour, dining, ticket, vip
                $table->string('details', 180);
                $table->string('status', 24)->default('pending'); // pending, dispatched, completed
                $table->timestamps();
            });
        }

        // 6. Gym Memberships & Pool Safety Logs
        if (! Schema::hasTable('gym_memberships')) {
            Schema::create('gym_memberships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('member_code', 24);
                $table->string('member_name', 120);
                $table->string('plan_name', 64); // Monthly, Quarterly, Annual, Day Pass
                $table->date('expiry_date');
                $table->unsignedBigInteger('balance_due_cents')->default(0);
                $table->string('status', 24)->default('active'); // active, frozen, expired
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pool_status_logs')) {
            Schema::create('pool_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('pool_name', 80);
                $table->boolean('lifeguard_on_duty')->default(true);
                $table->string('lifeguard_name', 100)->nullable();
                $table->decimal('ph_level', 4, 2)->default(7.40);
                $table->decimal('chlorine_ppm', 4, 2)->default(1.80);
                $table->decimal('temp_c', 4, 1)->default(27.5);
                $table->unsignedSmallInteger('current_count')->default(12);
                $table->unsignedSmallInteger('max_capacity')->default(40);
                $table->boolean('is_open')->default(true);
                $table->timestamps();
            });
        }

        // 7. Leisure & Ancillary Audit Log
        if (! Schema::hasTable('leisure_audit_logs')) {
            Schema::create('leisure_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('actor_name', 100);
                $table->string('department', 24);
                $table->string('action', 64);
                $table->string('entity_ref', 48)->nullable();
                $table->string('summary', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leisure_audit_logs');
        Schema::dropIfExists('pool_status_logs');
        Schema::dropIfExists('gym_memberships');
        Schema::dropIfExists('concierge_requests');
        Schema::dropIfExists('transport_fleet');
        Schema::dropIfExists('event_leads');
        Schema::dropIfExists('spa_treatments');
        Schema::dropIfExists('resource_bookings');
        Schema::dropIfExists('bookable_resources');
    }
};

