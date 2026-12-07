<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('be_settings')) {
            Schema::create('be_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->unique();
                $table->string('hotel_name')->default('Grand Horizon Hotel & Resort');
                $table->string('tagline')->default('Best Price Guaranteed · Direct Booking Perks');
                $table->string('primary_color')->default('#0f172a');
                $table->string('custom_domain')->default('book.grandhorizon.com');
                $table->string('currency', 8)->default('BDT');
                $table->decimal('tax_pct', 5, 2)->default(15.00);
                $table->decimal('service_charge_pct', 5, 2)->default(10.00);
                $table->string('same_day_cutoff_utc', 10)->default('16:00');
                $table->integer('hold_minutes')->default(10);
                $table->decimal('ota_commission_pct', 5, 2)->default(18.00);
                $table->jsonb('direct_perks_json')->nullable();
                $table->boolean('is_maintenance_mode')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('be_addons')) {
            Schema::create('be_addons', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('code');
                $table->string('name');
                $table->string('category')->default('transfer'); // transfer, spa, dining, upgrade, checkin
                $table->bigInteger('price_cents')->default(0);
                $table->string('per_unit')->default('stay'); // stay, night, person
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promo_codes')) {
            Schema::create('promo_codes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('code')->index();
                $table->string('discount_type')->default('percent'); // percent, fixed_cents, free_night
                $table->bigInteger('discount_value')->default(10);
                $table->integer('min_nights')->default(1);
                $table->integer('max_uses')->default(100);
                $table->integer('used_count')->default(0);
                $table->date('valid_from')->nullable();
                $table->date('valid_until')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('room_holds')) {
            Schema::create('room_holds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('hold_token')->unique();
                $table->string('room_type');
                $table->string('rate_plan_code')->default('BAR');
                $table->date('check_in_date');
                $table->date('check_out_date');
                $table->integer('rooms_count')->default(1);
                $table->timestampTz('expires_utc');
                $table->string('status')->default('active'); // active, converted, released, expired
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('be_bookings')) {
            Schema::create('be_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('reservation_id')->nullable()->index();
                $table->string('confirmation_no')->unique();
                $table->string('guest_name');
                $table->string('guest_email');
                $table->string('guest_phone');
                $table->string('room_type');
                $table->string('rate_plan_code')->default('BAR');
                $table->date('check_in_date');
                $table->date('check_out_date');
                $table->integer('nights')->default(1);
                $table->integer('rooms_count')->default(1);
                $table->integer('adults')->default(2);
                $table->integer('children')->default(0);
                $table->bigInteger('subtotal_cents')->default(0);
                $table->bigInteger('discount_cents')->default(0);
                $table->bigInteger('addons_cents')->default(0);
                $table->bigInteger('tax_cents')->default(0);
                $table->bigInteger('service_charge_cents')->default(0);
                $table->bigInteger('total_cents')->default(0);
                $table->string('currency', 8)->default('BDT');
                $table->string('promo_code')->nullable();
                $table->string('payment_mode')->default('full'); // full, deposit, pay_at_hotel
                $table->string('payment_status')->default('pending'); // pending, paid, failed, refunded
                $table->jsonb('policy_snapshot_json')->nullable();
                $table->jsonb('addons_json')->nullable();
                $table->string('status')->default('pending_payment'); // pending_payment, confirmed, cancelled
                $table->bigInteger('cancellation_refund_cents')->default(0);
                $table->text('special_requests')->nullable();
                $table->string('utm_source')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('be_payments')) {
            Schema::create('be_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('be_booking_id')->index();
                $table->string('idempotency_key')->unique();
                $table->string('gateway')->default('sslcommerz'); // sslcommerz, bkash, nagad, visa_mc, pay_at_hotel
                $table->string('gateway_token')->nullable(); // tokenized reference only (PCI-DSS)
                $table->bigInteger('amount_cents')->default(0);
                $table->string('currency', 8)->default('BDT');
                $table->string('status')->default('initiated'); // initiated, succeeded, failed, refunded
                $table->jsonb('webhook_payload')->nullable();
                $table->timestampTz('processed_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('be_analytics_events')) {
            Schema::create('be_analytics_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('session_id')->nullable();
                $table->string('event_type'); // page_view, search, select_room, add_to_cart, checkout_start, booking_confirmed, abandoned_cart
                $table->string('device_type')->default('desktop');
                $table->jsonb('metadata_json')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('be_audit_logs')) {
            Schema::create('be_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('actor');
                $table->string('role')->nullable();
                $table->string('action');
                $table->string('target_type');
                $table->string('target_id')->nullable();
                $table->text('details')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('be_audit_logs');
        Schema::dropIfExists('be_analytics_events');
        Schema::dropIfExists('be_payments');
        Schema::dropIfExists('be_bookings');
        Schema::dropIfExists('room_holds');
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('be_addons');
        Schema::dropIfExists('be_settings');
    }
};

