<?php

namespace App\Modules\TenantOwner\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Pms\Models\Booking;
use App\Modules\Pms\Models\Room;
use App\Modules\TenantOwner\Services\TenantOwnerBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TenantOwnerController extends Controller
{
    public function __construct(private readonly TenantOwnerBootstrap $bootstrap) {}

    private function recordAudit(
        Request $request,
        string $module,
        string $action,
        ?array $before = null,
        ?array $after = null,
    ): void {
        $user = $request->user();
        DB::table('audit_logs')->insert([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'user_email' => $user->email,
            'module' => $module,
            'action' => $action,
            'before_values' => $before ? json_encode($before) : null,
            'after_values' => $after ? json_encode($after) : null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Section 1: All 9 Enterprise Tenant Owner Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        $properties = DB::table('properties')->where('tenant_id', $tid)->get();
        $rooms = Room::where('tenant_id', $tid)->get();
        $totalRooms = $rooms->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $occupancyPct = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        $totalRevenueCents = (int) Booking::where('tenant_id', $tid)
            ->where('status', '!=', 'cancelled')
            ->sum('total_cents');
        $adrCents = $occupiedRooms > 0
            ? (int) round($rooms->where('status', 'occupied')->avg('base_rate_cents'))
            : (int) round($rooms->avg('base_rate_cents') ?? 0);
        $revparCents = (int) round(($adrCents * $occupancyPct) / 100);

        $sub = DB::table('subscriptions')->where('tenant_id', $tid)->latest()->first();
        $plan = $sub?->plan_id
            ? DB::table('plans')->where('id', $sub->plan_id)->first()
            : DB::table('plans')->where('code', $tenant->plan)->first();

        $usersCount = User::where('tenant_id', $tid)->count();
        $dueCents = (int) DB::table('invoices')
            ->where('tenant_id', $tid)
            ->whereIn('status', ['open', 'past_due'])
            ->sum('total_cents');

        $steps = DB::table('onboarding_steps')->where('tenant_id', $tid)->orderBy('step_order')->get();
        $completedSteps = $steps->where('completed', true)->count();

        $integrations = DB::table('integrations')->where('tenant_id', $tid)->get();
        $connectedCount = $integrations->where('status', 'connected')->count();

        $recentAudits = DB::table('audit_logs')
            ->where('tenant_id', $tid)
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'widgets' => [
                'property_summary' => [
                    'total_properties' => $properties->count(),
                    'open_properties' => $properties->where('status', 'open')->count(),
                    'occupancy_pct' => $occupancyPct,
                    'today_revenue_cents' => $totalRevenueCents,
                ],
                'group_kpi' => [
                    'adr_cents' => $adrCents,
                    'revpar_cents' => $revparCents,
                    'total_revenue_cents' => $totalRevenueCents,
                    'currency' => $tenant->currency ?: 'USD',
                ],
                'subscription' => [
                    'plan_name' => $plan?->name ?? ucfirst($tenant->plan),
                    'status' => $sub?->status ?? 'active',
                    'renewal_date' => $sub?->current_period_end
                        ? substr((string) $sub->current_period_end, 0, 10)
                        : now()->endOfMonth()->toDateString(),
                    'due_cents' => $dueCents,
                ],
                'limits' => [
                    'users_used' => $usersCount,
                    'users_max' => (int) ($plan?->max_users ?? 10),
                    'properties_used' => $properties->count(),
                    'properties_max' => (int) ($plan?->max_properties ?? 3),
                    'rooms_used' => $totalRooms,
                    'rooms_max' => (int) ($plan?->max_rooms ?? 50),
                    'storage_used_gb' => 1.4,
                    'storage_max_gb' => (int) ($plan?->max_storage_gb ?? 10),
                ],
                'onboarding' => [
                    'completed' => $completedSteps,
                    'total' => $steps->count(),
                    'progress_pct' => $steps->count() > 0 ? round(($completedSteps / $steps->count()) * 100) : 100,
                ],
                'security' => [
                    'users_without_2fa' => max(0, $usersCount - 1),
                    'suspicious_logins' => 0,
                ],
                'integrations' => [
                    'connected' => $connectedCount,
                    'total' => $integrations->count(),
                    'status' => $connectedCount === $integrations->count() ? 'healthy' : 'attention',
                ],
                'alerts' => [
                    'near_limit' => $usersCount >= (int) ($plan?->max_users ?? 10),
                    'has_due' => $dueCents > 0,
                    'disconnected_integrations' => $integrations->where('status', '!=', 'connected')->count(),
                ],
                'recent_activity' => $recentAudits,
            ],
        ]);
    }

    /**
     * Section 2.ক: Properties, Buildings, Room Types
     */
    public function properties(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'properties' => DB::table('properties')->where('tenant_id', $tid)->orderBy('id')->get(),
            'room_types' => DB::table('room_types')->where('tenant_id', $tid)->orderBy('base_rate_cents')->get(),
            'buildings' => DB::table('buildings')->where('tenant_id', $tid)->get(),
        ]);
    }

    public function storeProperty(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $tid = $tenant->id;

        // Rule 5.2: Plan limit enforcement
        $plan = DB::table('plans')->where('code', $tenant->plan)->first();
        $maxProps = (int) ($plan?->max_properties ?? 3);
        $currentProps = DB::table('properties')->where('tenant_id', $tid)->count();
        if ($currentProps >= $maxProps) {
            return response()->json([
                'message' => "Property limit reached ({$currentProps}/{$maxProps}). Please upgrade your plan.",
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'star_rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'brand_group' => ['nullable', 'string', 'max:80'],
        ]);

        $id = DB::table('properties')->insertGetId([
            'tenant_id' => $tid,
            'name' => $validated['name'],
            'city' => $validated['city'],
            'star_rating' => $validated['star_rating'] ?? 4,
            'brand_group' => $validated['brand_group'] ?? 'Group Property',
            'currency' => $tenant->currency ?: 'USD',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $prop = DB::table('properties')->where('id', $id)->first();
        $this->recordAudit($request, 'properties', 'property.created', null, (array) $prop);

        return response()->json(['property' => $prop], 201);
    }

    /**
     * Rule 5.6: Closing a property preserves data and only stops new bookings
     */
    public function togglePropertyStatus(Request $request, int $propertyId): JsonResponse
    {
        $tid = $request->user()->tenant_id;
        $prop = DB::table('properties')->where('tenant_id', $tid)->where('id', $propertyId)->first();
        if (! $prop) {
            return response()->json(['message' => 'Property not found.'], 404);
        }

        $nextStatus = $prop->status === 'open' ? 'closed' : 'open';
        DB::table('properties')->where('id', $propertyId)->update([
            'status' => $nextStatus,
            'updated_at' => now(),
        ]);

        $this->recordAudit($request, 'properties', 'property.status_changed', ['status' => $prop->status], ['status' => $nextStatus]);

        return response()->json(['status' => $nextStatus]);
    }

    /**
     * Section 2.খ: Departments & Outlets
     */
    public function departments(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'departments' => DB::table('departments')->where('tenant_id', $tid)->orderBy('id')->get(),
            'outlets' => DB::table('outlets')->where('tenant_id', $tid)->orderBy('id')->get(),
        ]);
    }

    public function storeDepartment(Request $request): JsonResponse
    {
        $tid = $request->user()->tenant_id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'cost_center_code' => ['nullable', 'string', 'max:30'],
            'head_name' => ['nullable', 'string', 'max:100'],
        ]);

        $id = DB::table('departments')->insertGetId([
            'tenant_id' => $tid,
            'name' => $validated['name'],
            'cost_center_code' => $validated['cost_center_code'] ?? 'CC-900',
            'head_name' => $validated['head_name'] ?? 'Department Head',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dept = DB::table('departments')->where('id', $id)->first();
        $this->recordAudit($request, 'departments', 'department.created', null, (array) $dept);

        return response()->json(['department' => $dept], 201);
    }

    /**
     * Section 2.গ & ঘ: Staff Users, Roles & Approval Rules
     */
    public function usersAndRoles(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'users' => User::where('tenant_id', $tid)->orderBy('id')->get(['id', 'name', 'email', 'role', 'phone', 'created_at']),
            'roles' => DB::table('roles')->where('tenant_id', $tid)->orderBy('id')->get(),
            'approval_rules' => DB::table('approval_rules')->where('tenant_id', $tid)->orderBy('id')->get(),
        ]);
    }

    public function inviteStaff(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $tid = $tenant->id;

        // Rule 5.2: Enforce user limit from subscription plan
        $plan = DB::table('plans')->where('code', $tenant->plan)->first();
        $maxUsers = (int) ($plan?->max_users ?? 10);
        $currentUsers = User::where('tenant_id', $tid)->count();
        if ($currentUsers >= $maxUsers) {
            return response()->json([
                'message' => "User limit reached ({$currentUsers}/{$maxUsers}). Upgrade your plan to add more staff.",
            ], 422);
        }

        $validRoles = collect(config('roles.dashboards', []))->pluck('key')->reject(fn ($k) => $k === 'super_admin')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in($validRoles)],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'tenant_id' => $tid,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
        ]);

        $this->recordAudit($request, 'users', 'staff.created', null, [
            'email' => $user->email,
            'role' => $user->role,
        ]);

        return response()->json(['user' => $user], 201);
    }

    /**
     * Section 2.ঙ, চ, জ: Subscription, Invoices, Tax/Mushak, Currencies & Branding
     */
    public function financeConfig(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'invoices' => DB::table('invoices')->where('tenant_id', $tid)->orderByDesc('id')->get(),
            'tax_rates' => DB::table('tax_rates')->where('tenant_id', $tid)->get(),
            'currencies' => DB::table('currencies')->where('tenant_id', $tid)->get(),
            'exchange_rates' => DB::table('exchange_rates')->where('tenant_id', $tid)->get(),
            'branding' => DB::table('branding')->where('tenant_id', $tid)->first(),
            'settings' => DB::table('tenant_settings')->where('tenant_id', $tid)->first(),
        ]);
    }

    /**
     * Section 2.ঝ & ঞ: Integrations, API Keys (Rule 5.8: shown once!), Webhooks
     */
    public function integrations(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'integrations' => DB::table('integrations')->where('tenant_id', $tid)->orderBy('id')->get(),
            'api_keys' => DB::table('api_keys')
                ->where('tenant_id', $tid)
                ->select('id', 'name', 'key_prefix', 'scopes', 'last_used_at', 'revoked_at', 'created_at')
                ->orderByDesc('id')
                ->get(),
            'webhooks' => DB::table('webhooks')->where('tenant_id', $tid)->orderByDesc('id')->get(),
        ]);
    }

    public function createApiKey(Request $request): JsonResponse
    {
        $tid = $request->user()->tenant_id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'scopes' => ['sometimes', 'array'],
        ]);

        // Rule 5.8: Generate plaintext secret once, persist only SHA-256 hash
        $plainKey = 'hms_live_' . Str::random(36);
        $prefix = substr($plainKey, 0, 14) . '...';

        $id = DB::table('api_keys')->insertGetId([
            'tenant_id' => $tid,
            'name' => $validated['name'],
            'key_prefix' => $prefix,
            'key_hash' => hash('sha256', $plainKey),
            'scopes' => json_encode($validated['scopes'] ?? ['rooms:read', 'bookings:write']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->recordAudit($request, 'api', 'api_key.created', null, ['name' => $validated['name'], 'prefix' => $prefix]);

        return response()->json([
            'id' => $id,
            'name' => $validated['name'],
            'key_prefix' => $prefix,
            'plain_text_key' => $plainKey,
        ], 201);
    }

    public function revokeApiKey(Request $request, int $keyId): JsonResponse
    {
        $tid = $request->user()->tenant_id;
        DB::table('api_keys')
            ->where('tenant_id', $tid)
            ->where('id', $keyId)
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        $this->recordAudit($request, 'api', 'api_key.revoked', null, ['key_id' => $keyId]);

        return response()->json(['message' => 'API key revoked.']);
    }

    /**
     * Section 2.ঠ, ড, ঢ, ণ: Immutable Audit Logs, Onboarding Checklist, Backups, Support
     */
    public function compliance(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $this->bootstrap->ensureSeeded($tenant);
        $tid = $tenant->id;

        return response()->json([
            'onboarding_steps' => DB::table('onboarding_steps')->where('tenant_id', $tid)->orderBy('step_order')->get(),
            'audit_logs' => DB::table('audit_logs')->where('tenant_id', $tid)->orderByDesc('id')->limit(40)->get(),
            'backups' => DB::table('backups')->where('tenant_id', $tid)->orderByDesc('id')->get(),
            'tickets' => DB::table('support_tickets')->where('tenant_id', $tid)->orderByDesc('id')->get(),
        ]);
    }

    public function toggleOnboardingStep(Request $request, int $stepId): JsonResponse
    {
        $tid = $request->user()->tenant_id;
        $step = DB::table('onboarding_steps')->where('tenant_id', $tid)->where('id', $stepId)->first();
        if (! $step) {
            return response()->json(['message' => 'Step not found.'], 404);
        }

        $next = ! (bool) $step->completed;
        DB::table('onboarding_steps')->where('id', $stepId)->update([
            'completed' => $next,
            'completed_at' => $next ? now() : null,
            'updated_at' => now(),
        ]);

        $this->recordAudit($request, 'onboarding', 'onboarding.step_toggled', ['completed' => $step->completed], ['step' => $step->step_key, 'completed' => $next]);

        return response()->json(['completed' => $next]);
    }
}

