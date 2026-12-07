<?php

namespace App\Modules\SpaWellness\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SpaWellness\Services\LeisureBootstrap;
use App\Modules\SpaWellness\Services\ResourceBookingEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeisureController extends Controller
{
    public function __construct(
        private readonly ResourceBookingEngine $engine,
    ) {}

    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        LeisureBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    /**
     * GET /api/v1/leisure/overview — Unified 4-Department Widgets (filterable by department)
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $dept = $request->query('department', 'all');

        $bookingsQuery = DB::table('resource_bookings')->where('tenant_id', $tenantId);
        $resourcesQuery = DB::table('bookable_resources')->where('tenant_id', $tenantId);
        if ($dept !== 'all') {
            $bookingsQuery->where('department', $dept);
            $resourcesQuery->where('department', $dept);
        }

        $bookings = $bookingsQuery->get();
        $resources = $resourcesQuery->get();
        $todayRevenueCents = (int) $bookings->whereNotIn('status', ['cancelled'])->sum('amount_cents');
        $inHouseCount = $bookings->where('guest_type', 'in_house')->count();
        $externalCount = $bookings->whereIn('guest_type', ['external', 'member'])->count();
        $utilisationPct = $resources->count() > 0
            ? min(100, round(($bookings->whereNotIn('status', ['cancelled', 'no_show'])->count() / max(1, $resources->count())) * 45, 1))
            : 0;

        $pendingProposals = DB::table('event_leads')->where('tenant_id', $tenantId)->whereIn('stage', ['inquiry', 'proposal', 'negotiation'])->count();
        $pendingConcierge = DB::table('concierge_requests')->where('tenant_id', $tenantId)->where('status', 'pending')->count();
        $pool = DB::table('pool_status_logs')->where('tenant_id', $tenantId)->first();

        $alerts = [];
        if ($pool && ! $pool->lifeguard_on_duty) {
            $alerts[] = ['severity' => 'critical', 'message' => 'Pool auto-closed: No lifeguard on duty!'];
        }
        $expiringFleet = DB::table('transport_fleet')->where('tenant_id', $tenantId)->where('fitness_expiry', '<=', date('Y-m-d', strtotime('+15 days')))->count();
        if ($expiringFleet > 0) {
            $alerts[] = ['severity' => 'warning', 'message' => "{$expiringFleet} vehicle fitness/document expiring within 15 days."];
        }

        return response()->json([
            'department' => $dept,
            'today_bookings' => [
                'total' => $bookings->count(),
                'confirmed' => $bookings->where('status', 'confirmed')->count(),
                'completed' => $bookings->where('status', 'completed')->count(),
                'cancelled' => $bookings->whereIn('status', ['cancelled', 'no_show'])->count(),
            ],
            'utilisation_pct' => $utilisationPct,
            'today_revenue_cents' => $todayRevenueCents,
            'guest_split' => ['in_house' => $inHouseCount, 'external_member' => $externalCount],
            'pending_tasks' => $pendingProposals + $pendingConcierge,
            'alerts' => $alerts,
            'bookings' => $bookings,
            'resources' => $resources,
        ]);
    }

    /**
     * POST /api/v1/leisure/bookings — Book UTC Slot with Double-Booking & Health Guards
     */
    public function createBooking(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'department' => ['required', 'in:spa,events,transport,gym'],
            'resource_id' => ['required', 'integer'],
            'secondary_resource_id' => ['nullable', 'integer'],
            'guest_type' => ['required', 'in:in_house,external,member'],
            'room_no' => ['nullable', 'string', 'max:16'],
            'guest_name' => ['required', 'string', 'max:120'],
            'service_name' => ['required', 'string', 'max:140'],
            'start_utc' => ['required', 'string'],
            'end_utc' => ['required', 'string'],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'health_form_signed' => ['nullable', 'boolean'],
        ]);

        try {
            $booking = $this->engine->bookSlot($tenantId, $validated, $user->name);

            return response()->json(['booking' => $booking], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function spa(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'treatments' => DB::table('spa_treatments')->where('tenant_id', $tenantId)->get(),
            'resources' => DB::table('bookable_resources')->where('tenant_id', $tenantId)->where('department', 'spa')->get(),
            'appointments' => DB::table('resource_bookings')->where('tenant_id', $tenantId)->where('department', 'spa')->orderBy('start_utc')->get(),
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'leads' => DB::table('event_leads')->where('tenant_id', $tenantId)->orderBy('event_date')->get(),
            'venues' => DB::table('bookable_resources')->where('tenant_id', $tenantId)->where('department', 'events')->get(),
            'bookings' => DB::table('resource_bookings')->where('tenant_id', $tenantId)->where('department', 'events')->orderBy('start_utc')->get(),
        ]);
    }

    public function transport(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'fleet' => DB::table('transport_fleet')->where('tenant_id', $tenantId)->get(),
            'concierge' => DB::table('concierge_requests')->where('tenant_id', $tenantId)->orderByDesc('id')->get(),
            'trips' => DB::table('resource_bookings')->where('tenant_id', $tenantId)->where('department', 'transport')->orderBy('start_utc')->get(),
        ]);
    }

    public function gym(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'memberships' => DB::table('gym_memberships')->where('tenant_id', $tenantId)->get(),
            'pools' => DB::table('pool_status_logs')->where('tenant_id', $tenantId)->get(),
            'bookings' => DB::table('resource_bookings')->where('tenant_id', $tenantId)->where('department', 'gym')->orderBy('start_utc')->get(),
        ]);
    }

    /**
     * POST /api/v1/leisure/gym/pool/{id}/toggle-lifeguard — Enforces mandatory lifeguard safety rule
     */
    public function toggleLifeguard(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $pool = DB::table('pool_status_logs')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $pool) {
            return response()->json(['message' => 'Pool log not found.'], 404);
        }

        $nextLifeguard = ! $pool->lifeguard_on_duty;
        DB::table('pool_status_logs')->where('id', $id)->update([
            'lifeguard_on_duty' => $nextLifeguard,
            'is_open' => $nextLifeguard, // Pool automatically closes if no lifeguard on duty
            'updated_at' => now(),
        ]);

        $this->engine->logAudit($tenantId, $user->name, 'gym', 'pool.lifeguard_toggled', $pool->pool_name, $nextLifeguard ? 'Lifeguard on duty — Pool OPEN' : 'No lifeguard — Pool AUTO-CLOSED');

        return $this->gym($request);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'logs' => DB::table('leisure_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(50)->get(),
        ]);
    }
}

