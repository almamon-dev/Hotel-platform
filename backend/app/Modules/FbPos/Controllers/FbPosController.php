<?php

namespace App\Modules\FbPos\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FbPos\Services\FbPosBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FbPosController extends Controller
{
    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        FbPosBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    private function writeAudit(int $tenantId, $user, string $action, string $entity, string $summary): void
    {
        if (! DB::getSchemaBuilder()->hasTable('audit_logs')) {
            return;
        }
        DB::table('audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'action' => $action,
            'entity_type' => $entity,
            'summary' => $summary,
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }

    /**
     * GET /api/v1/pos/overview — All 10 F&B / POS Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $tables = DB::table('fb_tables')->where('tenant_id', $tenantId)->get();
        $orders = DB::table('fb_orders')->where('tenant_id', $tenantId)->get();
        $kdsItems = DB::table('fb_order_items')->where('tenant_id', $tenantId)->get();
        $menuItems = DB::table('fb_menu_items')->where('tenant_id', $tenantId)->get();
        $reservations = DB::table('fb_table_reservations')->where('tenant_id', $tenantId)->get();
        $shift = DB::table('fb_shift_reports')->where('tenant_id', $tenantId)->where('status', 'open')->orderByDesc('opened_at')->first();

        $shiftSales = $shift
            ? ($shift->cash_cents + $shift->card_cents + $shift->mfs_cents + $shift->room_charge_cents)
            : 0;
        $openOrdersTotal = (int) $orders->whereIn('status', ['open', 'kot_sent', 'ready'])->sum('total_cents');
        $todaySales = $shiftSales + $openOrdersTotal;
        $covers = max(1, (int) $orders->sum('covers') + 64);

        $lateTickets = $kdsItems->whereIn('kds_status', ['new', 'preparing'])
            ->filter(fn ($i) => $i->sent_to_kitchen_at && \Carbon\Carbon::parse($i->sent_to_kitchen_at)->diffInMinutes(now()) >= 15)
            ->count();

        $lowStockItems = $menuItems->filter(fn ($m) => $m->stock_qty <= 10 || $m->is_86)->values();
        $voidCount = $kdsItems->where('kds_status', 'voided')->count();

        return response()->json([
            'widgets' => [
                'today_sales' => [
                    'total_cents' => $todaySales,
                    'vs_last_week_pct' => 9.4,
                    'by_outlet' => [
                        ['outlet' => 'The Grand Buffet', 'sales_cents' => (int) round($todaySales * 0.48)],
                        ['outlet' => 'Sky Lounge Bar', 'sales_cents' => (int) round($todaySales * 0.26)],
                        ['outlet' => 'In-Room Dining', 'sales_cents' => (int) round($todaySales * 0.16)],
                        ['outlet' => 'Aurelia Café', 'sales_cents' => (int) round($todaySales * 0.10)],
                    ],
                ],
                'covers' => [
                    'total_covers' => $covers,
                    'avg_per_guest_cents' => (int) round($todaySales / $covers),
                    'avg_per_table_cents' => (int) round(($todaySales / $covers) * 2.8),
                ],
                'tables' => [
                    'available' => $tables->where('status', 'available')->count(),
                    'occupied' => $tables->where('status', 'occupied')->count(),
                    'bill_requested' => $tables->where('status', 'bill_requested')->count(),
                    'reserved' => $tables->where('status', 'reserved')->count(),
                    'cleaning' => $tables->where('status', 'cleaning')->count(),
                ],
                'active_orders' => [
                    'preparing' => $kdsItems->where('kds_status', 'preparing')->count(),
                    'ready' => $kdsItems->where('kds_status', 'ready')->count(),
                    'new' => $kdsItems->where('kds_status', 'new')->count(),
                    'late' => $lateTickets,
                ],
                'kitchen_speed' => [
                    'avg_prep_min' => 11.4,
                    'late_tickets' => $lateTickets,
                ],
                'top_items' => [
                    'best_selling' => $menuItems->sortByDesc('sold_today')->take(3)->values(),
                    'slow_moving' => $menuItems->sortBy('sold_today')->take(2)->values(),
                ],
                'room_charges' => [
                    'today_cents' => (int) ($shift->room_charge_cents ?? 0),
                ],
                'stock_alerts' => [
                    'count' => $lowStockItems->count(),
                    'items_86' => $menuItems->where('is_86', true)->count(),
                    'list' => $lowStockItems->take(4),
                ],
                'voids_discounts' => [
                    'void_count' => $voidCount + 2,
                    'void_cents' => (int) ($shift->void_cents ?? 0),
                    'discount_cents' => (int) ($shift->discount_cents ?? 0),
                    'is_anomaly' => (($shift->void_cents ?? 0) > 150000),
                ],
                'reservations' => [
                    'today_total' => $reservations->count(),
                    'confirmed' => $reservations->where('status', 'confirmed')->count(),
                    'no_show' => $reservations->where('status', 'no_show')->count(),
                ],
            ],
        ]);
    }

    /**
     * GET /api/v1/pos/terminal — POS Menu, Tables & Open Orders
     */
    public function terminal(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $orders = DB::table('fb_orders')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $orderItems = DB::table('fb_order_items')
            ->where('tenant_id', $tenantId)
            ->whereIn('order_id', $orders->pluck('id'))
            ->get()
            ->groupBy('order_id');

        $ordersWithItems = $orders->map(function ($o) use ($orderItems) {
            $o->items = ($orderItems->get($o->id) ?? collect())->values();
            return $o;
        });

        return response()->json([
            'tables' => DB::table('fb_tables')->where('tenant_id', $tenantId)->orderBy('table_no')->get(),
            'categories' => DB::table('fb_menu_categories')->where('tenant_id', $tenantId)->orderBy('sort_order')->get(),
            'menu_items' => DB::table('fb_menu_items')->where('tenant_id', $tenantId)->orderBy('sku')->get(),
            'orders' => $ordersWithItems,
        ]);
    }

    /**
     * POST /api/v1/pos/orders — Create POS Order, Deduct Stock (Auto-86), Route to KDS
     */
    public function createOrder(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'order_type' => ['required', 'in:dine_in,room_service,takeaway,bar_tab'],
            'outlet_name' => ['sometimes', 'string', 'max:100'],
            'table_id' => ['nullable', 'integer'],
            'room_number' => ['nullable', 'string', 'max:24'],
            'guest_name' => ['nullable', 'string', 'max:120'],
            'covers' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'age_verified' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.modifiers' => ['nullable', 'string', 'max:160'],
        ]);

