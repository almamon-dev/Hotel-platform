<?php

namespace App\Modules\InventoryProcurement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InventoryProcurement\Services\InventoryBootstrap;
use App\Modules\InventoryProcurement\Services\InventoryEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryEngine $engine,
    ) {}

    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        InventoryBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    /**
     * GET /api/v1/inventory/overview — All 10 Inventory & Procurement Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');

        $balances = DB::table('stock_balances as sb')
            ->join('items as i', 'i.id', '=', 'sb.item_id')
            ->join('stores as s', 's.id', '=', 'sb.store_id')
            ->where('sb.tenant_id', $tenantId)
            ->select('sb.*', 'i.sku', 'i.name as item_name', 'i.min_level', 'i.par_level', 'i.issue_unit', 's.name as store_name')
            ->get();

        $totalStockValue = (int) $balances->sum('total_value_cents');
        $lowStockItems = $balances->filter(fn ($b) => (float) $b->qty_on_hand <= (float) $b->par_level)->values();
        $outOfStockCount = $balances->filter(fn ($b) => (float) $b->qty_on_hand <= 0)->count();

        // Expiry alerts: 7d, 15d, 30d & expired
        $batches = DB::table('stock_batches as b')
            ->join('items as i', 'i.id', '=', 'b.item_id')
            ->where('b.tenant_id', $tenantId)
            ->where('b.qty_on_hand', '>', 0)
            ->whereNotNull('b.expiry_date')
            ->select('b.*', 'i.name as item_name', 'i.sku')
            ->orderBy('b.expiry_date')
            ->get();

        $expiry = ['expired' => 0, 'within_7d' => 0, 'within_15d' => 0, 'within_30d' => 0, 'items' => []];
        foreach ($batches as $batch) {
            $days = (int) floor((strtotime($batch->expiry_date) - strtotime($today)) / 86400);
            if ($days < 0) {
                $expiry['expired']++;
            } elseif ($days <= 7) {
                $expiry['within_7d']++;
            } elseif ($days <= 15) {
                $expiry['within_15d']++;
            } elseif ($days <= 30) {
                $expiry['within_30d']++;
            }
            if ($days <= 30) {
                $expiry['items'][] = $batch;
            }
        }

        $pendingReqs = DB::table('purchase_requisitions')->where('tenant_id', $tenantId)->whereIn('status', ['submitted', 'approved'])->count();
        $activePos = DB::table('purchase_orders')->where('tenant_id', $tenantId)->whereIn('status', ['pending_approval', 'approved', 'sent', 'partial'])->get();
        $delayedPos = $activePos->filter(fn ($p) => $p->expected_delivery_date < $today)->count();
        $todayGrns = DB::table('goods_receipts')->where('tenant_id', $tenantId)->where('received_date', $today)->get();
        $monthWastage = (int) DB::table('wastage_records')->where('tenant_id', $tenantId)->sum('cost_cents');
        $pendingVariance = (int) DB::table('stock_counts')->where('tenant_id', $tenantId)->where('status', 'pending_approval')->sum('total_variance_cents');

        $topConsumption = DB::table('stock_movements as m')
            ->join('items as i', 'i.id', '=', 'm.item_id')
            ->where('m.tenant_id', $tenantId)
            ->where('m.qty_delta', '<', 0)
            ->select('i.name', 'm.department', DB::raw('SUM(ABS(m.qty_delta)) as qty_used'))
            ->groupBy('i.name', 'm.department')
            ->orderByDesc('qty_used')
            ->limit(5)
            ->get();

        return response()->json([
            'stock_value_cents' => $totalStockValue,
            'low_stock' => ['below_par_count' => $lowStockItems->count(), 'out_of_stock_count' => $outOfStockCount, 'items' => $lowStockItems],
            'expiry_alerts' => $expiry,
            'pending_requisitions_count' => $pendingReqs,
            'purchase_orders' => ['active_count' => $activePos->count(), 'delayed_count' => $delayedPos],
            'today_receiving' => ['count' => $todayGrns->count(), 'value_cents' => (int) $todayGrns->sum('total_value_cents')],
            'wastage_month_cents' => $monthWastage,
            'top_consumption' => $topConsumption,
            'count_variance_cents' => $pendingVariance,
            'price_hike_alerts' => [
                ['item' => 'Australian Ribeye Beef', 'supplier' => 'Bengal Fresh Foods Ltd', 'change_pct' => '+6.5%'],
            ],
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'items' => DB::table('items as i')
                ->join('item_categories as c', 'c.id', '=', 'i.category_id')
                ->where('i.tenant_id', $tenantId)
                ->select('i.*', 'c.name as category_name')
                ->orderBy('i.sku')
                ->get(),
            'categories' => DB::table('item_categories')->where('tenant_id', $tenantId)->get(),
            'units' => DB::table('units')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function stock(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'stores' => DB::table('stores')->where('tenant_id', $tenantId)->get(),
            'balances' => DB::table('stock_balances as sb')
                ->join('items as i', 'i.id', '=', 'sb.item_id')
                ->join('stores as s', 's.id', '=', 'sb.store_id')
                ->where('sb.tenant_id', $tenantId)
                ->select('sb.*', 'i.sku', 'i.name as item_name', 'i.issue_unit', 'i.par_level', 'i.abc_class', 'i.storage_type', 's.name as store_name')
                ->get(),
            'batches' => DB::table('stock_batches as b')
                ->join('items as i', 'i.id', '=', 'b.item_id')
                ->join('stores as s', 's.id', '=', 'b.store_id')
                ->where('b.tenant_id', $tenantId)
                ->where('b.qty_on_hand', '>', 0)
                ->select('b.*', 'i.name as item_name', 'i.sku', 's.name as store_name')
                ->orderBy('b.expiry_date')
                ->get(),
            'movements' => DB::table('stock_movements as m')
                ->join('items as i', 'i.id', '=', 'm.item_id')
                ->join('stores as s', 's.id', '=', 'm.store_id')
                ->where('m.tenant_id', $tenantId)
                ->select('m.*', 'i.name as item_name', 's.name as store_name')
                ->orderByDesc('m.id')
                ->limit(40)
                ->get(),
        ]);
    }

    public function requisitions(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'requisitions' => DB::table('purchase_requisitions as r')
                ->join('stores as s', 's.id', '=', 'r.store_id')
                ->where('r.tenant_id', $tenantId)
                ->select('r.*', 's.name as store_name')
                ->orderByDesc('r.id')
                ->get(),
        ]);
    }

    public function approveRequisition(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $req = DB::table('purchase_requisitions')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $req) {
            return response()->json(['message' => 'Requisition not found.'], 404);
        }
        if ($req->requested_by_id !== null && (int) $req->requested_by_id === (int) $user->id) {
            return response()->json(['message' => 'Cannot approve your own requisition.'], 403);
        }

        DB::table('purchase_requisitions')->where('id', $id)->update([
            'status' => 'approved',
            'approved_by_id' => $user->id,
            'approved_by_name' => $user->name,
            'updated_at' => now(),
        ]);

        $this->engine->logAudit($tenantId, $user->id, $user->name, 'requisition.approved', 'purchase_requisition', $req->req_no, "Approved requisition {$req->req_no}");

        return $this->requisitions($request);
    }

    public function rfqPo(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'rfqs' => DB::table('rfqs')->where('tenant_id', $tenantId)->orderByDesc('id')->get(),
            'quotes' => DB::table('rfq_quotes as q')
                ->join('suppliers as s', 's.id', '=', 'q.supplier_id')
                ->where('q.tenant_id', $tenantId)
                ->select('q.*', 's.name as supplier_name')
                ->get(),
            'purchase_orders' => DB::table('purchase_orders as p')
                ->join('suppliers as s', 's.id', '=', 'p.supplier_id')
                ->join('stores as st', 'st.id', '=', 'p.store_id')
                ->where('p.tenant_id', $tenantId)
                ->select('p.*', 's.name as supplier_name', 'st.name as store_name')
                ->orderByDesc('p.id')
                ->get(),
        ]);
    }

    public function approvePo(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $po = DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $po) {
            return response()->json(['message' => 'PO not found.'], 404);
        }
        if ($po->created_by_id !== null && (int) $po->created_by_id === (int) $user->id) {
            return response()->json(['message' => 'Self-approval of PO is prohibited.'], 403);
        }

        DB::table('purchase_orders')->where('id', $id)->update([
            'status' => 'approved',
            'approved_by_id' => $user->id,
            'approved_by_name' => $user->name,
            'updated_at' => now(),
        ]);

        $this->engine->logAudit($tenantId, $user->id, $user->name, 'po.approved', 'purchase_order', $po->po_no, "Approved PO {$po->po_no}");

        return $this->rfqPo($request);
    }

    public function grn(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'grns' => DB::table('goods_receipts as g')
                ->join('suppliers as s', 's.id', '=', 'g.supplier_id')
                ->join('stores as st', 'st.id', '=', 'g.store_id')
                ->where('g.tenant_id', $tenantId)
                ->select('g.*', 's.name as supplier_name', 'st.name as store_name')
                ->orderByDesc('g.id')
                ->get(),
            'open_pos' => DB::table('purchase_orders')
                ->where('tenant_id', $tenantId)
                ->whereIn('status', ['approved', 'sent', 'partial'])
                ->get(),
        ]);
    }

    public function receivePo(Request $request, int $poId): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $po = DB::table('purchase_orders')->where('tenant_id', $tenantId)->where('id', $poId)->first();
        if (! $po || ! in_array($po->status, ['approved', 'sent', 'partial'], true)) {
            return response()->json(['message' => 'Only approved POs can be received.'], 422);
        }

        $poItems = DB::table('po_items')->where('purchase_order_id', $po->id)->get();
        $now = now();
        $grnNo = 'GRN-'.date('Y').'-'.str_pad((string) (DB::table('goods_receipts')->where('tenant_id', $tenantId)->count() + 1), 3, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($tenantId, $po, $poItems, $grnNo, $user, $now): void {
            $grnId = DB::table('goods_receipts')->insertGetId([
                'tenant_id' => $tenantId,
                'grn_no' => $grnNo,
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'store_id' => $po->store_id,
                'received_date' => date('Y-m-d'),
                'is_emergency_no_po' => false,
                'inspection_status' => 'passed',
                'total_value_cents' => $po->subtotal_cents,
                'received_by_name' => $user->name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($poItems as $pi) {
                $qtyToRecv = max(0, (float) $pi->qty_ordered - (float) $pi->qty_received);
                if ($qtyToRecv <= 0) {
                    continue;
                }
                $batchNo = 'B-'.$po->po_no.'-'.$pi->item_id;
                $expiry = date('Y-m-d', strtotime('+30 days'));

                DB::table('grn_items')->insert([
                    'tenant_id' => $tenantId,
                    'goods_receipt_id' => $grnId,
                    'item_id' => $pi->item_id,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiry,
                    'qty_received' => $qtyToRecv,
                    'unit_cost_cents' => $pi->unit_price_cents,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->engine->receiveStock($tenantId, $po->store_id, $pi->item_id, $qtyToRecv, (int) $pi->unit_price_cents, $batchNo, $expiry, null, $grnNo, $user->name);
                DB::table('po_items')->where('id', $pi->id)->update(['qty_received' => $pi->qty_ordered, 'updated_at' => $now]);
            }

            DB::table('purchase_orders')->where('id', $po->id)->update(['status' => 'received', 'updated_at' => $now]);
            // Sync 3-way match in Finance AP Bills if matching PO exists
            DB::table('ap_bills')->where('tenant_id', $tenantId)->where('po_no', $po->po_no)->update([
                'grn_no' => $grnNo,
                'three_way_matched' => true,
                'updated_at' => $now,
            ]);

            $this->engine->logAudit($tenantId, $user->id, $user->name, 'grn.received', 'goods_receipt', $grnNo, "Received PO {$po->po_no} via {$grnNo} and updated AP 3-way match");
        });

        return $this->grn($request);
    }

    public function issueTransfer(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'issues' => DB::table('store_issues as i')
                ->join('stores as s', 's.id', '=', 'i.store_id')
                ->where('i.tenant_id', $tenantId)
                ->select('i.*', 's.name as store_name')
                ->orderByDesc('i.id')
                ->get(),
            'transfers' => DB::table('stock_transfers as t')
                ->join('stores as sf', 'sf.id', '=', 't.from_store_id')
                ->join('stores as st', 'st.id', '=', 't.to_store_id')
                ->join('items as it', 'it.id', '=', 't.item_id')
                ->where('t.tenant_id', $tenantId)
                ->select('t.*', 'sf.name as from_store', 'st.name as to_store', 'it.name as item_name')
                ->orderByDesc('t.id')
                ->get(),
            'stores' => DB::table('stores')->where('tenant_id', $tenantId)->get(),
            'items' => DB::table('items')->where('tenant_id', $tenantId)->where('is_active', true)->get(),
        ]);
    }

    public function createFefoIssue(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'store_id' => ['required', 'integer'],
            'item_id' => ['required', 'integer'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'department' => ['required', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $issueNo = 'ISS-'.date('Y').'-'.str_pad((string) (DB::table('store_issues')->where('tenant_id', $tenantId)->count() + 1), 3, '0', STR_PAD_LEFT);

        try {
            $costCents = $this->engine->issueStockFefo(
                $tenantId,
                (int) $validated['store_id'],
                (int) $validated['item_id'],
                (float) $validated['qty'],
                'issue_out',
                $issueNo,
                $validated['department'],
                $validated['reason'] ?? 'Department issue',
                $user->name,
            );

            DB::table('store_issues')->insert([
                'tenant_id' => $tenantId,
                'issue_no' => $issueNo,
                'store_id' => (int) $validated['store_id'],
                'department' => $validated['department'],
                'issue_date' => date('Y-m-d'),
                'total_cost_cents' => $costCents,
                'issued_by_name' => $user->name,
                'status' => 'issued',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->engine->logAudit($tenantId, $user->id, $user->name, 'stock.issued_fefo', 'store_issue', $issueNo, "FEFO issued {$validated['qty']} units to {$validated['department']}");

            return $this->issueTransfer($request);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function countsWastage(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'counts' => DB::table('stock_counts as c')
                ->join('stores as s', 's.id', '=', 'c.store_id')
                ->where('c.tenant_id', $tenantId)
                ->select('c.*', 's.name as store_name')
                ->orderByDesc('c.id')
                ->get(),
            'wastage' => DB::table('wastage_records as w')
                ->join('stores as s', 's.id', '=', 'w.store_id')
                ->join('items as i', 'i.id', '=', 'w.item_id')
                ->where('w.tenant_id', $tenantId)
                ->select('w.*', 's.name as store_name', 'i.name as item_name')
                ->orderByDesc('w.id')
                ->get(),
        ]);
    }

    public function suppliers(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'suppliers' => DB::table('suppliers')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function analytics(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'valuation_by_store' => DB::table('stock_balances as sb')
                ->join('stores as s', 's.id', '=', 'sb.store_id')
                ->where('sb.tenant_id', $tenantId)
                ->select('s.name as store_name', DB::raw('SUM(sb.total_value_cents) as value_cents'))
                ->groupBy('s.name')
                ->get(),
            'audit_logs' => DB::table('inventory_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(40)->get(),
        ]);
    }
}

