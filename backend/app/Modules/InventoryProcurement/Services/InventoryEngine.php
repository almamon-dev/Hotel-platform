<?php

namespace App\Modules\InventoryProcurement\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryEngine
{
    /**
     * Receive stock into a store/batch via immutable stock_movements ledger.
     */
    public function receiveStock(
        int $tenantId,
        int $storeId,
        int $itemId,
        float $qty,
        int $unitCostCents,
        string $batchNo,
        ?string $expiryDate,
        ?float $tempC,
        string $referenceNo,
        string $actorName,
    ): void {
        if ($qty <= 0) {
            throw new RuntimeException('Received quantity must be greater than zero.');
        }

        DB::transaction(function () use ($tenantId, $storeId, $itemId, $qty, $unitCostCents, $batchNo, $expiryDate, $tempC, $referenceNo, $actorName): void {
            $now = now();
            $batchId = DB::table('stock_batches')->insertGetId([
                'tenant_id' => $tenantId,
                'store_id' => $storeId,
                'item_id' => $itemId,
                'batch_no' => $batchNo,
                'expiry_date' => $expiryDate,
                'qty_on_hand' => $qty,
                'unit_cost_cents' => $unitCostCents,
                'received_temp_c' => $tempC,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $balance = DB::table('stock_balances')
                ->where('tenant_id', $tenantId)
                ->where('store_id', $storeId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            $newQty = ($balance ? (float) $balance->qty_on_hand : 0.0) + $qty;
            $newVal = ($balance ? (int) $balance->total_value_cents : 0) + (int) round($qty * $unitCostCents);

            DB::table('stock_balances')->updateOrInsert(
                ['tenant_id' => $tenantId, 'store_id' => $storeId, 'item_id' => $itemId],
                [
                    'qty_on_hand' => $newQty,
                    'total_value_cents' => $newVal,
                    'updated_at' => $now,
                    'created_at' => $balance?->created_at ?? $now,
                ],
            );

            DB::table('stock_movements')->insert([
                'tenant_id' => $tenantId,
                'store_id' => $storeId,
                'item_id' => $itemId,
                'batch_id' => $batchId,
                'movement_type' => 'grn_in',
                'reference_no' => $referenceNo,
                'qty_delta' => $qty,
                'balance_after' => $newQty,
                'unit_cost_cents' => $unitCostCents,
                'reason' => "GRN {$referenceNo} (Batch {$batchNo})",
                'actor_name' => $actorName,
                'created_at' => $now,
            ]);

            $avgCost = $newQty > 0 ? (int) round($newVal / $newQty) : $unitCostCents;
            DB::table('items')->where('id', $itemId)->update([
                'last_purchase_price_cents' => $unitCostCents,
                'avg_cost_cents' => $avgCost,
                'updated_at' => $now,
            ]);
        });
    }

    /**
     * Issue or deduct stock enforcing:
     * - Non-negative stock balance
     * - FEFO (First Expired, First Out) on active non-expired batches
     */
    public function issueStockFefo(
        int $tenantId,
        int $storeId,
        int $itemId,
        float $qty,
        string $movementType,
        string $referenceNo,
        string $department,
        string $reason,
        string $actorName,
    ): int {
        if ($qty <= 0) {
            throw new RuntimeException('Issue quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($tenantId, $storeId, $itemId, $qty, $movementType, $referenceNo, $department, $reason, $actorName): int {
            $now = now();
            $today = date('Y-m-d');

            $balance = DB::table('stock_balances')
                ->where('tenant_id', $tenantId)
                ->where('store_id', $storeId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            $available = $balance ? (float) $balance->qty_on_hand : 0.0;
            if ($available + 0.0001 < $qty) {
                throw new RuntimeException("Insufficient stock: requested {$qty}, available {$available}. Negative stock is blocked.");
            }

            $item = DB::table('items')->where('id', $itemId)->first();
            $unitCostFallback = (int) ($item?->avg_cost_cents ?? 0);

            // FEFO: earliest non-expired batch first
            $batches = DB::table('stock_batches')
                ->where('tenant_id', $tenantId)
                ->where('store_id', $storeId)
                ->where('item_id', $itemId)
                ->where('status', 'active')
                ->where('qty_on_hand', '>', 0)
                ->where(function ($q) use ($today): void {
                    $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
                })
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC')
                ->lockForUpdate()
                ->get();

            $remainingToIssue = $qty;
            $totalIssueCost = 0;
            $runningBalance = $available;

            foreach ($batches as $batch) {
                if ($remainingToIssue <= 0.0001) {
                    break;
                }
                $take = min((float) $batch->qty_on_hand, $remainingToIssue);
                $batchRem = (float) $batch->qty_on_hand - $take;
                $costCents = (int) round($take * ((int) $batch->unit_cost_cents ?: $unitCostFallback));
                $totalIssueCost += $costCents;
                $runningBalance -= $take;
                $remainingToIssue -= $take;

                DB::table('stock_batches')->where('id', $batch->id)->update([
                    'qty_on_hand' => max(0, $batchRem),
                    'status' => $batchRem <= 0.0001 ? 'depleted' : 'active',
                    'updated_at' => $now,
                ]);

                DB::table('stock_movements')->insert([
                    'tenant_id' => $tenantId,
                    'store_id' => $storeId,
                    'item_id' => $itemId,
                    'batch_id' => $batch->id,
                    'movement_type' => $movementType,
                    'reference_no' => $referenceNo,
                    'qty_delta' => -$take,
                    'balance_after' => max(0, $runningBalance),
                    'unit_cost_cents' => (int) $batch->unit_cost_cents,
                    'department' => $department,
                    'reason' => "{$reason} (FEFO Batch {$batch->batch_no})",
                    'actor_name' => $actorName,
                    'created_at' => $now,
                ]);
            }

            if ($remainingToIssue > 0.0001) {
                throw new RuntimeException('Cannot issue expired batches. Only non-expired FEFO stock is permitted.');
            }

            $newBalance = max(0, $available - $qty);
            $newValue = max(0, (int) $balance->total_value_cents - $totalIssueCost);

            DB::table('stock_balances')->where('id', $balance->id)->update([
                'qty_on_hand' => $newBalance,
                'total_value_cents' => $newValue,
                'updated_at' => $now,
            ]);

            return $totalIssueCost;
        });
    }

    public function logAudit(int $tenantId, ?int $userId, string $actorName, string $action, string $entityType, ?string $entityRef, string $summary): void
    {
        DB::table('inventory_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'actor_name' => $actorName,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_ref' => $entityRef,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }
}