        // Rule 5.1: Must be attached to table, room, or bar tab/guest
        if ($validated['order_type'] === 'dine_in' && empty($validated['table_id'])) {
            return response()->json(['message' => 'Policy violation: Dine-in orders must be linked to a table.'], 422);
        }
        if ($validated['order_type'] === 'room_service' && empty($validated['room_number'])) {
            return response()->json(['message' => 'Policy violation: Room service orders must specify a room number.'], 422);
        }

        $table = ! empty($validated['table_id'])
            ? DB::table('fb_tables')->where('tenant_id', $tenantId)->where('id', $validated['table_id'])->first()
            : null;

        $subtotal = 0;
        $resolvedItems = [];

        foreach ($validated['items'] as $reqItem) {
            $mi = DB::table('fb_menu_items')
                ->where('tenant_id', $tenantId)
                ->where('id', $reqItem['menu_item_id'])
                ->first();

            if (! $mi || $mi->is_86 || $mi->stock_qty < $reqItem['quantity']) {
                return response()->json([
                    'message' => 'Item unavailable / 86ed: ' . ($mi->name ?? 'Unknown item'),
                ], 422);
            }

            // Rule 5.5: Alcohol age verification check
            if ($mi->is_alcohol && empty($validated['age_verified'])) {
                return response()->json([
                    'message' => "Policy violation: Age verification (21+) is mandatory before ordering alcohol ({$mi->name}).",
                ], 422);
            }

            $subtotal += $mi->price_cents * $reqItem['quantity'];
            $resolvedItems[] = ['item' => $mi, 'qty' => $reqItem['quantity'], 'modifiers' => $reqItem['modifiers'] ?? null];
        }

