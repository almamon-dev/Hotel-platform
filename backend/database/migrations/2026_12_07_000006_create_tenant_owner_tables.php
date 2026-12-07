<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('brand_group', 80)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->default('Dhaka');
            $table->unsignedTinyInteger('star_rating')->default(5);
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->string('currency', 3)->default('USD');
            $table->string('language', 10)->default('en');
            $table->string('check_in_time', 10)->default('14:00');
            $table->string('check_out_time', 10)->default('12:00');
            $table->string('cancellation_policy', 120)->default('Free cancellation up to 24h prior');
            $table->string('status', 20)->default('open'); // open, closed (stops new bookings, keeps data)
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('buildings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('wing', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('floors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->unsignedTinyInteger('floor_number');
            $table->string('label', 50);
            $table->timestamps();
        });

        Schema::create('room_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('name', 80); // Standard, Deluxe, Suite, Villa, Penthouse
            $table->unsignedTinyInteger('max_occupancy')->default(2);
            $table->unsignedInteger('base_rate_cents')->default(12000);
            $table->json('amenities')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('name', 80);
            $table->string('cost_center_code', 30)->nullable();
            $table->string('head_name', 100)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('outlets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name', 100);
            $table->string('type', 40); // restaurant, bar, spa, gym, banquet, laundry, retail
            $table->string('revenue_center_code', 30)->nullable();
            $table->string('open_hours', 50)->default('07:00 - 23:00');
            $table->decimal('service_charge_pct', 5, 2)->default(10.00);
            $table->decimal('tax_pct', 5, 2)->default(15.00);
            $table->timestamps();
        });

        Schema::create('user_property_access', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'property_id']);
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('key', 50);
            $table->string('name', 80);
            $table->boolean('is_system')->default(false);
            $table->boolean('mask_sensitive_data')->default(true);
            $table->unsignedTinyInteger('max_discount_pct')->default(10);
            $table->timestamps();
            $table->unique(['tenant_id', 'key']);
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 50);
            $table->string('page', 50);
            $table->string('action', 30); // view, create, edit, delete, approve, export
            $table->string('code', 120)->unique();
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->unique(['role_id', 'permission_id']);
        });

        Schema::create('approval_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('rule_type', 40); // discount, refund, po
            $table->string('condition_label', 120);
            $table->string('approver_role', 50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('language', 10)->default('en');
            $table->string('date_format', 20)->default('Y-m-d');
            $table->boolean('require_2fa_for_admins')->default(true);
            $table->unsignedSmallInteger('session_timeout_minutes')->default(60);
            $table->string('invoice_prefix', 20)->default('INV');
            $table->string('mushak_bin', 50)->nullable();
            $table->json('ip_allowlist')->nullable();
            $table->timestamps();
        });

        Schema::create('branding', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('logo_url')->nullable();
            $table->string('favicon_url')->nullable();
            $table->string('primary_color', 20)->default('#0c2e4b');
            $table->string('accent_color', 20)->default('#006a4e');
            $table->string('font_family', 60)->default('Plus Jakarta Sans');
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 80); // VAT, Service Charge, Tourism Tax
            $table->decimal('rate_pct', 5, 2);
            $table->string('applies_to', 40)->default('all'); // rooms, fb, all
            $table->boolean('exempt_foreign_guests')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('currencies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 3);
            $table->string('symbol', 10);
            $table->boolean('is_base')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('from_currency', 3);
            $table->string('to_currency', 3);
            $table->decimal('rate', 12, 4);
            $table->string('mode', 16)->default('manual'); // auto, manual
            $table->timestamps();
        });

        Schema::create('integrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('category', 30); // ota, payment, messaging, hardware, erp
            $table->string('provider', 60); // Booking.com, bKash, SSLCommerz, Twilio SMS, KeyCard
            $table->string('status', 20)->default('connected'); // connected, disconnected, error
            $table->timestamp('last_synced_at')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('integration_id')->constrained('integrations')->cascadeOnDelete();
            $table->string('event', 80);
            $table->string('status', 20)->default('success');
            $table->text('message')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('api_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('key_prefix', 20);
            $table->string('key_hash', 64)->unique(); // SHA-256 hash; plaintext shown once!
            $table->json('scopes')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('url');
            $table->json('events')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('webhook_id')->constrained('webhooks')->cascadeOnDelete();
            $table->string('event', 80);
            $table->unsignedSmallInteger('http_status')->default(200);
            $table->timestamp('delivered_at')->useCurrent();
        });

        // Immutable tenant-level audit log (Rule 5.7)
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_email')->nullable();
            $table->string('module', 50)->default('owner');
            $table->string('action', 80);
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['tenant_id', 'module']);
        });

        Schema::create('import_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type', 30); // guest, room, rate, inventory
            $table->string('filename');
            $table->unsignedInteger('rows_processed')->default(0);
            $table->unsignedInteger('rows_failed')->default(0);
            $table->string('status', 20)->default('completed');
            $table->timestamps();
        });

        Schema::create('backups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('label', 120);
            $table->unsignedInteger('size_mb')->default(42);
            $table->string('status', 20)->default('completed');
            $table->timestamps();
        });

        Schema::create('onboarding_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedTinyInteger('step_order');
            $table->string('step_key', 50);
            $table->string('title', 120);
            $table->boolean('completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'step_key']);
        });

        Schema::create('custom_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('entity', 40); // guest, booking, room
            $table->string('field_name', 60);
            $table->string('field_type', 20)->default('text');
            $table->boolean('required')->default(false);
            $table->timestamps();
        });

        Schema::create('notification_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('event', 80);
            $table->string('channel', 20)->default('email'); // email, sms, whatsapp, in_app
            $table->string('recipient_role', 40)->default('owner');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('custom_fields');
        Schema::dropIfExists('onboarding_steps');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('integrations');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('currencies');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('branding');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('approval_rules');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('user_property_access');
        Schema::dropIfExists('outlets');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
        Schema::dropIfExists('properties');
    }
};

