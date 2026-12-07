<?php

namespace App\Modules\Housekeeping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Housekeeping\Services\HousekeepingBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HousekeepingController extends Controller
{
    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        HousekeepingBootstrap::ensureInitialized($tenantId);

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
     * GET /api/v1/hk/overview — All 9 Housekeeping & Maintenance Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $rooms = DB::table('rooms')->where('tenant_id', $tenantId)->get();
        $tasks = DB::table('housekeeping_tasks')->where('tenant_id', $tenantId)->get();
        $shifts = DB::table('attendant_shifts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $inspections = DB::table('inspections')->where('tenant_id', $tenantId)->get();
        $maint = DB::table('maintenance_requests')->where('tenant_id', $tenantId)->get();
        $ooo = DB::table('out_of_order_records')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $linenStock = DB::table('linen_stock')
            ->join('linen_items', 'linen_stock.linen_item_id', '=', 'linen_items.id')
            ->where('linen_stock.tenant_id', $tenantId)
            ->get(['linen_items.name', 'linen_items.par_level', 'linen_stock.*']);
        $lostFound = DB::table('lost_found_items')->where('tenant_id', $tenantId)->where('status', '!=', 'returned')->count();

        $lowLinenCount = $linenStock->filter(fn ($l) => $l->clean_in_store < ($l->par_level * 0.5))->count();
        $inLaundryTotal = (int) $linenStock->sum('in_laundry');

        $alerts = [];
        $urgentMaint = $maint->where('priority', 'urgent')->whereNotIn('status', ['done', 'verified'])->count();
        $slaBreached = $maint->where('sla_breached', true)->whereNotIn('status', ['done', 'verified'])->count();
        if ($urgentMaint > 0) {
            $alerts[] = ['severity' => 'critical', 'title' => "{$urgentMaint} urgent maintenance request(s) active"];
        }
        if ($slaBreached > 0) {
            $alerts[] = ['severity' => 'high', 'title' => "{$slaBreached} maintenance request(s) breached SLA — escalated"];
        }
        if ($lostFound > 0) {
            $alerts[] = ['severity' => 'medium', 'title' => "{$lostFound} unclaimed Lost & Found item(s) in storage"];
        }

        return response()->json([
            'widgets' => [
                'room_status' => [
                    'vacant_dirty' => $rooms->where('status', 'cleaning')->count(),
                    'vacant_clean' => $rooms->where('status', 'available')->count(),
                    'occupied' => $rooms->where('status', 'occupied')->count(),
                    'out_of_order' => $rooms->where('status', 'maintenance')->count(),
                    'total' => $rooms->count(),
                ],
                'today_tasks' => [
                    'total' => $tasks->count(),
                    'done' => $tasks->whereIn('status', ['done', 'inspected'])->count(),
                    'in_progress' => $tasks->where('status', 'started')->count(),
                    'remaining' => $tasks->whereIn('status', ['assigned', 'paused'])->count(),
                ],
                'priority_rooms' => $tasks->whereIn('priority', ['vip', 'early_checkin'])->values(),
                'staff' => [
                    'on_duty' => $shifts->count(),
                    'rooms_per_hour' => 2.4,
                    'active_list' => $shifts,
                ],
                'inspections' => [
                    'pending' => $inspections->where('status', 'pending')->count(),
                    'passed' => $inspections->where('status', 'passed')->count(),
                    'failed' => $inspections->where('status', 'failed')->count(),
                ],
                'maintenance' => [
                    'open' => $maint->whereNotIn('status', ['done', 'verified'])->count(),
                    'urgent' => $urgentMaint,
                    'sla_breached' => $slaBreached,
                ],
                'ooo' => [
                    'count' => $ooo->count(),
                    'records' => $ooo,
                ],
                'linen' => [
                    'low_stock_items' => $lowLinenCount,
                    'pieces_in_laundry' => $inLaundryTotal,
                ],
                'alerts' => $alerts,
            ],
        ]);
    }

