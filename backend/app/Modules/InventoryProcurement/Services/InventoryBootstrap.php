<?php

namespace App\Modules\InventoryProcurement\Services;

use Illuminate\Support\Facades\DB;

class InventoryBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('stores')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        DB::transaction(function () use ($tenantId): void {
            $now = now();
            $today = date('Y-m-d');

            // Ensure at least 1 supplier exists (shared with Finance AP)
            $supplierId = DB::table('suppliers')->where('tenant_id', $tenantId)->value('id');
            if (! $supplierId) {
                $supplierId = DB::table('suppliers')->insertGetId([
                    'tenant_id' => $tenantId,
                    'code' => 'SUP-01',
                    'name' => 'Bengal Fresh Foods Ltd',
                    'bin_no' => '001248591-0101',
                    'tin_no' => '481920381294',
                    'payment_terms_days' => 15,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 1. Units & Categories
            DB::table('units')->insert([
                ['tenant_id' => $tenantId, 'code' => 'KG', 'name' => 'Kilogram', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'LTR', 'name' => 'Liter', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'PCS', 'name' => 'Pieces', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'CTN', 'name' => 'Carton', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'BTL', 'name' => 'Bottle', 'created_at' => $now, 'updated_at' => $now],
            ]);

            $catFood = DB::table('item_categories')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CAT-FOOD', 'name' => 'F&B Perishables & Meat', 'item_type' => 'food', 'gl_expense_code' => '5010', 'created_at' => $now, 'updated_at' => $now]);
            $catBev = DB::table('item_categories')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CAT-BEV', 'name' => 'Beverages & Controlled Spirits', 'item_type' => 'alcohol', 'gl_expense_code' => '5010', 'created_at' => $now, 'updated_at' => $now]);
            $catHk = DB::table('item_categories')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CAT-HK', 'name' => 'Housekeeping Guest Amenities', 'item_type' => 'housekeeping', 'gl_expense_code' => '5020', 'created_at' => $now, 'updated_at' => $now]);
            $catEng = DB::table('item_categories')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CAT-ENG', 'name' => 'Engineering & Maintenance Spares', 'item_type' => 'maintenance', 'gl_expense_code' => '5030', 'created_at' => $now, 'updated_at' => $now]);

            // 2. Stores
            $storeCentral = DB::table('stores')->insertGetId(['tenant_id' => $tenantId, 'code' => 'STR-CEN', 'name' => 'Central Dry & Cold Warehouse', 'store_type' => 'central', 'keeper_name' => 'Kamrul Hasan', 'created_at' => $now, 'updated_at' => $now]);
            $storeKitchen = DB::table('stores')->insertGetId(['tenant_id' => $tenantId, 'code' => 'STR-FNB', 'name' => 'Main Kitchen & Cold Room', 'store_type' => 'fb_kitchen', 'keeper_name' => 'Chef Tariq', 'created_at' => $now, 'updated_at' => $now]);
            $storeHk = DB::table('stores')->insertGetId(['tenant_id' => $tenantId, 'code' => 'STR-HK', 'name' => 'Housekeeping Linen & Amenity Store', 'store_type' => 'housekeeping', 'keeper_name' => 'Nadia Sultana', 'created_at' => $now, 'updated_at' => $now]);

            // 3. Item Master
            $items = [
                'beef' => DB::table('items')->insertGetId([
                    'tenant_id' => $tenantId, 'category_id' => $catFood, 'sku' => 'FB-1001', 'barcode' => '8901001001', 'name' => 'Australian Ribeye Beef (Chilled)', 'item_type' => 'food',
                    'purchase_unit' => 'KG', 'issue_unit' => 'KG', 'conversion_factor' => 1, 'storage_type' => 'chilled',
                    'min_level' => 10, 'par_level' => 30, 'max_level' => 60, 'reorder_qty' => 25,
                    'track_batch_expiry' => true, 'shelf_life_days' => 14, 'preferred_supplier_id' => $supplierId,
                    'last_purchase_price_cents' => 320000, 'avg_cost_cents' => 320000, 'valuation_method' => 'fifo', 'abc_class' => 'A',
                    'created_at' => $now, 'updated_at' => $now,
                ]),
                'salmon' => DB::table('items')->insertGetId([
                    'tenant_id' => $tenantId, 'category_id' => $catFood, 'sku' => 'FB-1002', 'barcode' => '8901001002', 'name' => 'Norwegian Atlantic Salmon Fillet', 'item_type' => 'food',
                    'purchase_unit' => 'KG', 'issue_unit' => 'KG', 'conversion_factor' => 1, 'storage_type' => 'frozen',
                    'min_level' => 8, 'par_level' => 25, 'max_level' => 50, 'reorder_qty' => 20,
                    'track_batch_expiry' => true, 'shelf_life_days' => 21, 'preferred_supplier_id' => $supplierId,
                    'last_purchase_price_cents' => 285000, 'avg_cost_cents' => 285000, 'valuation_method' => 'fifo', 'abc_class' => 'A',
                    'created_at' => $now, 'updated_at' => $now,
                ]),
                'spirits' => DB::table('items')->insertGetId([
                    'tenant_id' => $tenantId, 'category_id' => $catBev, 'sku' => 'BAR-2001', 'barcode' => '8902001001', 'name' => 'Single Malt Reserve 750ml (Controlled)', 'item_type' => 'alcohol',
                    'purchase_unit' => 'CTN', 'issue_unit' => 'BTL', 'conversion_factor' => 12, 'storage_type' => 'alcohol_controlled',
                    'min_level' => 6, 'par_level' => 24, 'max_level' => 48, 'reorder_qty' => 24,
                    'track_batch_expiry' => true, 'shelf_life_days' => 730, 'preferred_supplier_id' => $supplierId,
                    'last_purchase_price_cents' => 850000, 'avg_cost_cents' => 850000, 'valuation_method' => 'fifo', 'abc_class' => 'A',
                    'created_at' => $now, 'updated_at' => $now,
                ]),
                'amenity' => DB::table('items')->insertGetId([
                    'tenant_id' => $tenantId, 'category_id' => $catHk, 'sku' => 'HK-3001', 'barcode' => '8903001001', 'name' => 'Luxury Herbal Bath Amenity Kit', 'item_type' => 'housekeeping',
                    'purchase_unit' => 'CTN', 'issue_unit' => 'PCS', 'conversion_factor' => 50, 'storage_type' => 'dry',
                    'min_level' => 100, 'par_level' => 300, 'max_level' => 600, 'reorder_qty' => 250,
                    'track_batch_expiry' => true, 'shelf_life_days' => 365, 'preferred_supplier_id' => $supplierId,
                    'last_purchase_price_cents' => 18000, 'avg_cost_cents' => 18000, 'valuation_method' => 'weighted_avg', 'abc_class' => 'B',
                    'created_at' => $now, 'updated_at' => $now,
                ]),
                'filter' => DB::table('items')->insertGetId([
                    'tenant_id' => $tenantId, 'category_id' => $catEng, 'sku' => 'ENG-4001', 'barcode' => '8904001001', 'name' => 'HVAC HEPA Air Filter Cartridge', 'item_type' => 'maintenance',
                    'purchase_unit' => 'PCS', 'issue_unit' => 'PCS', 'conversion_factor' => 1, 'storage_type' => 'dry',
                    'min_level' => 4, 'par_level' => 12, 'max_level' => 24, 'reorder_qty' => 10,
                    'track_batch_expiry' => false, 'shelf_life_days' => null, 'preferred_supplier_id' => $supplierId,
                    'last_purchase_price_cents' => 450000, 'avg_cost_cents' => 450000, 'valuation_method' => 'weighted_avg', 'abc_class' => 'C',
                    'created_at' => $now, 'updated_at' => $now,
                ]),
            ];

            // 4. Initial Stock via Engine (Batches + Movements + Balances)
            $engine = new InventoryEngine;
            $engine->receiveStock($tenantId, $storeKitchen, $items['beef'], 22.0, 320000, 'B-BEEF-01', date('Y-m-d', strtotime('+5 days')), 2.4, 'GRN-2026-001', 'Store Keeper');
            $engine->receiveStock($tenantId, $storeKitchen, $items['salmon'], 6.0, 285000, 'B-SALM-01', date('Y-m-d', strtotime('+12 days')), -18.0, 'GRN-2026-002', 'Store Keeper');
            $engine->receiveStock($tenantId, $storeCentral, $items['spirits'], 18.0, 850000, 'B-BAR-09', date('Y-m-d', strtotime('+365 days')), null, 'GRN-2026-003', 'Store Keeper');
            $engine->receiveStock($tenantId, $storeHk, $items['amenity'], 240.0, 18000, 'B-HK-11', date('Y-m-d', strtotime('+25 days')), null, 'GRN-2026-004', 'Store Keeper');
            $engine->receiveStock($tenantId, $storeCentral, $items['filter'], 3.0, 450000, 'B-ENG-02', null, null, 'GRN-2026-005', 'Store Keeper');

            // Record one FEFO issue for Food & Beverage
            $engine->issueStockFefo($tenantId, $storeKitchen, $items['beef'], 4.0, 'issue_out', 'ISS-2026-001', 'F&B Kitchen', 'Dinner buffet prep', 'Chef Tariq');

            // 5. Requisitions, RFQs, Purchase Orders, GRN, Transfers, Counts, Wastage
            $reqId = DB::table('purchase_requisitions')->insertGetId([
                'tenant_id' => $tenantId, 'req_no' => 'REQ-2026-014', 'department' => 'Food & Beverage', 'store_id' => $storeKitchen,
                'needed_by' => date('Y-m-d', strtotime('+2 days')), 'source' => 'auto_par', 'reason' => 'Salmon below min level (6 < 8 KG)',
                'estimated_total_cents' => 5700000, 'requested_by_id' => 99901, 'requested_by_name' => 'Chef Tariq', 'status' => 'submitted',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('requisition_items')->insert([
                'tenant_id' => $tenantId, 'requisition_id' => $reqId, 'item_id' => $items['salmon'], 'qty_requested' => 20.0, 'est_unit_price_cents' => 285000, 'created_at' => $now, 'updated_at' => $now,
            ]);

            $rfqId = DB::table('rfqs')->insertGetId([
                'tenant_id' => $tenantId, 'rfq_no' => 'RFQ-2026-008', 'title' => 'Monthly Chilled Beef & Salmon Supply Contract',
                'requisition_id' => $reqId, 'closing_date' => date('Y-m-d', strtotime('+3 days')), 'status' => 'evaluated',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('rfq_quotes')->insert([
                'tenant_id' => $tenantId, 'rfq_id' => $rfqId, 'supplier_id' => $supplierId, 'quoted_total_cents' => 5650000, 'lead_time_days' => 2, 'payment_terms' => 'Net 15', 'is_selected' => true, 'selection_reason' => 'Best price + cold-chain compliance', 'created_at' => $now, 'updated_at' => $now,
            ]);

            $poId = DB::table('purchase_orders')->insertGetId([
                'tenant_id' => $tenantId, 'po_no' => 'PO-4018', 'supplier_id' => $supplierId, 'store_id' => $storeKitchen,
                'spend_type' => 'opex', 'order_date' => $today, 'expected_delivery_date' => date('Y-m-d', strtotime('+2 days')),
                'subtotal_cents' => 5650000, 'tax_cents' => 847500, 'total_cents' => 6497500,
                'created_by_id' => 99902, 'created_by_name' => 'Purchase Officer', 'status' => 'pending_approval',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('po_items')->insert([
                'tenant_id' => $tenantId, 'purchase_order_id' => $poId, 'item_id' => $items['salmon'], 'qty_ordered' => 20.0, 'qty_received' => 0, 'unit_price_cents' => 282500, 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('goods_receipts')->insert([
                'tenant_id' => $tenantId, 'grn_no' => 'GRN-3089', 'purchase_order_id' => null, 'supplier_id' => $supplierId, 'store_id' => $storeKitchen,
                'received_date' => $today, 'is_emergency_no_po' => false, 'inspection_status' => 'passed', 'total_value_cents' => 7040000, 'received_by_name' => 'Kamrul Hasan', 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('stock_transfers')->insert([
                'tenant_id' => $tenantId, 'transfer_no' => 'TRF-2026-004', 'from_store_id' => $storeCentral, 'to_store_id' => $storeHk, 'item_id' => $items['amenity'],
                'qty_sent' => 50.0, 'qty_received' => 0.0, 'status' => 'in_transit', 'requested_by_name' => 'Nadia Sultana', 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('stock_counts')->insert([
                'tenant_id' => $tenantId, 'count_no' => 'CNT-2026-011', 'store_id' => $storeKitchen, 'count_type' => 'cycle',
                'count_date' => $today, 'total_variance_cents' => -640000, 'status' => 'pending_approval', 'counted_by_name' => 'Cost Controller', 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('wastage_records')->insert([
                'tenant_id' => $tenantId, 'wastage_no' => 'WST-2026-006', 'store_id' => $storeKitchen, 'item_id' => $items['beef'],
                'reason_category' => 'spoiled', 'qty' => 1.5, 'cost_cents' => 480000, 'notes' => 'Chiller door seal fluctuation', 'recorded_by_name' => 'Chef Tariq', 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now,
            ]);

            $engine->logAudit($tenantId, null, 'Inventory Engine', 'bootstrap.seeded', 'inventory', 'INIT', 'Initialized Inventory & Procurement master, FEFO batches, and PO/GRN workflow.');
        });
    }
}

