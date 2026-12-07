<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Item Categories & Units
        if (! Schema::hasTable('item_categories')) {
            Schema::create('item_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->string('item_type', 32)->default('food'); // food, beverage, alcohol, housekeeping, maintenance, stationery, uniform, ose
                $table->string('gl_expense_code', 24)->default('5010');
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('units')) {
            Schema::create('units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 16); // KG, LTR, PCS, CTN, BTL
                $table->string('name', 48);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 2. Stores & Sub-locations
        if (! Schema::hasTable('stores')) {
            Schema::create('stores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 24);
                $table->string('name', 100);
                $table->string('store_type', 32); // central, fb_kitchen, bar, housekeeping, engineering, spa
                $table->string('keeper_name', 100)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // 3. Item Master (with unit conversion, storage type, par/min/max, batch/expiry flags)
        if (! Schema::hasTable('items')) {
            Schema::create('items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('item_categories')->restrictOnDelete();
                $table->string('sku', 32);
                $table->string('barcode', 48)->nullable();
                $table->string('name', 140);
                $table->string('item_type', 32)->default('food'); // food, beverage, alcohol, housekeeping, maintenance, ose
                $table->string('purchase_unit', 16)->default('CTN');
                $table->string('issue_unit', 16)->default('PCS');
                $table->decimal('conversion_factor', 14, 4)->default(1.0000); // e.g. 1 CTN = 12 BTL
                $table->string('storage_type', 24)->default('dry'); // dry, chilled, frozen, alcohol_controlled
                $table->decimal('min_level', 14, 4)->default(5.0000);
                $table->decimal('par_level', 14, 4)->default(20.0000);
                $table->decimal('max_level', 14, 4)->default(50.0000);
                $table->decimal('reorder_qty', 14, 4)->default(20.0000);
                $table->boolean('track_batch_expiry')->default(true);
                $table->unsignedInteger('shelf_life_days')->nullable();
                $table->foreignId('preferred_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->unsignedBigInteger('last_purchase_price_cents')->default(0);
                $table->unsignedBigInteger('avg_cost_cents')->default(0);
                $table->string('valuation_method', 16)->default('fifo'); // fifo, weighted_avg
                $table->string('abc_class', 1)->default('B'); // A, B, C
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'sku']);
            });
        }

        // 4. Stock Batches (Batch, Expiry & FEFO Tracking)
        if (! Schema::hasTable('stock_batches')) {
            Schema::create('stock_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
                $table->string('batch_no', 48);
                $table->date('expiry_date')->nullable()->index();
                $table->decimal('qty_on_hand', 14, 4)->default(0.0000);
                $table->unsignedBigInteger('unit_cost_cents')->default(0);
                $table->decimal('received_temp_c', 5, 2)->nullable();
                $table->string('status', 20)->default('active'); // active, depleted, expired, recalled
                $table->timestamps();
            });
        }

        // 5. Stock Balances (Cached per Store + Item, always updated via stock_movements)
        if (! Schema::hasTable('stock_balances')) {
            Schema::create('stock_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
                $table->decimal('qty_on_hand', 14, 4)->default(0.0000);
                $table->decimal('qty_reserved', 14, 4)->default(0.0000);
                $table->decimal('qty_in_transit', 14, 4)->default(0.0000);
                $table->unsignedBigInteger('total_value_cents')->default(0);
                $table->timestamps();
                $table->unique(['tenant_id', 'store_id', 'item_id']);
            });
        }

        // 6. Immutable Stock Movements Ledger (Source of truth for all stock changes)
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
                $table->string('movement_type', 24); // grn_in, issue_out, transfer_in, transfer_out, wastage, adjustment, pos_deduction, supplier_return
                $table->string('reference_no', 48);
                $table->decimal('qty_delta', 14, 4); // positive = in, negative = out
                $table->decimal('balance_after', 14, 4);
                $table->unsignedBigInteger('unit_cost_cents')->default(0);
                $table->string('department', 64)->nullable();
                $table->string('reason', 255)->nullable();
                $table->string('actor_name', 100);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 7. Purchase Requisitions
        if (! Schema::hasTable('purchase_requisitions')) {
            Schema::create('purchase_requisitions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('req_no', 32);
                $table->string('department', 64);
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->date('needed_by');
                $table->string('source', 24)->default('manual'); // manual, auto_par, recipe_forecast
                $table->string('reason', 255)->nullable();
                $table->unsignedBigInteger('estimated_total_cents')->default(0);
                $table->unsignedBigInteger('requested_by_id')->nullable();
                $table->string('requested_by_name', 100);
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->string('status', 24)->default('submitted'); // draft, submitted, approved, ordered, received, rejected
                $table->timestamps();
                $table->unique(['tenant_id', 'req_no']);
            });
        }

        if (! Schema::hasTable('requisition_items')) {
            Schema::create('requisition_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('requisition_id')->constrained('purchase_requisitions')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
                $table->decimal('qty_requested', 14, 4);
                $table->unsignedBigInteger('est_unit_price_cents')->default(0);
                $table->timestamps();
            });
        }

        // 8. RFQs & Quotations
        if (! Schema::hasTable('rfqs')) {
            Schema::create('rfqs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('rfq_no', 32);
                $table->string('title', 160);
                $table->foreignId('requisition_id')->nullable()->constrained('purchase_requisitions')->nullOnDelete();
                $table->date('closing_date');
                $table->string('status', 24)->default('open'); // open, evaluated, awarded
                $table->timestamps();
                $table->unique(['tenant_id', 'rfq_no']);
            });
        }

        if (! Schema::hasTable('rfq_quotes')) {
            Schema::create('rfq_quotes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->unsignedBigInteger('quoted_total_cents');
                $table->unsignedSmallInteger('lead_time_days')->default(3);
                $table->string('payment_terms', 64)->default('Net 30');
                $table->boolean('is_selected')->default(false);
                $table->string('selection_reason', 255)->nullable();
                $table->timestamps();
            });
        }

        // 9. Purchase Orders
        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('po_no', 32);
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
                $table->string('spend_type', 16)->default('opex'); // opex, capex
                $table->date('order_date');
                $table->date('expected_delivery_date');
                $table->unsignedBigInteger('subtotal_cents')->default(0);
                $table->unsignedBigInteger('tax_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->string('created_by_name', 100);
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->string('status', 24)->default('pending_approval'); // draft, pending_approval, approved, sent, partial, received, cancelled
                $table->timestamps();
                $table->unique(['tenant_id', 'po_no']);
            });
        }

        if (! Schema::hasTable('po_items')) {
            Schema::create('po_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
                $table->decimal('qty_ordered', 14, 4);
                $table->decimal('qty_received', 14, 4)->default(0.0000);
                $table->unsignedBigInteger('unit_price_cents');
                $table->timestamps();
            });
        }

        // 10. Goods Receipts (GRN)
        if (! Schema::hasTable('goods_receipts')) {
            Schema::create('goods_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('grn_no', 32);
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
                $table->date('received_date');
                $table->boolean('is_emergency_no_po')->default(false);
                $table->string('inspection_status', 24)->default('passed'); // passed, partial_reject, failed
                $table->unsignedBigInteger('total_value_cents')->default(0);
                $table->string('received_by_name', 100);
                $table->timestamps();
                $table->unique(['tenant_id', 'grn_no']);
            });
        }

        if (! Schema::hasTable('grn_items')) {
            Schema::create('grn_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
                $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
                $table->string('batch_no', 48);
                $table->date('expiry_date')->nullable();
                $table->decimal('qty_received', 14, 4);
                $table->decimal('qty_rejected', 14, 4)->default(0.0000);
                $table->unsignedBigInteger('unit_cost_cents');
                $table->decimal('temp_c', 5, 2)->nullable();
                $table->timestamps();
            });
        }

        // 11. Store Issues, Transfers, Stock Counts & Wastage
        if (! Schema::hasTable('store_issues')) {
            Schema::create('store_issues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('issue_no', 32);
                $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
                $table->string('department', 64);
                $table->string('cost_center_code', 24)->default('CC-200');
                $table->date('issue_date');
                $table->unsignedBigInteger('total_cost_cents')->default(0);
                $table->string('issued_by_name', 100);
                $table->string('status', 20)->default('issued');
                $table->timestamps();
                $table->unique(['tenant_id', 'issue_no']);
            });
        }

        if (! Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('transfer_no', 32);
                $table->foreignId('from_store_id')->constrained('stores')->restrictOnDelete();
                $table->foreignId('to_store_id')->constrained('stores')->restrictOnDelete();
                $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
                $table->decimal('qty_sent', 14, 4);
                $table->decimal('qty_received', 14, 4)->default(0.0000);
                $table->string('status', 24)->default('in_transit'); // requested, in_transit, received, discrepancy
                $table->string('requested_by_name', 100);
                $table->timestamps();
                $table->unique(['tenant_id', 'transfer_no']);
            });
        }

        if (! Schema::hasTable('stock_counts')) {
            Schema::create('stock_counts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('count_no', 32);
                $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
                $table->string('count_type', 24)->default('cycle'); // full, cycle, spot
                $table->date('count_date');
                $table->bigInteger('total_variance_cents')->default(0);
                $table->string('status', 24)->default('pending_approval'); // counting, pending_approval, adjusted
                $table->string('counted_by_name', 100);
                $table->timestamps();
                $table->unique(['tenant_id', 'count_no']);
            });
        }

        if (! Schema::hasTable('wastage_records')) {
            Schema::create('wastage_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('wastage_no', 32);
                $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
                $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
                $table->string('reason_category', 32); // expired, spoiled, damaged, breakage, suspected_theft
                $table->decimal('qty', 14, 4);
                $table->unsignedBigInteger('cost_cents');
                $table->string('notes', 255)->nullable();
                $table->string('recorded_by_name', 100);
                $table->string('status', 20)->default('approved'); // pending, approved
                $table->timestamps();
                $table->unique(['tenant_id', 'wastage_no']);
            });
        }

        // 12. Immutable Inventory Audit Log
        if (! Schema::hasTable('inventory_audit_logs')) {
            Schema::create('inventory_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_name', 100);
                $table->string('action', 64);
                $table->string('entity_type', 48);
                $table->string('entity_ref', 64)->nullable();
                $table->string('summary', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_audit_logs');
        Schema::dropIfExists('wastage_records');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('store_issues');
        Schema::dropIfExists('grn_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('po_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('rfq_quotes');
        Schema::dropIfExists('rfqs');
        Schema::dropIfExists('requisition_items');
        Schema::dropIfExists('purchase_requisitions');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('items');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('units');
        Schema::dropIfExists('item_categories');
    }
};