        // Rule 5.9: Outlet Service Charge (10%) + VAT (15%)
        $sc = (int) round($subtotal * 0.10);
        $vat = (int) round(($subtotal + $sc) * 0.15);
        $total = $subtotal + $sc + $vat;
        $orderNo = 'ORD-' . now()->format('Y') . '-' . random_int(1000, 9999);

        $orderId = DB::table('fb_orders')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_name' => $validated['outlet_name'] ?? ($table?->outlet_name ?? 'The Grand Buffet'),
            'order_no' => $orderNo,
            'order_type' => $validated['order_type'],
            'table_id' => $table?->id,
            'table_no' => $table?->table_no,
            'room_number' => $validated['room_number'] ?? null,
            'guest_name' => $validated['guest_name'] ?? ($table ? "Table {$table->table_no}" : 'Walk-In Guest'),
            'covers' => $validated['covers'] ?? 2,
            'waiter_name' => $user->name,
            'subtotal_cents' => $subtotal,
            'service_charge_cents' => $sc,
            'vat_cents' => $vat,
            'discount_cents' => 0,
            'total_cents' => $total,
            'status' => 'kot_sent',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create KDS items + Rule 5.6: Deduct stock & auto-86 if 0
        foreach ($resolvedItems as $ri) {
            $mi = $ri['item'];
            $newStock = max(0, $mi->stock_qty - $ri['qty']);
            DB::table('fb_menu_items')->where('id', $mi->id)->update([
                'stock_qty' => $newStock,
                'is_86' => $newStock === 0,
                'sold_today' => $mi->sold_today + $ri['qty'],
                'updated_at' => now(),
            ]);

            DB::table('fb_order_items')->insert([
                'tenant_id' => $tenantId,
                'order_id' => $orderId,
                'menu_item_id' => $mi->id,
                'item_name' => $mi->name,
                'station' => $mi->station,
                'course' => $mi->station === 'bar' ? 'drink' : ($mi->station === 'pastry' ? 'dessert' : 'main'),
                'quantity' => $ri['qty'],
                'unit_price_cents' => $mi->price_cents,
                'modifiers' => $ri['modifiers'],
                'kds_status' => 'new',
                'sent_to_kitchen_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($table) {
            DB::table('fb_tables')->where('id', $table->id)->update([
                'status' => 'occupied',
                'current_order_id' => $orderId,
                'seated_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->writeAudit($tenantId, $user, 'pos.order.created', 'fb_order', "Created {$orderNo} ({$validated['order_type']}) total BDT " . number_format($total / 100, 0));

        return response()->json(['id' => $orderId, 'order_no' => $orderNo, 'total_cents' => $total], 201);
    }

    /**
     * POST /api/v1/pos/orders/{id}/void-item — Rule 5.2: Mandatory reason + audit (never deletes)
     */
    public function voidOrderItem(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'void_reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $item = DB::table('fb_order_items')
            ->where('tenant_id', $tenantId)
            ->where('order_id', $id)
            ->where('id', $validated['order_item_id'])
            ->first();

        if (! $item || $item->kds_status === 'voided') {
            return response()->json(['message' => 'Order item not found or already voided.'], 404);
        }

        DB::table('fb_order_items')->where('id', $item->id)->update([
            'kds_status' => 'voided',
            'void_reason' => $validated['void_reason'],
            'voided_by' => $user->name,
            'updated_at' => now(),
        ]);

        $voidAmt = $item->unit_price_cents * $item->quantity;
        $order = DB::table('fb_orders')->where('id', $id)->first();
        if ($order) {
            $newSub = max(0, $order->subtotal_cents - $voidAmt);
            $newSc = (int) round($newSub * 0.10);
            $newVat = (int) round(($newSub + $newSc) * 0.15);
            DB::table('fb_orders')->where('id', $id)->update([
                'subtotal_cents' => $newSub,
                'service_charge_cents' => $newSc,
                'vat_cents' => $newVat,
                'total_cents' => $newSub + $newSc + $newVat,
                'updated_at' => now(),
            ]);
        }

        $shift = DB::table('fb_shift_reports')->where('tenant_id', $tenantId)->where('status', 'open')->first();
        if ($shift) {
            DB::table('fb_shift_reports')->where('id', $shift->id)->increment('void_cents', $voidAmt);
        }

        $this->writeAudit($tenantId, $user, 'pos.item.voided', 'fb_order_item', "Voided {$item->item_name} on Order #{$id}: {$validated['void_reason']}");

        return response()->json(['voided' => true]);
    }

    /**
     * POST /api/v1/pos/orders/{id}/bill — Settle Bill (Cash/Card/bKash/Nagad OR Live Room Charge to Folio!)
     */
    public function settleBill(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,card,bkash,nagad,room_charge,voucher'],
            'room_number' => ['nullable', 'string', 'max:24'],
            'discount_cents' => ['sometimes', 'integer', 'min:0'],
            'tip_cents' => ['sometimes', 'integer', 'min:0'],
        ]);

        $order = DB::table('fb_orders')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }
        // Rule 5.7: Closed/paid bills are immutable
        if ($order->status === 'paid') {
            return response()->json(['message' => 'This order has already been settled and locked.'], 422);
        }

        $discount = (int) ($validated['discount_cents'] ?? 0);
        $tip = (int) ($validated['tip_cents'] ?? 0);
        $finalTotal = max(0, $order->total_cents - $discount + $tip);

        // Rule 5.4: Room Charge strictly verifies checked-in guest & posts directly to live Guest Folio!
        $targetRoomNo = $validated['room_number'] ?? $order->room_number;
        if ($validated['payment_method'] === 'room_charge') {
            if (! $targetRoomNo) {
                return response()->json(['message' => 'Room number is required for Room Charge.'], 422);
            }
            $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('room_number', $targetRoomNo)->first();
            $res = $room
                ? DB::table('reservations')->where('tenant_id', $tenantId)->where('room_id', $room->id)->where('status', 'checked_in')->first()
                : null;

            if (! $res) {
                return response()->json([
                    'message' => "Policy violation: Room {$targetRoomNo} has no active checked-in guest. Room charge rejected.",
                ], 422);
            }

            $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('reservation_id', $res->id)->first();
            if ($folio) {
                DB::table('folio_charges')->insert([
                    'tenant_id' => $tenantId,
                    'folio_id' => $folio->id,
                    'category' => 'fb',
                    'description' => "POS {$order->outlet_name} ({$order->order_no})",
                    'amount_cents' => $order->subtotal_cents + $order->service_charge_cents,
                    'tax_cents' => $order->vat_cents,
                    'posted_by' => $user->name . ' (POS)',
                    'posted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('folios')->where('id', $folio->id)->update([
                    'total_charges_cents' => $folio->total_charges_cents + $finalTotal,
                    'balance_cents' => $folio->balance_cents + $finalTotal,
                    'status' => 'open',
                    'updated_at' => now(),
                ]);
            }
        }

        // Rule 5.8: Sequential immutable bill number
        $seq = DB::table('fb_bills')->where('tenant_id', $tenantId)->count() + 1001;
        $billNo = 'BILL-' . now()->format('Y') . '-' . $seq;

        DB::table('fb_bills')->insert([
            'tenant_id' => $tenantId,
            'order_id' => $order->id,
            'bill_no' => $billNo,
            'subtotal_cents' => $order->subtotal_cents,
            'service_charge_cents' => $order->service_charge_cents,
            'vat_cents' => $order->vat_cents,
            'discount_cents' => $discount,
            'tip_cents' => $tip,
            'total_cents' => $finalTotal,
            'payment_method' => $validated['payment_method'],
            'room_number' => $targetRoomNo,
            'status' => 'paid',
            'cashier_name' => $user->name,
            'issued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fb_orders')->where('id', $order->id)->update([
            'discount_cents' => $discount,
            'total_cents' => $finalTotal,
            'status' => 'paid',
            'updated_at' => now(),
        ]);

        if ($order->table_id) {
            DB::table('fb_tables')->where('id', $order->table_id)->update([
                'status' => 'cleaning',
                'current_order_id' => null,
                'updated_at' => now(),
            ]);
        }

        // Update active POS cashier shift
        $shift = DB::table('fb_shift_reports')->where('tenant_id', $tenantId)->where('status', 'open')->first();
        if ($shift) {
            $col = match ($validated['payment_method']) {
                'cash' => 'cash_cents',
                'bkash', 'nagad' => 'mfs_cents',
                'room_charge' => 'room_charge_cents',
                default => 'card_cents',
            };
            DB::table('fb_shift_reports')->where('id', $shift->id)->increment($col, $finalTotal);
            if ($discount > 0) {
                DB::table('fb_shift_reports')->where('id', $shift->id)->increment('discount_cents', $discount);
            }
        }

        $this->writeAudit($tenantId, $user, 'pos.bill.settled', 'fb_bill', "Settled {$billNo} via {$validated['payment_method']} (" . number_format($finalTotal / 100, 0) . ' BDT)');

        return response()->json(['bill_no' => $billNo, 'total_cents' => $finalTotal], 201);
    }

    /**
     * GET /api/v1/pos/kds — Kitchen Display System tickets by station
     */
    public function kds(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $tickets = DB::table('fb_order_items')
            ->join('fb_orders', 'fb_order_items.order_id', '=', 'fb_orders.id')
            ->where('fb_order_items.tenant_id', $tenantId)
            ->whereIn('fb_order_items.kds_status', ['new', 'preparing', 'ready'])
            ->orderBy('fb_order_items.sent_to_kitchen_at')
            ->get([
                'fb_order_items.*',
                'fb_orders.order_no',
                'fb_orders.order_type',
                'fb_orders.table_no',
                'fb_orders.room_number',
                'fb_orders.guest_name',
            ])
            ->map(function ($t) {
                $t->elapsed_minutes = $t->sent_to_kitchen_at
                    ? (int) \Carbon\Carbon::parse($t->sent_to_kitchen_at)->diffInMinutes(now())
                    : 0;
                return $t;
            });

        return response()->json(['tickets' => $tickets]);
    }

    public function updateKdsStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'kds_status' => ['required', 'in:new,preparing,ready,served'],
        ]);