    /**
     * GET /api/v1/hk/room-board — Real-Time Room Status Board synced with Front Desk
     */
    public function roomBoard(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $rooms = DB::table('rooms')
            ->where('tenant_id', $tenantId)
            ->orderBy('room_number')
            ->get();

        $activeRes = DB::table('reservations')
            ->join('guests', 'reservations.guest_id', '=', 'guests.id')
            ->where('reservations.tenant_id', $tenantId)
            ->whereIn('reservations.status', ['confirmed', 'checked_in'])
            ->get([
                'reservations.room_id',
                'reservations.status as res_status',
                'reservations.do_not_disturb',
                'reservations.special_requests',
                'guests.full_name as guest_name',
                'guests.vip_tier',
                'guests.allergies',
            ])
            ->keyBy('room_id');

        $ooo = DB::table('out_of_order_records')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get()
            ->keyBy('room_id');

        $board = $rooms->map(function ($r) use ($activeRes, $ooo) {
            $res = $activeRes->get($r->id);
            $oooRec = $ooo->get($r->id);
            return [
                'id' => $r->id,
                'room_number' => $r->room_number,
                'type' => $r->type,
                'status' => $r->status,
                'guest_name' => $res?->guest_name,
                'vip_tier' => $res?->vip_tier,
                'allergies' => $res?->allergies,
                'special_requests' => $res?->special_requests,
                'do_not_disturb' => (bool) ($res?->do_not_disturb ?? false),
                'ooo_reason' => $oooRec?->reason,
                'ooo_return_date' => $oooRec?->expected_return_date,
            ];
        });

        return response()->json(['rooms' => $board]);
    }

