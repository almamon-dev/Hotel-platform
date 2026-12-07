<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Account Groups
        if (! Schema::hasTable('account_groups')) {
            Schema::create('account_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->string('category', 24); // asset, liability, equity, revenue, expense
                $table->string('normal_balance', 12); // debit, credit
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 2. Chart of Accounts (Multi-level, USALI-mapped)
        if (! Schema::hasTable('chart_of_accounts')) {
            Schema::create('chart_of_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('group_id')->constrained('account_groups')->cascadeOnDelete();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('code', 24);
                $table->string('name', 140);
                $table->string('account_type', 24); // asset, liability, equity, revenue, expense
                $table->string('normal_balance', 12); // debit, credit
                $table->string('usali_category', 64)->nullable();
                $table->boolean('is_postable')->default(true);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 3. Cost & Revenue Centers
        if (! Schema::hasTable('cost_centers')) {
            Schema::create('cost_centers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->string('department_name', 80);
                $table->string('center_type', 24)->default('cost_center'); // revenue_center, cost_center
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 4. Fiscal Periods & Daily Period Locks
        if (! Schema::hasTable('fiscal_periods')) {
            Schema::create('fiscal_periods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 16); // e.g. 2026-12
                $table->string('name', 64);
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 20)->default('open'); // open, closed, locked
                $table->string('closed_by', 100)->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('period_locks')) {
            Schema::create('period_locks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('business_date');
                $table->boolean('is_locked')->default(true);
                $table->string('locked_by', 100)->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->string('unlocked_by', 100)->nullable();
                $table->string('unlock_reason', 255)->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'business_date']);
            });
        }

        // 5. Double-Entry Journal Entries & Lines (Integer Minor Units / Paisa)
        if (! Schema::hasTable('journal_entries')) {
            Schema::create('journal_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('entry_no', 32);
                $table->date('entry_date');
                $table->date('business_date');
                $table->foreignId('fiscal_period_id')->nullable()->constrained('fiscal_periods')->nullOnDelete();
                $table->string('source_module', 40)->default('manual'); // manual, front_desk, pos, payroll, ap, ar, night_audit, depreciation
                $table->string('source_ref', 64)->nullable();
                $table->string('description', 255);
                $table->string('attachment_url', 255)->nullable();
                $table->string('status', 24)->default('posted'); // draft, pending_approval, posted, reversed
                $table->unsignedBigInteger('reversing_entry_id')->nullable();
                $table->unsignedBigInteger('total_debit_cents')->default(0);
                $table->unsignedBigInteger('total_credit_cents')->default(0);
                $table->string('currency', 3)->default('BDT');
                $table->decimal('exchange_rate', 16, 6)->default(1.000000);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('created_by_name', 100)->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->timestamp('posted_at')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'entry_no']);
            });
        }

        if (! Schema::hasTable('journal_lines')) {
            Schema::create('journal_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
                $table->foreignId('account_id')->constrained('chart_of_accounts')->restrictOnDelete();
                $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
                $table->unsignedBigInteger('debit_cents')->default(0);
                $table->unsignedBigInteger('credit_cents')->default(0);
                $table->unsignedBigInteger('base_debit_cents')->default(0);
                $table->unsignedBigInteger('base_credit_cents')->default(0);
                $table->string('memo', 200)->nullable();
                $table->timestamps();
            });
        }

        // 6. Night Audit Wizard, Steps & Exceptions
        if (! Schema::hasTable('night_audits')) {
            Schema::create('night_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('business_date');
                $table->string('status', 24)->default('pending'); // pending, pre_check_failed, running, completed, rolled_back
                $table->string('started_by', 100)->nullable();
                $table->string('completed_by', 100)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->string('rollback_reason', 255)->nullable();
                $table->unsignedBigInteger('room_revenue_cents')->default(0);
                $table->unsignedBigInteger('fb_revenue_cents')->default(0);
                $table->unsignedBigInteger('other_revenue_cents')->default(0);
                $table->unsignedBigInteger('total_tax_cents')->default(0);
                $table->unsignedBigInteger('total_payments_cents')->default(0);
                $table->bigInteger('variance_cents')->default(0);
                $table->timestamps();
                $table->unique(['tenant_id', 'business_date']);
            });
        }

        if (! Schema::hasTable('night_audit_steps')) {
            Schema::create('night_audit_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('night_audit_id')->constrained('night_audits')->cascadeOnDelete();
                $table->unsignedTinyInteger('step_order');
                $table->string('step_key', 48);
                $table->string('title', 140);
                $table->string('status', 20)->default('pending'); // pending, passed, failed, completed
                $table->string('details', 255)->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('night_audit_exceptions')) {
            Schema::create('night_audit_exceptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('night_audit_id')->constrained('night_audits')->cascadeOnDelete();
                $table->string('module', 40);
                $table->string('severity', 20)->default('warning'); // blocker, warning
                $table->string('title', 180);
                $table->string('reference_code', 48)->nullable();
                $table->bigInteger('amount_cents')->default(0);
                $table->string('status', 20)->default('open'); // open, resolved, ignored
                $table->string('resolved_by', 100)->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        // 7. Daily Revenue Snapshots
        if (! Schema::hasTable('daily_revenue_snapshots')) {
            Schema::create('daily_revenue_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->date('business_date')->index();
                $table->string('department', 48); // Room, F&B, Spa, Event, Other
                $table->string('outlet_name', 100);
                $table->string('rate_type', 48)->default('BAR');
                $table->string('payment_method', 32); // cash, card, mfs, transfer, city_ledger
                $table->unsignedBigInteger('net_amount_cents')->default(0);
                $table->unsignedBigInteger('service_charge_cents')->default(0);
                $table->unsignedBigInteger('vat_cents')->default(0);
                $table->unsignedBigInteger('gross_amount_cents')->default(0);
                $table->timestamps();
            });
        }

        // 8. Accounts Receivable (City Ledger & AR Invoices)
        if (! Schema::hasTable('city_ledger_accounts')) {
            Schema::create('city_ledger_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('account_code', 24);
                $table->string('company_name', 140);
                $table->string('category', 32); // corporate, travel_agent, ota
                $table->unsignedBigInteger('credit_limit_cents')->default(0);
                $table->unsignedBigInteger('current_balance_cents')->default(0);
                $table->unsignedSmallInteger('payment_terms_days')->default(30);
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->unique(['tenant_id', 'account_code']);
            });
        }

        if (! Schema::hasTable('ar_invoices')) {
            Schema::create('ar_invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('invoice_no', 32);
                $table->string('ledger_type', 20)->default('city'); // guest, city
                $table->foreignId('city_ledger_account_id')->nullable()->constrained('city_ledger_accounts')->nullOnDelete();
                $table->string('customer_name', 140);
                $table->string('folio_ref', 48)->nullable();
                $table->date('issue_date');
                $table->date('due_date');
                $table->unsignedBigInteger('subtotal_cents')->default(0);
                $table->unsignedBigInteger('vat_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->unsignedBigInteger('paid_cents')->default(0);
                $table->string('status', 24)->default('open'); // open, partial, paid, overdue, written_off
                $table->timestamps();
                $table->unique(['tenant_id', 'invoice_no']);
            });
        }

        // 9. Accounts Payable (Suppliers & 3-Way Matched AP Bills)
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 140);
                $table->string('bin_no', 32)->nullable();
                $table->string('tin_no', 32)->nullable();
                $table->unsignedSmallInteger('payment_terms_days')->default(30);
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('ap_bills')) {
            Schema::create('ap_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('bill_no', 32);
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->string('po_no', 32)->nullable();
                $table->string('grn_no', 32)->nullable();
                $table->boolean('three_way_matched')->default(false);
                $table->date('bill_date');
                $table->date('due_date');
                $table->unsignedBigInteger('subtotal_cents')->default(0);
                $table->unsignedBigInteger('vat_cents')->default(0);
                $table->unsignedBigInteger('ait_vds_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->unsignedBigInteger('paid_cents')->default(0);
                $table->string('status', 24)->default('pending_approval'); // pending_approval, approved, scheduled, paid, overdue
                $table->timestamps();
                $table->unique(['tenant_id', 'bill_no']);
            });
        }

        // 10. Cash & Bank Accounts + Reconciliation Transactions
        if (! Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('account_name', 120);
                $table->string('bank_name', 100);
                $table->string('account_no', 48);
                $table->string('currency', 3)->default('BDT');
                $table->bigInteger('book_balance_cents')->default(0);
                $table->bigInteger('bank_balance_cents')->default(0);
                $table->unsignedInteger('unreconciled_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bank_transactions')) {
            Schema::create('bank_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
                $table->date('txn_date');
                $table->string('reference', 64);
                $table->string('description', 180);
                $table->string('direction', 12); // credit, debit
                $table->unsignedBigInteger('amount_cents');
                $table->string('channel', 32)->default('bank_transfer'); // bank_transfer, bkash, nagad, card, cheque, cash
                $table->boolean('reconciled')->default(false);
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->timestamps();
            });
        }

        // 11. Bangladesh VAT & Mushak
        if (! Schema::hasTable('tax_codes')) {
            Schema::create('tax_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->unsignedInteger('rate_bps'); // basis points: 1500 = 15.00%
                $table->string('tax_type', 24); // vat, sd, service_charge, vds, tds
                $table->date('effective_from');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('mushak_forms')) {
            Schema::create('mushak_forms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('form_code', 16); // 6.1, 6.2, 6.3, 6.7, 6.8, 9.1
                $table->string('title', 140);
                $table->string('period_code', 16);
                $table->string('reference_no', 48);
                $table->unsignedBigInteger('taxable_amount_cents')->default(0);
                $table->unsignedBigInteger('vat_amount_cents')->default(0);
                $table->string('status', 20)->default('draft'); // draft, filed
                $table->timestamps();
            });
        }

        // 12. Budgets & Fixed Assets
        if (! Schema::hasTable('budgets')) {
            Schema::create('budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('fiscal_year', 10);
                $table->string('department', 64);
                $table->string('account_code', 24);
                $table->string('account_name', 120);
                $table->string('budget_type', 16)->default('opex'); // opex, capex
                $table->unsignedBigInteger('allocated_cents')->default(0);
                $table->unsignedBigInteger('actual_cents')->default(0);
                $table->string('status', 20)->default('approved');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fixed_assets')) {
            Schema::create('fixed_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('asset_code', 32);
                $table->string('name', 140);
                $table->string('department', 64);
                $table->date('acquisition_date');
                $table->unsignedBigInteger('cost_cents');
                $table->unsignedBigInteger('accumulated_dep_cents')->default(0);
                $table->unsignedSmallInteger('useful_life_months')->default(60);
                $table->string('method', 24)->default('straight_line'); // straight_line, reducing_balance
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->unique(['tenant_id', 'asset_code']);
            });
        }

        // 13. Multi-Tier Approvals & Immutable Finance Audit Log
        if (! Schema::hasTable('approval_requests')) {
            Schema::create('approval_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('request_type', 32); // refund, adjustment, ap_bill, journal, write_off, discount
                $table->string('reference_no', 48);
                $table->string('title', 180);
                $table->unsignedBigInteger('amount_cents')->default(0);
                $table->string('tier', 32)->default('manager'); // supervisor, manager, controller, cfo
                $table->unsignedBigInteger('requested_by_id')->nullable();
                $table->string('requested_by_name', 100);
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->string('decision_note', 255)->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_audit_logs')) {
            Schema::create('finance_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_name', 100);
                $table->string('actor_role', 48);
                $table->string('action', 64);
                $table->string('entity_type', 48);
                $table->string('entity_ref', 64)->nullable();
                $table->string('summary', 255);
                $table->string('ip_address', 45)->default('127.0.0.1');
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_audit_logs');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('mushak_forms');
        Schema::dropIfExists('tax_codes');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('ap_bills');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('ar_invoices');
        Schema::dropIfExists('city_ledger_accounts');
        Schema::dropIfExists('daily_revenue_snapshots');
        Schema::dropIfExists('night_audit_exceptions');
        Schema::dropIfExists('night_audit_steps');
        Schema::dropIfExists('night_audits');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('period_locks');
        Schema::dropIfExists('fiscal_periods');
        Schema::dropIfExists('cost_centers');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('account_groups');
    }
};

