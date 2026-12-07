<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extend tenants with enterprise SaaS fields + soft deletes (Rule 5.1)
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('bin_tin', 64)->nullable()->after('country');
            $table->string('region', 32)->default('ap-south-1')->after('plan');
            $table->string('isolation_mode', 32)->default('shared_schema')->after('region');
            $table->unsignedTinyInteger('health_score')->default(92)->after('status');
            $table->timestamp('trial_ends_at')->nullable()->after('health_score');
            $table->timestamp('suspended_at')->nullable()->after('trial_ends_at');
            $table->text('notes')->nullable()->after('suspended_at');
            $table->softDeletes();
        });

        Schema::create('tenant_domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->string('type', 20)->default('subdomain'); // subdomain, custom
            $table->string('ssl_status', 20)->default('active'); // active, expiring, pending, failed
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('pricing_model', 30)->default('fixed'); // fixed, per_room, per_property, usage
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->unsignedInteger('yearly_price_cents')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('max_properties')->default(1);
            $table->unsignedInteger('max_rooms')->default(50);
            $table->unsignedInteger('max_users')->default(10);
            $table->unsignedInteger('max_api_calls')->default(50000);
            $table->unsignedInteger('max_storage_gb')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->unsignedInteger('yearly_price_cents')->default(0);
            $table->json('limits')->nullable();
            $table->timestamp('effective_from')->nullable();
            $table->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('module_key', 64);
            $table->boolean('included')->default(true);
            $table->timestamps();
            $table->unique(['plan_id', 'module_key']);
        });

        Schema::create('addons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('category', 40)->default('module'); // module, room_pack, user_pack, sms
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('plan_version_id')->nullable()->constrained('plan_versions')->nullOnDelete();
            $table->string('status', 24)->default('active'); // trial, active, past_due, suspended, cancelled
            $table->string('billing_cycle', 16)->default('monthly'); // monthly, yearly
            $table->unsignedInteger('mrr_cents')->default(0);
            $table->boolean('auto_renew')->default(true);
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('subscription_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('addon_id')->nullable()->constrained('addons')->nullOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->string('type', 20)->default('standard'); // standard, manual, proforma
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('vat_cents')->default(0);
            $table->unsignedInteger('total_cents')->default(0);
            $table->string('mushak_number', 40)->nullable();
            $table->string('status', 20)->default('paid'); // draft, open, paid, past_due, void
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('invoice_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('description');
            $table->boolean('is_proration')->default(false);
            $table->unsignedInteger('quantity')->default(1);
            $table->integer('unit_price_cents')->default(0);
            $table->integer('amount_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('gateway', 30)->default('sslcommerz'); // bkash, nagad, rocket, sslcommerz, aamarpay, card, bank_transfer
            $table->string('transaction_ref', 80)->nullable();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('status', 20)->default('succeeded'); // pending, succeeded, failed, refunded
            $table->string('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('reason');
            $table->string('status', 20)->default('pending_approval'); // pending_approval, approved, processed, rejected
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('credit_number', 40)->unique();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('reason');
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('discount_type', 20)->default('percent'); // percent, fixed
            $table->unsignedInteger('discount_value')->default(10);
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('redeemed_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('usage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('metric', 40); // rooms, users, api_calls, storage_gb, sms
            $table->unsignedBigInteger('quantity')->default(0);
            $table->unsignedBigInteger('limit_value')->default(0);
            $table->date('recorded_date');
            $table->timestamps();
            $table->index(['tenant_id', 'metric', 'recorded_date']);
        });

        Schema::create('dunning_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->unsignedTinyInteger('step')->default(1);
            $table->string('action', 40); // reminder_email, grace_warning, auto_suspend, auto_reactivate
            $table->string('status', 20)->default('sent');
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('ticket_number', 30)->unique();
            $table->string('subject');
            $table->string('priority', 20)->default('medium'); // low, medium, high, urgent
            $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
            $table->string('assigned_to', 80)->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->boolean('sla_breached')->default(false);
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->string('audience', 30)->default('all_tenants'); // all_tenants, enterprise_only, selected
            $table->string('channel', 20)->default('in_app'); // in_app, email, both
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('feature_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->boolean('enabled')->default(false);
            $table->unsignedTinyInteger('rollout_percentage')->default(100);
            $table->timestamps();
        });

        Schema::create('impersonation_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('admin_user_id');
            $table->string('admin_email');
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('reason');
            $table->boolean('tenant_notified')->default(true);
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        // Immutable append-only global audit log (Rule 5.4)
        Schema::create('platform_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_email')->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 60)->nullable();
            $table->string('entity_id', 60)->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['tenant_id', 'action']);
        });

        Schema::create('admin_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 80);
            $table->string('permissions_summary');
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_role_id')->constrained('admin_roles')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 150)->unique();
            $table->boolean('two_factor_enabled')->default(true);
            $table->string('status', 20)->default('active');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_users');
        Schema::dropIfExists('admin_roles');
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('impersonation_logs');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('dunning_events');
        Schema::dropIfExists('usage_records');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('tenant_domains');

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'bin_tin', 'region', 'isolation_mode', 'health_score',
                'trial_ends_at', 'suspended_at', 'notes',
            ]);
        });
    }
};

