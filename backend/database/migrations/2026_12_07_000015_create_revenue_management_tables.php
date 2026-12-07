<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Rate Plans & Packages
        if (! Schema::hasTable('rms_rate_plans')) {
            Schema::create('rms_rate_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->string('plan_type', 32); // bar, non_refundable, early_bird, corporate, package, member
                $table->string('meal_plan', 32)->default('RO'); // RO, BB, HB, FB
                $table->string('cancellation_policy', 120)->default('Free cancel 24h prior');
                $table->decimal('derived_offset_pct', 5, 2)->default(0.00); // e.g. -15.00 from BAR
                $table->string('channels', 120)->default('Direct,Booking.com,Expedia');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 2. Rate Calendar (with Floor & Ceiling Guardrails, Integer Paisa/Cents)
        if (! Schema::hasTable('rms_rates')) {
            Schema::create('rms_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date')->index();
                $table->string('room_type', 64);
                $table->string('rate_plan_code', 24)->default('BAR');
                $table->unsignedBigInteger('rate_cents');
                $table->unsignedBigInteger('floor_cents');
                $table->unsignedBigInteger('ceiling_cents');
                $table->unsignedSmallInteger('rooms_total')->default(20);
                $table->unsignedSmallInteger('rooms_sold')->default(0);
                $table->string('demand_level', 16)->default('medium'); // low, medium, high, peak
                $table->string('sync_status', 20)->default('synced'); // synced, pending, failed
                $table->timestamps();
                $table->unique(['tenant_id', 'stay_date', 'room_type', 'rate_plan_code'], 'rms_rates_unique_cell');
            });
        }

        // 3. Rate Changes Audit History
        if (! Schema::hasTable('rms_rate_changes')) {
            Schema::create('rms_rate_changes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date');
                $table->string('room_type', 64);
                $table->string('rate_plan_code', 24);
                $table->unsignedBigInteger('old_rate_cents');
                $table->unsignedBigInteger('new_rate_cents');
                $table->string('reason', 255);
                $table->string('changed_by_name', 100);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 4. Restrictions, Stop-Sells & Overbooking Limits
        if (! Schema::hasTable('rms_restrictions')) {
            Schema::create('rms_restrictions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date')->index();
                $table->string('room_type', 64);
                $table->string('channel', 48)->default('ALL');
                $table->unsignedTinyInteger('min_stay')->default(1);
                $table->unsignedTinyInteger('max_stay')->default(30);
                $table->boolean('cta')->default(false); // Closed to Arrival
                $table->boolean('ctd')->default(false); // Closed to Departure
                $table->boolean('stop_sell')->default(false);
                $table->unsignedTinyInteger('overbooking_limit')->default(2);
                $table->timestamps();
            });
        }

        // 5. Pickup, Pace & Demand Forecasts
        if (! Schema::hasTable('rms_pickup_pace')) {
            Schema::create('rms_pickup_pace', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date')->index();
                $table->string('event_name', 120)->nullable();
                $table->unsignedSmallInteger('otb_rooms')->default(0);
                $table->unsignedSmallInteger('ly_otb_rooms')->default(0); // Last year same time
                $table->unsignedSmallInteger('pickup_1d')->default(0);
                $table->unsignedSmallInteger('pickup_3d')->default(0);
                $table->unsignedSmallInteger('pickup_7d')->default(0);
                $table->unsignedBigInteger('adr_cents')->default(0);
                $table->unsignedBigInteger('forecast_revenue_cents')->default(0);
                $table->unsignedBigInteger('budget_revenue_cents')->default(0);
                $table->timestamps();
            });
        }

        // 6. Competitor Rates, Rate Parity & STR Market Indices
        if (! Schema::hasTable('rms_competitor_rates')) {
            Schema::create('rms_competitor_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date');
                $table->string('competitor_name', 100);
                $table->string('room_type', 64);
                $table->unsignedBigInteger('our_rate_cents');
                $table->unsignedBigInteger('comp_rate_cents');
                $table->boolean('comp_available')->default(true);
                $table->boolean('parity_violation')->default(false);
                $table->string('ota_source', 48)->default('Booking.com');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rms_market_indices')) {
            Schema::create('rms_market_indices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('period_label', 32); // Today, MTD, YTD
                $table->decimal('mpi', 6, 2)->default(100.00); // Market Penetration Index
                $table->decimal('ari', 6, 2)->default(100.00); // Average Rate Index
                $table->decimal('rgi', 6, 2)->default(100.00); // Revenue Generation Index
                $table->timestamps();
            });
        }

        // 7. Dynamic Pricing Engine (Rules & Recommendations)
        if (! Schema::hasTable('rms_pricing_rules')) {
            Schema::create('rms_pricing_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('condition_summary', 180);
                $table->decimal('adjustment_pct', 5, 2);
                $table->string('mode', 24)->default('approval_required'); // advisory, approval_required, auto_apply
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rms_pricing_recommendations')) {
            Schema::create('rms_pricing_recommendations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('stay_date');
                $table->string('room_type', 64);
                $table->unsignedBigInteger('current_rate_cents');
                $table->unsignedBigInteger('recommended_rate_cents');
                $table->string('rationale', 255);
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->string('status', 20)->default('pending'); // pending, applied, rejected
                $table->string('decided_by_name', 100)->nullable();
                $table->timestamps();
            });
        }

        // 8. Channel Performance, Group Displacement & Promotions
        if (! Schema::hasTable('rms_channel_performance')) {
            Schema::create('rms_channel_performance', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('channel_name', 64);
                $table->string('channel_type', 24); // direct, ota, corporate, agent
                $table->unsignedInteger('room_nights')->default(0);
                $table->unsignedBigInteger('gross_revenue_cents')->default(0);
                $table->unsignedBigInteger('commission_cents')->default(0);
                $table->decimal('cancel_rate_pct', 5, 2)->default(0.00);
                $table->string('sync_status', 20)->default('healthy'); // healthy, warning, failed
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rms_group_requests')) {
            Schema::create('rms_group_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('group_name', 140);
                $table->date('arrival_date');
                $table->unsignedSmallInteger('room_nights');
                $table->unsignedBigInteger('quoted_adr_cents');
                $table->unsignedBigInteger('catering_revenue_cents')->default(0);
                $table->unsignedBigInteger('displaced_transient_cents')->default(0);
                $table->bigInteger('net_displacement_gain_cents')->default(0);
                $table->string('status', 24)->default('evaluating'); // evaluating, accepted, declined
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rms_promotions')) {
            Schema::create('rms_promotions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('title', 120);
                $table->decimal('discount_pct', 5, 2);
                $table->string('channel', 64)->default('Direct Website');
                $table->unsignedInteger('bookings_count')->default(0);
                $table->unsignedBigInteger('revenue_generated_cents')->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rms_audit_logs')) {
            Schema::create('rms_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_name', 100);
                $table->string('action', 64);
                $table->string('entity_ref', 64)->nullable();
                $table->string('summary', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rms_audit_logs');
        Schema::dropIfExists('rms_promotions');
        Schema::dropIfExists('rms_group_requests');
        Schema::dropIfExists('rms_channel_performance');
        Schema::dropIfExists('rms_pricing_recommendations');
        Schema::dropIfExists('rms_pricing_rules');
        Schema::dropIfExists('rms_market_indices');
        Schema::dropIfExists('rms_competitor_rates');
        Schema::dropIfExists('rms_pickup_pace');
        Schema::dropIfExists('rms_restrictions');
        Schema::dropIfExists('rms_rate_changes');
        Schema::dropIfExists('rms_rates');
        Schema::dropIfExists('rms_rate_plans');
    }
};

