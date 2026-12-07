<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. KPI Snapshots (Night-Audit locked daily historical source of truth)
        if (! Schema::hasTable('kpi_snapshots')) {
            Schema::create('kpi_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->date('snapshot_date');
                $table->decimal('occupancy_pct', 5, 2)->default(0);
                $table->unsignedBigInteger('adr_cents')->default(0);
                $table->unsignedBigInteger('revpar_cents')->default(0);
                $table->unsignedBigInteger('goppar_cents')->default(0);
                $table->unsignedBigInteger('trevpar_cents')->default(0);
                $table->unsignedBigInteger('room_revenue_cents')->default(0);
                $table->unsignedBigInteger('fb_revenue_cents')->default(0);
                $table->unsignedBigInteger('spa_revenue_cents')->default(0);
                $table->unsignedBigInteger('event_revenue_cents')->default(0);
                $table->unsignedBigInteger('other_revenue_cents')->default(0);
                $table->unsignedBigInteger('total_revenue_cents')->default(0);
                $table->unsignedBigInteger('total_cost_cents')->default(0);
                $table->unsignedBigInteger('payroll_cents')->default(0);
                $table->unsignedBigInteger('utility_cents')->default(0);
                $table->bigInteger('gop_cents')->default(0);
                $table->unsignedInteger('arrivals')->default(0);
                $table->unsignedInteger('departures')->default(0);
                $table->unsignedInteger('in_house')->default(0);
                $table->unsignedInteger('available_rooms')->default(0);
                $table->unsignedInteger('ooo_rooms')->default(0);
                $table->unsignedInteger('no_shows')->default(0);
                $table->unsignedInteger('cancellations')->default(0);
                $table->decimal('avg_los', 4, 2)->default(2.10);
                $table->decimal('avg_lead_days', 5, 1)->default(14.0);
                $table->decimal('guest_rating', 3, 2)->default(4.60);
                $table->integer('nps_score')->default(62);
                $table->boolean('is_locked')->default(true);
                $table->timestamp('locked_at')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'property_id', 'snapshot_date'], 'kpi_snap_unique');
            });
        }

        // 2. Daily Flash Reports
        if (! Schema::hasTable('daily_flash_reports')) {
            Schema::create('daily_flash_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->date('report_date');
                $table->json('summary_json')->nullable();
                $table->string('generated_by')->default('Night Audit Engine');
                $table->boolean('is_locked')->default(true);
                $table->timestamps();
            });
        }

        // 3. Budgets (Versioned annually/mid-year)
        if (! Schema::hasTable('budgets')) {
            Schema::create('budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->unsignedSmallInteger('fiscal_year');
                $table->string('name');
                $table->unsignedSmallInteger('version')->default(1);
                $table->string('status', 32)->default('active'); // draft, active, superseded
                $table->string('currency', 8)->default('BDT');
                $table->string('approved_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 4. Budget Lines (Monthly department targets + variance commentary)
        if (! Schema::hasTable('budget_lines')) {
            Schema::create('budget_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
                $table->unsignedTinyInteger('month'); // 1..12
                $table->string('department', 64); // Room, F&B, Spa, Banquet, Laundry, Other
                $table->unsignedBigInteger('revenue_target_cents')->default(0);
                $table->unsignedBigInteger('actual_revenue_cents')->default(0);
                $table->unsignedBigInteger('cost_target_cents')->default(0);
                $table->unsignedBigInteger('actual_cost_cents')->default(0);
                $table->decimal('occupancy_target_pct', 5, 2)->default(75.00);
                $table->unsignedBigInteger('adr_target_cents')->default(0);
                $table->string('variance_note')->nullable();
                $table->timestamps();
            });
        }

        // 5. Forecasts (30/90-day OTB + Pickup + AI Scenarios)
        if (! Schema::hasTable('forecasts')) {
            Schema::create('forecasts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->date('forecast_date');
                $table->unsignedSmallInteger('horizon_days')->default(30);
                $table->string('scenario', 24)->default('base'); // base, upside, downside
                $table->unsignedInteger('on_the_books_rooms')->default(0);
                $table->integer('pickup_rooms')->default(0);
                $table->decimal('predicted_occupancy_pct', 5, 2)->default(0);
                $table->unsignedBigInteger('predicted_adr_cents')->default(0);
                $table->unsignedBigInteger('predicted_revenue_cents')->default(0);
                $table->decimal('confidence_pct', 5, 2)->default(90.00);
                $table->string('model_source', 64)->default('Rust RMS AI v2');
                $table->timestamps();
            });
        }

        // 6. Alert Rules (Configurable thresholds)
        if (! Schema::hasTable('alert_rules')) {
            Schema::create('alert_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 64);
                $table->string('name');
                $table->string('category', 48); // overbooking, finance, anomaly, inventory, hr, license, security
                $table->string('metric', 64);
                $table->string('comparison_op', 8)->default('>');
                $table->decimal('threshold_value', 12, 2)->default(0);
                $table->string('severity', 24)->default('high'); // low, medium, high, critical
                $table->boolean('is_active')->default(true);
                $table->json('notify_channels_json')->nullable();
                $table->timestamps();
            });
        }

        // 7. Alerts (Active exceptions & anomalies)
        if (! Schema::hasTable('alerts')) {
            Schema::create('alerts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->unsignedBigInteger('alert_rule_id')->nullable();
                $table->string('category', 48);
                $table->string('severity', 24)->default('high');
                $table->string('title');
                $table->text('details')->nullable();
                $table->string('metric_value', 64)->nullable();
                $table->string('status', 24)->default('open'); // open, acknowledged, resolved
                $table->string('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        // 8. Approval Requests (Discount, Refund, Comp, Rate Override, PO, Leave, Overtime)
        if (! Schema::hasTable('approval_requests')) {
            Schema::create('approval_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->string('request_type', 48); // discount, refund, complimentary, rate_override, po, leave, overtime
                $table->string('reference_code', 48);
                $table->string('title');
                $table->string('department', 64);
                $table->unsignedBigInteger('amount_cents')->default(0);
                $table->string('currency', 8)->default('BDT');
                $table->unsignedBigInteger('requested_by_user_id')->nullable();
                $table->string('requested_by_name');
                $table->text('reason')->nullable();
                $table->string('priority', 24)->default('normal'); // low, normal, high, urgent
                $table->string('status', 24)->default('pending'); // pending, approved, rejected
                $table->json('meta_json')->nullable();
                $table->timestamps();
            });
        }

        // 9. Approval Actions (Immutable approval/rejection history with reason)
        if (! Schema::hasTable('approval_actions')) {
            Schema::create('approval_actions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('approval_request_id')->constrained('approval_requests')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('actor_name');
                $table->string('action', 24); // approved, rejected, escalated
                $table->text('reason');
                $table->timestamp('acted_at');
                $table->timestamps();
            });
        }

        // 10. Approval Delegations (Leave/OOF delegation)
        if (! Schema::hasTable('approval_delegations')) {
            Schema::create('approval_delegations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('delegator_user_id')->nullable();
                $table->string('delegator_name');
                $table->unsignedBigInteger('delegate_user_id')->nullable();
                $table->string('delegate_name');
                $table->date('starts_at');
                $table->date('ends_at');
                $table->json('scopes_json')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }

        // 11. Saved Reports (Daily Flash, Weekly Management, Monthly Board, Custom)
        if (! Schema::hasTable('saved_reports')) {
            Schema::create('saved_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 64);
                $table->string('name');
                $table->string('report_type', 32)->default('custom');
                $table->json('config_json')->nullable();
                $table->json('shared_with_json')->nullable();
                $table->timestamp('last_run_at')->nullable();
                $table->timestamps();
            });
        }

        // 12. Report Schedules (Email / WhatsApp delivery)
        if (! Schema::hasTable('report_schedules')) {
            Schema::create('report_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('saved_report_id')->constrained('saved_reports')->cascadeOnDelete();
                $table->string('channel', 24)->default('email'); // email, whatsapp
                $table->json('recipients_json')->nullable();
                $table->string('frequency', 24)->default('daily'); // daily, weekly, monthly
                $table->string('run_time', 16)->default('07:30');
                $table->string('format', 16)->default('pdf'); // pdf, excel
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamps();
            });
        }

        // 13. Dashboard Layouts (User-customizable executive widget order)
        if (! Schema::hasTable('dashboard_layouts')) {
            Schema::create('dashboard_layouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('role_key', 32)->default('gm');
                $table->json('layout_json')->nullable();
                $table->timestamps();
            });
        }

        // 14. Benchmark Data (STR / Comp Set comparison: MPI, ARI, RGI)
        if (! Schema::hasTable('benchmark_data')) {
            Schema::create('benchmark_data', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->date('snapshot_date');
                $table->string('comp_set_name')->default('Dhaka Luxury 5-Star Comp Set');
                $table->decimal('hotel_occ_pct', 5, 2)->default(0);
                $table->decimal('comp_occ_pct', 5, 2)->default(0);
                $table->unsignedBigInteger('hotel_adr_cents')->default(0);
                $table->unsignedBigInteger('comp_adr_cents')->default(0);
                $table->unsignedBigInteger('hotel_revpar_cents')->default(0);
                $table->unsignedBigInteger('comp_revpar_cents')->default(0);
                $table->decimal('mpi_index', 6, 2)->default(100);
                $table->decimal('ari_index', 6, 2)->default(100);
                $table->decimal('rgi_index', 6, 2)->default(100);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'benchmark_data',
            'dashboard_layouts',
            'report_schedules',
            'saved_reports',
            'approval_delegations',
            'approval_actions',
            'approval_requests',
            'alerts',
            'alert_rules',
            'forecasts',
            'budget_lines',
            'budgets',
            'daily_flash_reports',
            'kpi_snapshots',
        ];
        foreach ($tables as $t) {
            Schema::dropIfExists($t);
        }
    }
};

