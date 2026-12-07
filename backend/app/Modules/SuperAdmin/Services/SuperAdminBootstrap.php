<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SaasPlatform\Models\Tenant;
use Illuminate\Support\Facades\DB;

class SuperAdminBootstrap
{
    /**
     * Idempotently seed core SaaS catalog (Plans, Addons, Admin Roles, Feature Flags,
     * Coupons, Announcements) and backfill subscriptions/invoices/domains for existing tenants.
     */
    public function ensureSeeded(): void
    {
        if (DB::table('plans')->count() === 0) {
            $now = now();
            $plans = [
                [
                    'code' => 'starter',
                    'name' => 'Starter',
                    'pricing_model' => 'fixed',
                    'monthly_price_cents' => 4900,
                    'yearly_price_cents' => 49000,
                    'currency' => 'USD',
                    'max_properties' => 1,
                    'max_rooms' => 40,
                    'max_users' => 10,
                    'max_api_calls' => 50000,
                    'max_storage_gb' => 10,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'professional',
                    'name' => 'Professional',
                    'pricing_model' => 'per_room',
                    'monthly_price_cents' => 14900,
                    'yearly_price_cents' => 149000,
                    'currency' => 'USD',
                    'max_properties' => 3,
                    'max_rooms' => 200,
                    'max_users' => 40,
                    'max_api_calls' => 250000,
                    'max_storage_gb' => 50,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'enterprise',
                    'name' => 'Enterprise',
                    'pricing_model' => 'per_property',
                    'monthly_price_cents' => 49900,
                    'yearly_price_cents' => 499000,
                    'currency' => 'USD',
                    'max_properties' => 25,
                    'max_rooms' => 2000,
                    'max_users' => 300,
                    'max_api_calls' => 2000000,
                    'max_storage_gb' => 500,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'custom',
                    'name' => 'Custom Contract',
                    'pricing_model' => 'usage',
                    'monthly_price_cents' => 99900,
                    'yearly_price_cents' => 999000,
                    'currency' => 'USD',
                    'max_properties' => 100,
                    'max_rooms' => 10000,
                    'max_users' => 1000,
                    'max_api_calls' => 10000000,
                    'max_storage_gb' => 2000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];
            DB::table('plans')->insert($plans);
        }

        if (DB::table('addons')->count() === 0) {
            $now = now();
            DB::table('addons')->insert([
                ['code' => 'ai-suite', 'name' => 'AI Revenue & Voice Concierge', 'category' => 'module', 'price_cents' => 9900, 'currency' => 'USD', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'ota-channel', 'name' => 'OTA & Channel Manager Sync', 'category' => 'module', 'price_cents' => 5900, 'currency' => 'USD', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'bd-payments', 'name' => 'bKash / Nagad / Mushak VAT Pack', 'category' => 'module', 'price_cents' => 2900, 'currency' => 'USD', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'extra-50-rooms', 'name' => '+50 Room Capacity Pack', 'category' => 'room_pack', 'price_cents' => 3500, 'currency' => 'USD', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('admin_roles')->count() === 0) {
            $now = now();
            DB::table('admin_roles')->insert([
                ['key' => 'owner', 'name' => 'Owner', 'permissions_summary' => 'Full platform access (all modules, billing, security, approvals)', 'permissions' => json_encode(['*']), 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'billing', 'name' => 'Billing', 'permissions_summary' => 'Invoices, payments, refunds (with approval), coupons, dunning', 'permissions' => json_encode(['invoices.*', 'payments.*', 'refunds.request', 'coupons.*']), 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'support', 'name' => 'Support', 'permissions_summary' => 'View tenants, manage tickets & SLA, time-limited impersonation', 'permissions' => json_encode(['tenants.view', 'tickets.*', 'impersonate.limited']), 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'sales_success', 'name' => 'Sales / Success', 'permissions_summary' => 'Onboarding checklist, plan advisory, trial extension', 'permissions' => json_encode(['onboarding.*', 'trials.extend', 'plans.view']), 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'devops', 'name' => 'DevOps', 'permissions_summary' => 'System health, backups, feature flags, maintenance mode', 'permissions' => json_encode(['system.*', 'feature_flags.*', 'backups.*']), 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'auditor', 'name' => 'Auditor', 'permissions_summary' => 'Read-only access to platform audit logs and compliance reports', 'permissions' => json_encode(['audit_logs.view', 'reports.view']), 'created_at' => $now, 'updated_at' => $now],
            ]);

            $ownerRoleId = DB::table('admin_roles')->where('key', 'owner')->value('id');
            $billingRoleId = DB::table('admin_roles')->where('key', 'billing')->value('id');
            $devopsRoleId = DB::table('admin_roles')->where('key', 'devops')->value('id');

            DB::table('admin_users')->insert([
                ['admin_role_id' => $ownerRoleId, 'name' => 'Mamon (Platform Owner)', 'email' => 'superadmin@aureliahms.com', 'two_factor_enabled' => true, 'status' => 'active', 'last_login_at' => $now, 'created_at' => $now, 'updated_at' => $now],
                ['admin_role_id' => $billingRoleId, 'name' => 'Sadia Billing Lead', 'email' => 'billing@aureliahms.com', 'two_factor_enabled' => true, 'status' => 'active', 'last_login_at' => $now->copy()->subHours(3), 'created_at' => $now, 'updated_at' => $now],
                ['admin_role_id' => $devopsRoleId, 'name' => 'Tanvir DevOps', 'email' => 'devops@aureliahms.com', 'two_factor_enabled' => true, 'status' => 'active', 'last_login_at' => $now->copy()->subHours(1), 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('feature_flags')->count() === 0) {
            $now = now();
            DB::table('feature_flags')->insert([
                ['key' => 'rust_dynamic_pricing_v2', 'name' => 'Rust Dynamic Pricing v2', 'description' => 'Enable Rust Axum demand-curve pricing engine across tenants', 'enabled' => true, 'rollout_percentage' => 100, 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'bkash_auto_dunning', 'name' => 'bKash / SSLCommerz Auto Dunning', 'description' => 'Automated payment retry & grace-period reminders for BD gateways', 'enabled' => true, 'rollout_percentage' => 100, 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'ai_voice_concierge', 'name' => 'AI Voice Concierge Beta', 'description' => 'Gradual rollout of voice-assisted guest concierge for Enterprise hotels', 'enabled' => false, 'rollout_percentage' => 25, 'created_at' => $now, 'updated_at' => $now],
                ['key' => 'maintenance_mode_global', 'name' => 'Global Maintenance Mode', 'description' => 'Temporarily pause non-admin writes during zero-downtime migration', 'enabled' => false, 'rollout_percentage' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('coupons')->count() === 0) {
            $now = now();
            DB::table('coupons')->insert([
                ['code' => 'LAUNCH25', 'discount_type' => 'percent', 'discount_value' => 25, 'max_redemptions' => 100, 'redeemed_count' => 14, 'expires_at' => $now->copy()->addMonths(3), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'BDHOTEL50', 'discount_type' => 'fixed', 'discount_value' => 5000, 'max_redemptions' => 50, 'redeemed_count' => 6, 'expires_at' => $now->copy()->addMonths(2), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('announcements')->count() === 0) {
            $now = now();
            DB::table('announcements')->insert([
                ['title' => 'Mushak 6.3 VAT Export Live', 'body' => 'All Bangladesh properties can now export NBR-compliant Mushak VAT reports from Finance & Accounting.', 'audience' => 'all_tenants', 'channel' => 'both', 'is_published' => true, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // Backfill domains, subscriptions, invoices, payments, and support tickets for existing tenants
        $starterPlan = DB::table('plans')->where('code', 'starter')->first();
        $proPlan = DB::table('plans')->where('code', 'professional')->first();
        $tenants = Tenant::all();

        foreach ($tenants as $idx => $tenant) {
            if (! DB::table('tenant_domains')->where('tenant_id', $tenant->id)->exists()) {
                DB::table('tenant_domains')->insert([
                    'tenant_id' => $tenant->id,
                    'domain' => "{$tenant->subdomain}.localhost:3010",
                    'type' => 'subdomain',
                    'ssl_status' => $idx === 0 ? 'active' : 'expiring',
                    'ssl_expires_at' => $idx === 0 ? now()->addDays(75) : now()->addDays(11),
                    'verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (! DB::table('subscriptions')->where('tenant_id', $tenant->id)->exists()) {
                $plan = $idx % 2 === 0 ? $proPlan : $starterPlan;
                $subId = DB::table('subscriptions')->insertGetId([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan?->id,
                    'status' => $tenant->status === 'active' ? 'active' : 'trial',
                    'billing_cycle' => 'monthly',
                    'mrr_cents' => $plan?->monthly_price_cents ?? 4900,
                    'auto_renew' => true,
                    'current_period_start' => now()->startOfMonth(),
                    'current_period_end' => now()->endOfMonth(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $subtotal = $plan?->monthly_price_cents ?? 4900;
                $vat = (int) round($subtotal * 0.15);
                $total = $subtotal + $vat;
                $isPastDue = $idx === 1;

                $invId = DB::table('invoices')->insertGetId([
                    'tenant_id' => $tenant->id,
                    'subscription_id' => $subId,
                    'invoice_number' => sprintf('INV-2026-%04d', $tenant->id),
                    'type' => 'standard',
                    'currency' => $tenant->currency ?: 'USD',
                    'subtotal_cents' => $subtotal,
                    'vat_cents' => $vat,
                    'total_cents' => $total,
                    'mushak_number' => sprintf('M6.3-%05d', $tenant->id),
                    'status' => $isPastDue ? 'past_due' : 'paid',
                    'due_date' => $isPastDue ? now()->subDays(9)->toDateString() : now()->addDays(15)->toDateString(),
                    'paid_at' => $isPastDue ? null : now()->subDays(2),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('payments')->insert([
                    'tenant_id' => $tenant->id,
                    'invoice_id' => $invId,
                    'gateway' => $idx % 2 === 0 ? 'sslcommerz' : 'bkash',
                    'transaction_ref' => sprintf('TXN-%06d', $tenant->id * 137),
                    'amount_cents' => $total,
                    'currency' => $tenant->currency ?: 'USD',
                    'status' => $isPastDue ? 'failed' : 'succeeded',
                    'failure_reason' => $isPastDue ? 'Insufficient wallet balance' : null,
                    'paid_at' => $isPastDue ? null : now()->subDays(2),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($idx === 0) {
                    DB::table('support_tickets')->insert([
                        'tenant_id' => $tenant->id,
                        'ticket_number' => sprintf('SUP-%04d', $tenant->id),
                        'subject' => 'Custom domain SSL verification & Mushak VAT setup',
                        'priority' => 'high',
                        'status' => 'open',
                        'assigned_to' => 'Sadia Support',
                        'sla_due_at' => now()->addHours(4),
                        'sla_breached' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}

