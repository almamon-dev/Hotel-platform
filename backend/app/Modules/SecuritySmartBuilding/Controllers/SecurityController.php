<?php

namespace App\Modules\SecuritySmartBuilding\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SecuritySmartBuilding\Services\SecurityBootstrap;
use App\Modules\SecuritySmartBuilding\Services\SecurityEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityController extends Controller
{
    private function tenantId(Request $request): int
    {
        $tid = (int) ($request->user()?->tenant_id ?? 1);
        SecurityBootstrap::ensureInitialized($tid);
        return $tid;
    }

    public function overview(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);

        $activeAlarms = DB::table('alarm_events')->where('tenant_id', $tid)->whereIn('status', ['active', 'acknowledged'])->count();
        $criticalAlarms = DB::table('alarm_events')->where('tenant_id', $tid)->where('status', 'active')->where('severity', 'critical')->count();
        $threatLevel = $criticalAlarms > 0 ? 'EMERGENCY' : ($activeAlarms > 0 ? 'ELEVATED' : 'NORMAL');

        $visitorsInside = DB::table('visitors')->where('tenant_id', $tid)->where('status', 'checked_in')->count();
        $visitorsTotalToday = DB::table('visitors')->where('tenant_id', $tid)->whereDate('created_at', now()->utc()->toDateString())->count();
        $blacklistHits = DB::table('visitors')->where('tenant_id', $tid)->where('status', 'denied_blacklist')->count();

        $openIncidents = DB::table('incidents')->where('tenant_id', $tid)->whereIn('status', ['open', 'investigating'])->count();
        $guardsOnDuty = DB::table('guards')->where('tenant_id', $tid)->whereIn('duty_status', ['on_duty', 'patrol'])->count();
        $postShortages = DB::table('guard_posts')->where('tenant_id', $tid)->where('status', 'shortage')->count();

        $patrolsMissed = DB::table('patrol_routes')->where('tenant_id', $tid)->where('status', 'missed_alert')->count();
        $cctvOnline = DB::table('cctv_cameras')->where('tenant_id', $tid)->where('status', 'online')->count();
        $cctvOffline = DB::table('cctv_cameras')->where('tenant_id', $tid)->where('status', '!=', 'online')->count();
        $accessDenied = DB::table('access_logs')->where('tenant_id', $tid)->where('result', '!=', 'granted')->count();
        $keysIssued = DB::table('key_registry')->where('tenant_id', $tid)->where('status', 'issued')->count();
        $lostFoundOpen = DB::table('property_parking_logs')->where('tenant_id', $tid)->where('record_type', 'lost_found')->where('status', 'open')->count();

        $alarms = DB::table('alarm_events')->where('tenant_id', $tid)->orderByDesc('triggered_utc')->limit(15)->get();
        $incidents = DB::table('incidents')->where('tenant_id', $tid)->orderByDesc('reported_utc')->limit(10)->get();
        $procedures = DB::table('emergency_procedures')->where('tenant_id', $tid)->get();

        return response()->json([
            'kpis' => [
                'threat_level' => $threatLevel,
                'visitors_inside' => $visitorsInside,
                'visitors_today' => $visitorsTotalToday,
                'blacklist_hits' => $blacklistHits,
                'open_incidents' => $openIncidents,
                'active_alarms' => $activeAlarms,
                'guards_on_duty' => $guardsOnDuty,
                'post_shortages' => $postShortages,
                'patrols_missed' => $patrolsMissed,
                'cctv_online' => $cctvOnline,
                'cctv_offline' => $cctvOffline,
                'access_exceptions' => $accessDenied,
                'keys_issued' => $keysIssued,
                'lost_found_open' => $lostFoundOpen,
            ],
            'alarms' => $alarms,
            'incidents' => $incidents,
            'procedures' => $procedures,
        ]);
    }

    public function visitors(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'visitors' => DB::table('visitors')->where('tenant_id', $tid)->orderByDesc('id')->get(),
            'blacklist' => DB::table('security_blacklist')->where('tenant_id', $tid)->orderByDesc('id')->get(),
        ]);
    }

    public function createVisitor(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:40',
            'id_type' => 'nullable|string|max:40',
            'id_number' => 'required|string|max:80',
            'photo_url' => 'required|string|max:500',
            'company' => 'nullable|string|max:120',
            'host_type' => 'nullable|string|in:guest,staff,department',
            'host_name' => 'required|string|max:120',
            'host_room_no' => 'nullable|string|max:20',
            'host_approved' => 'nullable|boolean',
            'purpose' => 'required|string|max:160',
            'visitor_type' => 'nullable|string|in:guest_visitor,contractor,supplier,delivery',
            'overnight_allowed' => 'nullable|boolean',
        ]);

        $actor = $request->user()?->name ?? 'Security Desk';
        $role = $request->user()?->role;
        $res = SecurityEngine::registerVisitor($tid, $data, $actor, $role);

        return response()->json($res, $res['status'] === 'denied_blacklist' ? 403 : 201);
    }

    public function checkoutVisitor(Request $request, int $id): JsonResponse
    {
        $tid = $this->tenantId($request);
        SecurityEngine::checkoutVisitor($tid, $id, $request->user()?->name ?? 'Security Desk', $request->user()?->role);
        return response()->json(['status' => 'checked_out']);
    }

    public function access(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'groups' => DB::table('access_groups')->where('tenant_id', $tid)->get(),
            'devices' => DB::table('access_devices')->where('tenant_id', $tid)->get(),
            'logs' => DB::table('access_logs')->where('tenant_id', $tid)->orderByDesc('event_utc')->limit(40)->get(),
        ]);
    }

    public function ingestHardwareEvent(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'vendor_adapter' => 'required|string|max:40',
            'event_type' => 'required|string|max:40',
            'location' => 'required|string|max:120',
            'actor_name' => 'nullable|string|max:120',
            'severity' => 'nullable|string|in:warning,high,critical',
        ]);

        $res = SecurityEngine::ingestHardwareEvent(
            $tid,
            $data['vendor_adapter'],
            $data,
            $request->user()?->name ?? 'IoT Adapter',
            $request->user()?->role
        );

        return response()->json($res, 201);
    }

    public function emergencyLockToggle(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $mode = $request->validate(['mode' => 'required|in:unlock,lockdown'])['mode'];
        $targetStatus = $mode === 'unlock' ? 'unlocked' : 'locked';

        DB::table('access_devices')
            ->where('tenant_id', $tid)
            ->where('device_type', 'door_lock')
            ->update(['status' => $targetStatus, 'updated_at' => now()->utc()]);

        SecurityEngine::logAudit(
            $tid,
            $request->user()?->name ?? 'Control Room',
            $request->user()?->role,
            'emergency_' . $mode,
            'access_devices',
            null,
            "All smart doors set to {$targetStatus}"
        );

        return response()->json(['status' => $targetStatus]);
    }

    public function keys(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'keys' => DB::table('key_registry')->where('tenant_id', $tid)->orderBy('id')->get(),
            'logs' => DB::table('key_logs')->where('tenant_id', $tid)->orderByDesc('action_utc')->limit(30)->get(),
        ]);
    }

    public function keyAction(Request $request, int $id): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'action' => 'required|in:issue,return,master_use,lost_report',
            'holder_name' => 'required|string|max:120',
            'reason' => 'nullable|string|max:240',
        ]);

        SecurityEngine::issueOrReturnKey(
            $tid,
            $id,
            $data['action'],
            $data['holder_name'],
            (string) ($data['reason'] ?? ''),
            $request->user()?->name ?? 'Key Officer',
            $request->user()?->role
        );

        return response()->json(['status' => 'ok']);
    }

    public function incidents(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'incidents' => DB::table('incidents')->where('tenant_id', $tid)->orderByDesc('reported_utc')->get(),
        ]);
    }

    public function createIncident(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'category' => 'required|string|max:40',
            'severity' => 'required|in:low,medium,high,critical',
            'title' => 'required|string|max:180',
            'description' => 'required|string',
            'location' => 'required|string|max:120',
            'involved_parties' => 'nullable|string|max:200',
            'emergency_services_called' => 'nullable|boolean',
        ]);

        $id = SecurityEngine::createIncident(
            $tid,
            $data,
            $request->user()?->name ?? 'Security Guard',
            $request->user()?->role
        );

        return response()->json(['id' => $id], 201);
    }

    public function transitionIncident(Request $request, int $id): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'status' => 'required|in:investigating,resolved,closed',
            'resolution_notes' => 'nullable|string',
        ]);

        SecurityEngine::transitionIncident(
            $tid,
            $id,
            $data['status'],
            $data['resolution_notes'] ?? null,
            $request->user()?->name ?? 'Supervisor',
            $request->user()?->role
        );

        return response()->json(['status' => $data['status']]);
    }

    public function guardsPatrol(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'posts' => DB::table('guard_posts')->where('tenant_id', $tid)->get(),
            'guards' => DB::table('guards')->where('tenant_id', $tid)->get(),
            'patrols' => DB::table('patrol_routes')->where('tenant_id', $tid)->get(),
        ]);
    }

    public function completePatrol(Request $request, int $id): JsonResponse
    {
        $tid = $this->tenantId($request);
        $nowUtc = now()->utc();
        DB::table('patrol_routes')->where('tenant_id', $tid)->where('id', $id)->update([
            'last_completed_utc' => $nowUtc,
            'status' => 'on_schedule',
            'updated_at' => $nowUtc,
        ]);
        SecurityEngine::logAudit($tid, $request->user()?->name ?? 'Patrol Guard', $request->user()?->role, 'patrol_completed', 'patrol_route', (string) $id, 'QR/NFC checkpoints verified');
        return response()->json(['status' => 'on_schedule']);
    }

    public function cctvEmergency(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'cameras' => DB::table('cctv_cameras')->where('tenant_id', $tid)->get(),
            'equipment' => DB::table('safety_equipment')->where('tenant_id', $tid)->get(),
            'procedures' => DB::table('emergency_procedures')->where('tenant_id', $tid)->get(),
        ]);
    }

    public function updateAlarm(Request $request, int $id): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'status' => 'required|in:acknowledged,dispatched,resolved',
            'assigned_guard' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:240',
        ]);

        SecurityEngine::updateAlarmStatus(
            $tid,
            $id,
            $data['status'],
            $data['assigned_guard'] ?? null,
            $data['note'] ?? null,
            $request->user()?->name ?? 'Control Room',
            $request->user()?->role
        );

        return response()->json(['status' => $data['status']]);
    }

    public function propertyAudit(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'property_logs' => DB::table('property_parking_logs')->where('tenant_id', $tid)->orderByDesc('logged_utc')->get(),
            'audit_logs' => DB::table('security_audit_logs')->where('tenant_id', $tid)->orderByDesc('created_at')->limit(50)->get(),
        ]);
    }

    public function createPropertyLog(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'record_type' => 'required|in:lost_found,property_pass,parking_valet,bag_check',
            'subject_name' => 'required|string|max:120',
            'item_or_plate' => 'required|string|max:180',
            'location_or_slot' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:240',
        ]);
        $nowUtc = now()->utc();
        $id = DB::table('property_parking_logs')->insertGetId([
            'tenant_id' => $tid,
            'record_type' => $data['record_type'],
            'reference_code' => strtoupper(substr($data['record_type'], 0, 3)) . '-' . rand(100, 999),
            'subject_name' => $data['subject_name'],
            'item_or_plate' => $data['item_or_plate'],
            'location_or_slot' => $data['location_or_slot'] ?? null,
            'status' => $data['record_type'] === 'parking_valet' ? 'parked' : 'open',
            'notes' => $data['notes'] ?? null,
            'logged_utc' => $nowUtc,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);
        return response()->json(['id' => $id], 201);
    }
}

