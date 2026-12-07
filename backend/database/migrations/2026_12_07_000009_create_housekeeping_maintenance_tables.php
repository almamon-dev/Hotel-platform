<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Task Templates
        if (! Schema::hasTable('task_templates')) {
            Schema::create('task_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('task_type', 32); // departure, stay_over, deep_clean, turndown
                $table->unsignedTinyInteger('credit_points')->default(2);
                $table->unsignedSmallInteger('est_minutes')->default(35);
                $table->timestamps();
            });
        }

        // 2. Housekeeping Tasks
        if (! Schema::hasTable('housekeeping_tasks')) {
            Schema::create('housekeeping_tasks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable()->index();
                $table->string('room_number', 24);
                $table->string('floor_label', 32)->default('Floor 1');
                $table->string('task_type', 32)->default('departure'); // departure, stay_over, deep_clean, turndown
                $table->string('priority', 24)->default('normal'); // vip, early_checkin, high, normal
                $table->unsignedTinyInteger('credit_points')->default(2);
                $table->string('assigned_staff', 120)->nullable();
                $table->string('status', 24)->default('assigned')->index(); // assigned, started, paused, done, inspected
                $table->boolean('green_opt_out')->default(false);
                $table->string('guest_notes')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('duration_minutes')->nullable();
                $table->timestamps();
            });
        }

        // 3. Task Assignments
        if (! Schema::hasTable('task_assignments')) {
            Schema::create('task_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('housekeeping_task_id')->constrained('housekeeping_tasks')->cascadeOnDelete();
                $table->string('staff_name', 120);
                $table->string('assigned_by', 120);
                $table->timestamp('assigned_at');
                $table->timestamps();
            });
        }

        // 4. Attendant Shifts
        if (! Schema::hasTable('attendant_shifts')) {
            Schema::create('attendant_shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('staff_name', 120);
                $table->string('role', 48)->default('Room Attendant'); // Room Attendant, Floor Supervisor, Technician
                $table->string('assigned_floor', 32)->default('Floor 1');
                $table->string('shift_name', 32)->default('Morning (07:00-15:00)');
                $table->unsignedTinyInteger('credit_quota')->default(14);
                $table->unsignedTinyInteger('credits_completed')->default(0);
                $table->string('current_room', 24)->nullable();
                $table->string('status', 24)->default('active'); // active, break, off
                $table->timestamps();
            });
        }

        // 5. Inspection Checklists
        if (! Schema::hasTable('inspection_checklists')) {
            Schema::create('inspection_checklists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('area_type', 32)->default('guest_room'); // guest_room, public_area, boh
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 6. Inspection Items
        if (! Schema::hasTable('inspection_items')) {
            Schema::create('inspection_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('inspection_checklist_id')->constrained('inspection_checklists')->cascadeOnDelete();
                $table->string('section', 48); // Bedroom, Bathroom, Minibar, Safety
                $table->string('item_label', 160);
                $table->unsignedTinyInteger('weight')->default(10);
                $table->timestamps();
            });
        }

        // 7. Inspections
        if (! Schema::hasTable('inspections')) {
            Schema::create('inspections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable()->index();
                $table->string('room_number', 24);
                $table->unsignedBigInteger('housekeeping_task_id')->nullable();
                $table->string('attendant_name', 120)->nullable();
                $table->string('inspector_name', 120)->default('Floor Supervisor');
                $table->unsignedTinyInteger('score_pct')->default(0);
                $table->string('status', 24)->default('pending'); // pending, passed, failed
                $table->text('notes')->nullable();
                $table->timestamp('inspected_at')->nullable();
                $table->timestamps();
            });
        }

        // 8. Inspection Results
        if (! Schema::hasTable('inspection_results')) {
            Schema::create('inspection_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('inspection_id')->constrained('inspections')->cascadeOnDelete();
                $table->string('section', 48);
                $table->string('item_label', 160);
                $table->boolean('passed')->default(true);
                $table->string('comment')->nullable();
                $table->timestamps();
            });
        }

        // 9. Minibar Items
        if (! Schema::hasTable('minibar_items')) {
            Schema::create('minibar_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('sku', 32);
                $table->string('name', 120);
                $table->unsignedBigInteger('price_cents');
                $table->unsignedSmallInteger('par_level_per_room')->default(2);
                $table->unsignedInteger('store_stock')->default(100);
                $table->timestamps();
            });
        }

        // 10. Minibar Postings (Synced directly to Guest Folio)
        if (! Schema::hasTable('minibar_postings')) {
            Schema::create('minibar_postings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('room_number', 24);
                $table->unsignedBigInteger('folio_id')->nullable();
                $table->string('item_name', 120);
                $table->unsignedTinyInteger('quantity')->default(1);
                $table->unsignedBigInteger('total_cents');
                $table->string('posted_by', 120);
                $table->timestamp('posted_at');
                $table->timestamps();
            });
        }

        // 11. Amenity Usage
        if (! Schema::hasTable('amenity_usage')) {
            Schema::create('amenity_usage', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('item_name', 120);
                $table->unsignedInteger('qty_used')->default(0);
                $table->unsignedInteger('stock_remaining')->default(0);
                $table->date('usage_date');
                $table->timestamps();
            });
        }

        // 12. Linen Items
        if (! Schema::hasTable('linen_items')) {
            Schema::create('linen_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 32);
                $table->string('name', 120);
                $table->unsignedInteger('par_level')->default(200);
                $table->unsignedBigInteger('unit_cost_cents')->default(120000);
                $table->timestamps();
            });
        }

        // 13. Linen Stock
        if (! Schema::hasTable('linen_stock')) {
            Schema::create('linen_stock', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('linen_item_id')->constrained('linen_items')->cascadeOnDelete();
                $table->unsignedInteger('clean_in_store')->default(0);
                $table->unsignedInteger('in_rooms')->default(0);
                $table->unsignedInteger('in_laundry')->default(0);
                $table->unsignedInteger('damaged_count')->default(0);
                $table->timestamps();
            });
        }

        // 14. Linen Movements
        if (! Schema::hasTable('linen_movements')) {
            Schema::create('linen_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('linen_item_id');
                $table->string('from_location', 48);
                $table->string('to_location', 48);
                $table->unsignedInteger('quantity');
                $table->string('recorded_by', 120);
                $table->timestamps();
            });
        }

        // 15. Laundry Batches
        if (! Schema::hasTable('laundry_batches')) {
            Schema::create('laundry_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('batch_code', 32);
                $table->unsignedInteger('piece_count')->default(0);
                $table->decimal('weight_kg', 8, 2)->default(0);
                $table->string('status', 24)->default('washing'); // sent, washing, returned
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('returned_at')->nullable();
                $table->timestamps();
            });
        }

        // 16. Damaged Linen (Mandatory reason)
        if (! Schema::hasTable('damaged_linen')) {
            Schema::create('damaged_linen', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('linen_item_id')->nullable();
                $table->string('item_name', 120);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('reason');
                $table->unsignedBigInteger('loss_cents')->default(0);
                $table->string('reported_by', 120);
                $table->timestamps();
            });
        }

        // 17. Lost & Found Claims (Mandatory ID + Signature)
        if (! Schema::hasTable('lost_found_claims')) {
            Schema::create('lost_found_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('lost_found_item_id');
                $table->string('claimant_name', 120);
                $table->string('claimant_id_number', 64);
                $table->string('signature_name', 120);
                $table->string('handed_over_by', 120);
                $table->timestamp('claimed_at');
                $table->timestamps();
            });
        }

        // 18. Cleaning Zones (Public Area & BOH)
        if (! Schema::hasTable('cleaning_zones')) {
            Schema::create('cleaning_zones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('zone_name', 120);
                $table->string('frequency', 32)->default('Every 2 Hours');
                $table->string('assigned_staff', 120);
                $table->string('status', 24)->default('clean'); // clean, due, in_progress
                $table->timestamp('last_cleaned_at')->nullable();
                $table->timestamps();
            });
        }

        // 19. Maintenance Requests
        if (! Schema::hasTable('maintenance_requests')) {
            Schema::create('maintenance_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable()->index();
                $table->string('location_label', 64); // Room 202, Main Lobby, Chiller Plant
                $table->string('category', 32); // electrical, plumbing, hvac, furniture, it, other
                $table->string('priority', 24)->default('normal'); // urgent, high, normal, low
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->string('reported_by', 120);
                $table->string('assigned_technician', 120)->nullable();
                $table->unsignedInteger('sla_minutes')->default(60);
                $table->timestamp('sla_due_at')->nullable();
                $table->boolean('sla_breached')->default(false);
                $table->string('status', 24)->default('open')->index(); // open, assigned, in_progress, done, verified
                $table->timestamps();
            });
        }

        // 20. Work Orders
        if (! Schema::hasTable('work_orders')) {
            Schema::create('work_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('maintenance_request_id')->nullable();
                $table->string('wo_number', 32)->index();
                $table->string('title', 160);
                $table->string('location_label', 64);
                $table->string('technician_name', 120);
                $table->unsignedInteger('labor_minutes')->default(0);
                $table->unsignedBigInteger('parts_cost_cents')->default(0);
                $table->unsignedBigInteger('labor_cost_cents')->default(0);
                $table->boolean('requires_approval')->default(false);
                $table->string('status', 24)->default('open'); // open, in_progress, completed, closed
                $table->text('completion_notes')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        // 21. Work Order Parts
        if (! Schema::hasTable('work_order_parts')) {
            Schema::create('work_order_parts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
                $table->string('part_name', 120);
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedBigInteger('unit_cost_cents')->default(0);
                $table->timestamps();
            });
        }

        // 22. Work Order Labor
        if (! Schema::hasTable('work_order_labor')) {
            Schema::create('work_order_labor', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
                $table->string('technician_name', 120);
                $table->unsignedInteger('minutes_worked')->default(30);
                $table->unsignedBigInteger('cost_cents')->default(0);
                $table->timestamps();
            });
        }

        // 23. Asset Categories
        if (! Schema::hasTable('asset_categories')) {
            Schema::create('asset_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 80);
                $table->timestamps();
            });
        }

        // 24. Assets (Never deleted — only retired/disposed)
        if (! Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('asset_tag', 32)->index();
                $table->string('name', 150);
                $table->string('category', 48); // HVAC, Elevator, Generator, Boiler, Pool, Fire Safety
                $table->string('location', 100);
                $table->string('serial_number', 64)->nullable();
                $table->date('purchase_date')->nullable();
                $table->unsignedBigInteger('purchase_cost_cents')->default(0);
                $table->date('warranty_expiry')->nullable();
                $table->date('amc_expiry')->nullable();
                $table->unsignedInteger('breakdown_count')->default(0);
                $table->string('status', 24)->default('active'); // active, maintenance, retired, disposed
                $table->timestamps();
            });
        }

        // 25. Asset Service History
        if (! Schema::hasTable('asset_service_history')) {
            Schema::create('asset_service_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
                $table->date('service_date');
                $table->string('service_type', 48);
                $table->string('vendor_or_tech', 120);
                $table->unsignedBigInteger('cost_cents')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 26. Preventive Maintenance (PM) Schedules
        if (! Schema::hasTable('pm_schedules')) {
            Schema::create('pm_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('asset_id')->nullable();
                $table->string('title', 160);
                $table->string('frequency', 24); // daily, weekly, monthly, quarterly, annual
                $table->date('next_due_date');
                $table->date('last_completed_date')->nullable();
                $table->string('assigned_to', 120);
                $table->string('status', 24)->default('scheduled'); // scheduled, overdue, completed
                $table->timestamps();
            });
        }

        // 27. PM Tasks
        if (! Schema::hasTable('pm_tasks')) {
            Schema::create('pm_tasks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('pm_schedule_id')->constrained('pm_schedules')->cascadeOnDelete();
                $table->date('due_date');
                $table->string('status', 24)->default('pending');
                $table->string('completed_by', 120)->nullable();
                $table->timestamps();
            });
        }

        // 28. Vendors
        if (! Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('specialty', 64);
                $table->string('phone', 40)->nullable();
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        // 29. AMC Contracts
        if (! Schema::hasTable('contracts_amc')) {
            Schema::create('contracts_amc', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->string('contract_name', 150);
                $table->date('starts_at');
                $table->date('ends_at');
                $table->unsignedBigInteger('annual_value_cents')->default(0);
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        // 30. Meter Readings (Utilities & Energy)
        if (! Schema::hasTable('meter_readings')) {
            Schema::create('meter_readings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('utility_type', 24); // electricity, water, gas, generator_fuel
                $table->string('meter_name', 80);
                $table->decimal('reading_value', 12, 2);
                $table->string('unit', 16)->default('kWh');
                $table->boolean('is_anomaly')->default(false);
                $table->string('recorded_by', 120);
                $table->timestamp('recorded_at');
                $table->timestamps();
            });
        }

        // 31. Spare Parts
        if (! Schema::hasTable('spare_parts')) {
            Schema::create('spare_parts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('sku', 32);
                $table->string('name', 120);
                $table->string('category', 48);
                $table->unsignedInteger('stock_qty')->default(0);
                $table->unsignedInteger('reorder_level')->default(10);
                $table->unsignedBigInteger('unit_cost_cents')->default(0);
                $table->timestamps();
            });
        }

        // 32. Out of Order Records (Mandatory reason + expected return date)
        if (! Schema::hasTable('out_of_order_records')) {
            Schema::create('out_of_order_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->index();
                $table->string('room_number', 24);
                $table->string('reason');
                $table->date('expected_return_date');
                $table->string('placed_by', 120);
                $table->string('status', 24)->default('active'); // active, resolved
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        // 33. Do Not Disturb Logs
        if (! Schema::hasTable('do_not_disturb_logs')) {
            Schema::create('do_not_disturb_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('room_number', 24);
                $table->timestamp('dnd_started_at');
                $table->timestamp('dnd_cleared_at')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'do_not_disturb_logs', 'out_of_order_records', 'spare_parts', 'meter_readings',
            'contracts_amc', 'vendors', 'pm_tasks', 'pm_schedules', 'asset_service_history',
            'assets', 'asset_categories', 'work_order_labor', 'work_order_parts', 'work_orders',
            'maintenance_requests', 'cleaning_zones', 'lost_found_claims', 'damaged_linen',
            'laundry_batches', 'linen_movements', 'linen_stock', 'linen_items', 'amenity_usage',
            'minibar_postings', 'minibar_items', 'inspection_results', 'inspections',
            'inspection_items', 'inspection_checklists', 'attendant_shifts', 'task_assignments',
            'housekeeping_tasks', 'task_templates',
        ];
        foreach ($tables as $t) {
            Schema::dropIfExists($t);
        }
    }
};