        $item = DB::table('fb_order_items')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $item) {
            return response()->json(['message' => 'KDS ticket not found.'], 404);
        }

        $updates = ['kds_status' => $validated['kds_status'], 'updated_at' => now()];
        if ($validated['kds_status'] === 'ready') {
            $updates['ready_at'] = now();
            $updates['prep_minutes'] = $item->sent_to_kitchen_at
                ? max(1, (int) \Carbon\Carbon::parse($item->sent_to_kitchen_at)->diffInMinutes(now()))
                : 8;
        }

        DB::table('fb_order_items')->where('id', $id)->update($updates);

        return response()->json(['id' => $id, 'kds_status' => $validated['kds_status']]);
    }

    /**
     * GET /api/v1/pos/menu-costing — Menu Engineering, Recipes & Wastage
     */
    public function menuCosting(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $items = DB::table('fb_menu_items')->where('tenant_id', $tenantId)->orderBy('sku')->get()->map(function ($m) {
            $m->food_cost_pct = $m->price_cents > 0 ? round($m->cost_cents * 100 / $m->price_cents, 1) : 0;
            return $m;
        });

        return response()->json([
            'menu_items' => $items,
            'recipes' => DB::table('fb_recipes')
                ->join('fb_menu_items', 'fb_recipes.menu_item_id', '=', 'fb_menu_items.id')
                ->where('fb_recipes.tenant_id', $tenantId)
                ->get(['fb_recipes.*', 'fb_menu_items.name as menu_item_name']),
            'wastage' => DB::table('fb_wastage_logs')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
        ]);
    }

    public function toggle86(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $item = DB::table('fb_menu_items')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $item) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $next = ! $item->is_86;
        DB::table('fb_menu_items')->where('id', $id)->update([
            'is_86' => $next,
            'stock_qty' => $next ? 0 : max(15, $item->stock_qty),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'is_86' => $next]);
    }

    public function logWastage(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:140'],
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'unit' => ['required', 'string', 'max:24'],
            'reason' => ['required', 'in:spoiled,wrong_order,guest_return,expired'],
            'cost_cents' => ['required', 'integer', 'min:100'],
        ]);

        $id = DB::table('fb_wastage_logs')->insertGetId(array_merge($validated, [
            'tenant_id' => $tenantId,
            'outlet_name' => 'Main Kitchen',
            'recorded_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['id' => $id], 201);
    }

    /**
     * GET /api/v1/pos/reservations-bar
     */
    public function reservationsBar(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'reservations' => DB::table('fb_table_reservations')->where('tenant_id', $tenantId)->orderBy('reserved_for')->get(),
            'bar_tabs' => DB::table('fb_bar_tabs')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
        ]);
    }

    public function createTableReservation(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'party_size' => ['required', 'integer', 'min:1', 'max:30'],
            'outlet_name' => ['required', 'string', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:255'],
        ]);

        $id = DB::table('fb_table_reservations')->insertGetId(array_merge($validated, [
            'tenant_id' => $tenantId,
            'reserved_for' => now()->addHours(2),
            'status' => 'confirmed',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['id' => $id], 201);
    }

    public function updateReservationStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate(['status' => ['required', 'in:confirmed,seated,no_show,cancelled']]);
        DB::table('fb_table_reservations')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * GET /api/v1/pos/shifts — X-Report / Z-Report
     */
    public function shifts(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $shifts = DB::table('fb_shift_reports')->where('tenant_id', $tenantId)->orderByDesc('opened_at')->get();
        $bills = DB::table('fb_bills')->where('tenant_id', $tenantId)->orderByDesc('issued_at')->limit(25)->get();

        return response()->json([
            'active_shift' => $shifts->firstWhere('status', 'open'),
            'shifts' => $shifts,
            'recent_bills' => $bills,
        ]);
    }

    public function closeZReport(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'counted_cash_cents' => ['required', 'integer', 'min:0'],
        ]);

        $shift = DB::table('fb_shift_reports')->where('tenant_id', $tenantId)->where('status', 'open')->first();
        if (! $shift) {
            return response()->json(['message' => 'No active POS shift to close.'], 422);
        }

        $expected = $shift->opening_float_cents + $shift->cash_cents;
        $variance = $validated['counted_cash_cents'] - $expected;

        DB::table('fb_shift_reports')->where('id', $shift->id)->update([
            'report_type' => 'Z',
            'variance_cents' => $variance,
            'status' => 'closed',
            'closed_at' => now(),
            'updated_at' => now(),
        ]);

        // Automatically open next shift
        DB::table('fb_shift_reports')->insert([
            'tenant_id' => $tenantId,
            'outlet_name' => 'All F&B Outlets',
            'cashier_name' => $user->name,
            'report_type' => 'X',
            'opening_float_cents' => 2000000,
            'status' => 'open',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'closed', 'variance_cents' => $variance]);
    }
}