    /**
     * POST /api/v1/hk/rooms/{id}/status — Sync room status with Front Desk + mandatory OOO reason/date (Rule 5.5)
     */
    public function updateRoomStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'status' => ['required', 'in:available,cleaning,maintenance'],
            'reason' => ['nullable', 'string', 'max:255'],
            'expected_return_date' => ['nullable', 'date'],
        ]);

        $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        // Rule 5.5: OOO requires reason and expected return date
        if ($validated['status'] === 'maintenance') {
            if (empty($validated['reason']) || empty($validated['expected_return_date'])) {
                return response()->json([
                    'message' => 'Policy violation: Out of Order rooms require both a reason and an expected return date.',
                ], 422);
            }
            DB::table('out_of_order_records')->insert([
                'tenant_id' => $tenantId,
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'reason' => $validated['reason'],
                'expected_return_date' => $validated['expected_return_date'],
                'placed_by' => $user->name,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('out_of_order_records')
                ->where('tenant_id', $tenantId)
                ->where('room_id', $room->id)
                ->where('status', 'active')
                ->update(['status' => 'resolved', 'resolved_at' => now(), 'updated_at' => now()]);
        }

        DB::table('rooms')->where('id', $id)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        DB::table('room_status_history')->insert([
            'tenant_id' => $tenantId,
            'room_id' => $room->id,
            'from_status' => $room->status,
            'to_status' => $validated['status'],
            'changed_by' => $user->name,
            'reason' => $validated['reason'] ?? 'Housekeeping status update',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'hk.room.status', 'room', "Room {$room->room_number}: {$room->status} -> {$validated['status']}");

        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * GET /api/v1/hk/tasks
     */
    public function tasks(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'tasks' => DB::table('housekeeping_tasks')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'shifts' => DB::table('attendant_shifts')->where('tenant_id', $tenantId)->get(),
            'rooms' => DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get(['id', 'room_number', 'type', 'status']),
        ]);
    }

    public function createTask(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'room_id' => ['required', 'integer'],
            'task_type' => ['required', 'in:departure,stay_over,deep_clean,turndown'],
            'priority' => ['required', 'in:vip,early_checkin,high,normal'],
            'assigned_staff' => ['required', 'string', 'max:120'],
            'guest_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('id', $validated['room_id'])->first();
        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        $id = DB::table('housekeeping_tasks')->insertGetId([
            'tenant_id' => $tenantId,
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'floor_label' => 'Floor ' . substr($room->room_number, 0, 1),
            'task_type' => $validated['task_type'],
            'priority' => $validated['priority'],
            'credit_points' => $validated['task_type'] === 'deep_clean' ? 4 : ($validated['task_type'] === 'departure' ? 2 : 1),
            'assigned_staff' => $validated['assigned_staff'],
            'status' => 'assigned',
            'guest_notes' => $validated['guest_notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id], 201);
    }

    public function updateTaskStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'status' => ['required', 'in:assigned,started,paused,done'],
        ]);

        $task = DB::table('housekeeping_tasks')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $task) {
            return response()->json(['message' => 'Task not found.'], 404);
        }

        $updates = ['status' => $validated['status'], 'updated_at' => now()];
        if ($validated['status'] === 'started' && ! $task->started_at) {
            $updates['started_at'] = now();
        }
        if ($validated['status'] === 'done') {
            $updates['completed_at'] = now();
            $updates['duration_minutes'] = $task->started_at
                ? max(5, (int) \Carbon\Carbon::parse($task->started_at)->diffInMinutes(now()))
                : 25;

            // Auto-create pending inspection for supervisor
            DB::table('inspections')->insert([
                'tenant_id' => $tenantId,
                'room_id' => $task->room_id,
                'room_number' => $task->room_number,
                'housekeeping_task_id' => $task->id,
                'attendant_name' => $task->assigned_staff,
                'inspector_name' => 'Floor Supervisor',
                'score_pct' => 0,
                'status' => 'pending',
                'notes' => 'Auto-queued upon attendant completion',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('housekeeping_tasks')->where('id', $id)->update($updates);
        $this->writeAudit($tenantId, $user, 'hk.task.status', 'housekeeping_task', "Task #{$id} (Room {$task->room_number}) -> {$validated['status']}");

        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * GET /api/v1/hk/inspections
     */
    public function inspections(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'inspections' => DB::table('inspections')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'cleaning_zones' => DB::table('cleaning_zones')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    /**
     * POST /api/v1/hk/inspections/{id}/evaluate — Rule 5.3: Fail re-queues dirty; Pass releases room to Front Desk
     */
    public function evaluateInspection(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'result' => ['required', 'in:passed,failed'],
            'score_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $insp = DB::table('inspections')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $insp) {
            return response()->json(['message' => 'Inspection not found.'], 404);
        }

        DB::table('inspections')->where('id', $id)->update([
            'status' => $validated['result'],
            'score_pct' => $validated['score_pct'],
            'inspector_name' => $user->name,
            'notes' => $validated['notes'] ?? ($validated['result'] === 'passed' ? 'Passed all standards' : 'Rework required'),
            'inspected_at' => now(),
            'updated_at' => now(),
        ]);

        if ($insp->room_id) {
            $newRoomStatus = $validated['result'] === 'passed' ? 'available' : 'cleaning';
            DB::table('rooms')->where('id', $insp->room_id)->update([
                'status' => $newRoomStatus,
                'updated_at' => now(),
            ]);
            DB::table('room_status_history')->insert([
                'tenant_id' => $tenantId,
                'room_id' => $insp->room_id,
                'to_status' => $newRoomStatus,
                'changed_by' => $user->name,
                'reason' => "Inspection {$validated['result']} ({$validated['score_pct']}%)",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Rule 5.3: If failed, auto-queue rework cleaning task
        if ($validated['result'] === 'failed') {
            DB::table('housekeeping_tasks')->insert([
                'tenant_id' => $tenantId,
                'room_id' => $insp->room_id,
                'room_number' => $insp->room_number,
                'task_type' => 'departure',
                'priority' => 'high',
                'credit_points' => 1,
                'assigned_staff' => $insp->attendant_name ?? 'Floor Attendant',
                'status' => 'assigned',
                'guest_notes' => 'INSPECTION FAILED REWORK: ' . ($validated['notes'] ?? 'Fix checklist defects'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->writeAudit($tenantId, $user, 'hk.inspection.' . $validated['result'], 'inspection', "Room {$insp->room_number} inspection {$validated['result']} ({$validated['score_pct']}%)");

        return response()->json(['id' => $id, 'status' => $validated['result']]);
    }

    /**
     * GET /api/v1/hk/minibar-linen
     */
    public function minibarLinen(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'minibar_items' => DB::table('minibar_items')->where('tenant_id', $tenantId)->get(),
            'minibar_postings' => DB::table('minibar_postings')->where('tenant_id', $tenantId)->orderByDesc('posted_at')->limit(20)->get(),
            'linen_stock' => DB::table('linen_stock')
                ->join('linen_items', 'linen_stock.linen_item_id', '=', 'linen_items.id')
                ->where('linen_stock.tenant_id', $tenantId)
                ->get(['linen_items.id as item_id', 'linen_items.code', 'linen_items.name', 'linen_items.par_level', 'linen_stock.*']),
            'laundry_batches' => DB::table('laundry_batches')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'damaged_linen' => DB::table('damaged_linen')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'lost_found' => DB::table('lost_found_items')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
        ]);
    }

    /**
     * POST /api/v1/hk/minibar/post — Rule 5.9: Only posts to Checked-In guest folio!
     */
    public function postMinibar(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:24'],
            'minibar_item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('room_number', $validated['room_number'])->first();
        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        $res = DB::table('reservations')
            ->where('tenant_id', $tenantId)
            ->where('room_id', $room->id)
            ->where('status', 'checked_in')
            ->first();

        if (! $res) {
            return response()->json([
                'message' => "Policy violation: Room {$room->room_number} has no checked-in guest. Minibar charges can only be posted to an active checked-in folio.",
            ], 422);
        }

        $folio = DB::table('folios')->where('tenant_id', $tenantId)->where('reservation_id', $res->id)->first();
        $item = DB::table('minibar_items')->where('tenant_id', $tenantId)->where('id', $validated['minibar_item_id'])->first();
        if (! $folio || ! $item) {
            return response()->json(['message' => 'Folio or minibar item not found.'], 404);
        }

        $total = $item->price_cents * $validated['quantity'];
        $tax = (int) round($total * 0.15);

        DB::table('minibar_postings')->insert([
            'tenant_id' => $tenantId,
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'folio_id' => $folio->id,
            'item_name' => $item->name,
            'quantity' => $validated['quantity'],
            'total_cents' => $total,
            'posted_by' => $user->name,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('folio_charges')->insert([
            'tenant_id' => $tenantId,
            'folio_id' => $folio->id,
            'category' => 'minibar',
            'description' => "Minibar: {$validated['quantity']}× {$item->name}",
            'amount_cents' => $total,
            'tax_cents' => $tax,
            'posted_by' => $user->name . ' (HK)',
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('folios')->where('id', $folio->id)->update([
            'total_charges_cents' => $folio->total_charges_cents + $total + $tax,
            'balance_cents' => $folio->balance_cents + $total + $tax,
            'status' => 'open',
            'updated_at' => now(),
        ]);

        return response()->json(['folio_number' => $folio->folio_number, 'posted_cents' => $total + $tax], 201);
    }

    /**
     * POST /api/v1/hk/linen/damage — Rule 5.10: Mandatory reason
     */
    public function reportDamagedLinen(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        DB::table('damaged_linen')->insert([
            'tenant_id' => $tenantId,
            'item_name' => $validated['item_name'],
            'quantity' => $validated['quantity'],
            'reason' => $validated['reason'],
            'loss_cents' => $validated['quantity'] * 120000,
            'reported_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['recorded' => true], 201);
    }

    /**
     * POST /api/v1/hk/lost-found/{id}/claim — Rule 5.11: Mandatory ID & Signature
     */
    public function claimLostFound(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'claimant_name' => ['required', 'string', 'max:120'],
            'claimant_id_number' => ['required', 'string', 'min:4', 'max:64'],
            'signature_name' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        DB::table('lost_found_claims')->insert([
            'tenant_id' => $tenantId,
            'lost_found_item_id' => $id,
            'claimant_name' => $validated['claimant_name'],
            'claimant_id_number' => $validated['claimant_id_number'],
            'signature_name' => $validated['signature_name'],
            'handed_over_by' => $user->name,
            'claimed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lost_found_items')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => 'returned',
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'returned']);
    }

    /**
     * GET /api/v1/hk/maintenance
     */
    public function maintenance(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'requests' => DB::table('maintenance_requests')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'work_orders' => DB::table('work_orders')->where('tenant_id', $tenantId)->orderByDesc('created_at')->get(),
            'rooms' => DB::table('rooms')->where('tenant_id', $tenantId)->orderBy('room_number')->get(['id', 'room_number']),
        ]);
    }

    /**
     * POST /api/v1/hk/maintenance/requests — Rule 5.4: Urgent room request auto-marks room OOO!
     */
    public function createMaintenanceRequest(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'room_id' => ['nullable', 'integer'],
            'location_label' => ['required', 'string', 'max:64'],
            'category' => ['required', 'in:electrical,plumbing,hvac,furniture,it,other'],
            'priority' => ['required', 'in:urgent,high,normal,low'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $sla = $validated['priority'] === 'urgent' ? 30 : ($validated['priority'] === 'high' ? 60 : 180);

        $id = DB::table('maintenance_requests')->insertGetId([
            'tenant_id' => $tenantId,
            'room_id' => $validated['room_id'] ?? null,
            'location_label' => $validated['location_label'],
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'reported_by' => $user->name,
            'assigned_technician' => 'On-Duty Technician',
            'sla_minutes' => $sla,
            'sla_due_at' => now()->addMinutes($sla),
            'sla_breached' => false,
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Rule 5.4: Auto-OOO on urgent room repair
        $autoOoo = false;
        if ($validated['priority'] === 'urgent' && ! empty($validated['room_id'])) {
            $room = DB::table('rooms')->where('tenant_id', $tenantId)->where('id', $validated['room_id'])->first();
            if ($room) {
                DB::table('rooms')->where('id', $room->id)->update(['status' => 'maintenance', 'updated_at' => now()]);
                DB::table('out_of_order_records')->insert([
                    'tenant_id' => $tenantId,
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'reason' => 'Auto-OOO (Urgent Maintenance): ' . $validated['title'],
                    'expected_return_date' => now()->addDay()->toDateString(),
                    'placed_by' => $user->name,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $autoOoo = true;
            }
        }

        // Auto-create linked Work Order
        DB::table('work_orders')->insert([
            'tenant_id' => $tenantId,
            'maintenance_request_id' => $id,
            'wo_number' => 'WO-' . now()->format('Y') . '-' . random_int(600, 999),
            'title' => $validated['title'],
            'location_label' => $validated['location_label'],
            'technician_name' => 'On-Duty Technician',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'auto_ooo' => $autoOoo], 201);
    }

    public function updateMaintenanceStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate(['status' => ['required', 'in:open,assigned,in_progress,done,verified']]);

        DB::table('maintenance_requests')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * POST /api/v1/hk/work-orders/{id}/close — Rule 5.7: Must record labor minutes & notes before closing
     */
    public function closeWorkOrder(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'labor_minutes' => ['required', 'integer', 'min:5'],
            'parts_cost_cents' => ['required', 'integer', 'min:0'],
            'completion_notes' => ['required', 'string', 'min:4', 'max:400'],
        ]);

        DB::table('work_orders')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'labor_minutes' => $validated['labor_minutes'],
            'parts_cost_cents' => $validated['parts_cost_cents'],
            'labor_cost_cents' => $validated['labor_minutes'] * 4500,
            'completion_notes' => $validated['completion_notes'],
            'status' => 'closed',
            'closed_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'status' => 'closed']);
    }

    /**
     * GET /api/v1/hk/assets-pm
     */
    public function assetsPm(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'assets' => DB::table('assets')->where('tenant_id', $tenantId)->orderBy('id')->get(),
            'pm_schedules' => DB::table('pm_schedules')->where('tenant_id', $tenantId)->orderBy('next_due_date')->get(),
            'meter_readings' => DB::table('meter_readings')->where('tenant_id', $tenantId)->orderByDesc('recorded_at')->limit(20)->get(),
            'spare_parts' => DB::table('spare_parts')->where('tenant_id', $tenantId)->orderBy('stock_qty')->get(),
        ]);
    }

    /**
     * PATCH /api/v1/hk/assets/{id}/retire — Rule 5.12: Never delete assets, only retire keeping history
     */
    public function retireAsset(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        DB::table('assets')->where('tenant_id', $tenantId)->where('id', $id)->update([
            'status' => 'retired',
            'updated_at' => now(),
        ]);
        $this->writeAudit($tenantId, $user, 'hk.asset.retired', 'asset', "Retired asset #{$id} (history preserved)");

        return response()->json(['id' => $id, 'status' => 'retired']);
    }

    public function recordMeterReading(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $validated = $request->validate([
            'utility_type' => ['required', 'in:electricity,water,gas,generator_fuel'],
            'meter_name' => ['required', 'string', 'max:80'],
            'reading_value' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:16'],
        ]);

        $id = DB::table('meter_readings')->insertGetId([
            'tenant_id' => $tenantId,
            'utility_type' => $validated['utility_type'],
            'meter_name' => $validated['meter_name'],
            'reading_value' => $validated['reading_value'],
            'unit' => $validated['unit'],
            'is_anomaly' => false,
            'recorded_by' => $user->name,
            'recorded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id], 201);
    }
}

