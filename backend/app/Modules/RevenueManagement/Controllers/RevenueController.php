<?php

namespace App\Modules\RevenueManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\RevenueManagement\Services\RevenueBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RevenueController extends Controller
{
    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        RevenueBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    private function logAudit(int $tenantId, object $user, string $action, ?string $entityRef, string $summary): void
    {
        DB::table('rms_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $user->id ?? null,
            'actor_name' => $user->name ?? 'Revenue Manager',
            'action' => $action,
            'entity_ref' => $entityRef,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    /**
     * GET /api/v1/revenue/overview — All 10 Revenue Manager Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');

        $todayRates = DB::table('rms_rates')->where('tenant_id', $tenantId)->where('stay_date', $today)->get();
        $totalRooms = max(1, (int) $todayRates->sum('rooms_total'));
        $soldRooms = (int) $todayRates->sum('rooms_sold');
        $occPct = round(($soldRooms / $totalRooms) * 100, 1);

        $todayPace = DB::table('rms_pickup_pace')->where('tenant_id', $tenantId)->where('stay_date', $today)->first();
        $adrCents = (int) ($todayPace?->adr_cents ?? $todayRates->avg('rate_cents') ?? 0);
        $revParCents = (int) round(($occPct / 100) * $adrCents);

        $paceRows = DB::table('rms_pickup_pace')->where('tenant_id', $tenantId)->orderBy('stay_date')->get();
        $channels = DB::table('rms_channel_performance')->where('tenant_id', $tenantId)->get();
        $competitors = DB::table('rms_competitor_rates')->where('tenant_id', $tenantId)->get();
        $pendingRecs = DB::table('rms_pricing_recommendations')->where('tenant_id', $tenantId)->where('status', 'pending')->get();
        $restrictions = DB::table('rms_restrictions')->where('tenant_id', $tenantId)->get();
        $strToday = DB::table('rms_market_indices')->where('tenant_id', $tenantId)->where('period_label', 'Today')->first();

        $alerts = [];
        $parityViolations = $competitors->where('parity_violation', true)->count();
        if ($parityViolations > 0) {
            $alerts[] = ['severity' => 'critical', 'message' => "{$parityViolations} OTA rate parity violation(s) detected against direct price."];
        }
        foreach ($channels->where('sync_status', '!=', 'healthy') as $ch) {
            $alerts[] = ['severity' => 'warning', 'message' => "Channel sync warning on {$ch->channel_name}."];
        }
        if ($pendingRecs->count() > 0) {
            $alerts[] = ['severity' => 'info', 'message' => "{$pendingRecs->count()} dynamic pricing recommendation(s) awaiting approval."];
        }

        return response()->json([
            'kpis' => [
                'occupancy_pct' => $occPct,
                'adr_cents' => $adrCents,
                'revpar_cents' => $revParCents,
                'rgi' => $strToday?->rgi ?? 100.0,
            ],
            'forecast_30d' => [
                'forecast_revenue_cents' => (int) $paceRows->sum('forecast_revenue_cents'),
                'budget_revenue_cents' => (int) $paceRows->sum('budget_revenue_cents'),
            ],
            'pickup' => [
                'pickup_1d' => (int) $paceRows->sum('pickup_1d'),
                'pickup_3d' => (int) $paceRows->sum('pickup_3d'),
                'pickup_7d' => (int) $paceRows->sum('pickup_7d'),
            ],
            'pace' => [
                'otb_rooms' => (int) $paceRows->sum('otb_rooms'),
                'ly_otb_rooms' => (int) $paceRows->sum('ly_otb_rooms'),
            ],
            'channel_mix' => $channels,
            'competitor_rates' => $competitors,
            'demand_calendar' => $todayRates,
            'pending_recommendations' => $pendingRecs,
            'restrictions_count' => $restrictions->count(),
            'alerts' => $alerts,
        ]);
    }

    public function rateCalendar(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'rates' => DB::table('rms_rates')->where('tenant_id', $tenantId)->orderBy('stay_date')->orderBy('room_type')->get(),
            'changes' => DB::table('rms_rate_changes')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    /**
     * PATCH /api/v1/revenue/rates/{id} — Enforces past-date lock & floor/ceiling guardrails
     */
    public function updateRate(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $cell = DB::table('rms_rates')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $cell) {
            return response()->json(['message' => 'Rate cell not found.'], 404);
        }

        if ($cell->stay_date < date('Y-m-d')) {
            return response()->json(['message' => 'Past stay dates cannot be modified.'], 422);
        }

        $newRateCents = (int) $request->input('rate_cents');
        if ($newRateCents < (int) $cell->floor_cents || $newRateCents > (int) $cell->ceiling_cents) {
            return response()->json([
                'message' => "Rate out of bounds! Must stay between floor ({$cell->floor_cents}) and ceiling ({$cell->ceiling_cents}).",
            ], 422);
        }

        $reason = trim((string) $request->input('reason', 'Manual yield adjustment'));

        DB::transaction(function () use ($tenantId, $cell, $newRateCents, $reason, $user): void {
            DB::table('rms_rates')->where('id', $cell->id)->update([
                'rate_cents' => $newRateCents,
                'sync_status' => 'synced',
                'updated_at' => now(),
            ]);

            DB::table('rms_rate_changes')->insert([
                'tenant_id' => $tenantId,
                'stay_date' => $cell->stay_date,
                'room_type' => $cell->room_type,
                'rate_plan_code' => $cell->rate_plan_code,
                'old_rate_cents' => $cell->rate_cents,
                'new_rate_cents' => $newRateCents,
                'reason' => $reason,
                'changed_by_name' => $user->name,
                'created_at' => now(),
            ]);

            $this->logAudit($tenantId, $user, 'rate.updated', "{$cell->room_type}:{$cell->stay_date}", "Updated {$cell->room_type} ({$cell->stay_date}) from {$cell->rate_cents} to {$newRateCents}");
        });

        return $this->rateCalendar($request);
    }

    public function ratePlans(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'rate_plans' => DB::table('rms_rate_plans')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function restrictions(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'restrictions' => DB::table('rms_restrictions')->where('tenant_id', $tenantId)->orderBy('stay_date')->get(),
        ]);
    }

    public function toggleStopSell(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $res = DB::table('rms_restrictions')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $res) {
            return response()->json(['message' => 'Restriction not found.'], 404);
        }

        $next = ! $res->stop_sell;
        DB::table('rms_restrictions')->where('id', $id)->update(['stop_sell' => $next, 'updated_at' => now()]);
        $this->logAudit($tenantId, $user, 'restriction.stop_sell', "{$res->room_type}:{$res->stay_date}", 'Stop-sell '.($next ? 'ENABLED' : 'DISABLED')." for {$res->room_type} ({$res->channel})");

        return $this->restrictions($request);
    }

    public function forecastPace(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'pace_rows' => DB::table('rms_pickup_pace')->where('tenant_id', $tenantId)->orderBy('stay_date')->get(),
        ]);
    }

    public function competitors(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'competitor_rates' => DB::table('rms_competitor_rates')->where('tenant_id', $tenantId)->get(),
            'market_indices' => DB::table('rms_market_indices')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function pricingEngine(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'rules' => DB::table('rms_pricing_rules')->where('tenant_id', $tenantId)->get(),
            'recommendations' => DB::table('rms_pricing_recommendations')->where('tenant_id', $tenantId)->orderByDesc('id')->get(),
        ]);
    }

    public function decideRecommendation(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $decision = $request->input('decision');
        if (! in_array($decision, ['applied', 'rejected'], true)) {
            return response()->json(['message' => 'Decision must be applied or rejected.'], 422);
        }

        $rec = DB::table('rms_pricing_recommendations')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $rec) {
            return response()->json(['message' => 'Recommendation not found.'], 404);
        }
        if ($rec->created_by_id !== null && (int) $rec->created_by_id === (int) $user->id) {
            return response()->json(['message' => 'Cannot approve your own pricing recommendation.'], 403);
        }

        DB::transaction(function () use ($tenantId, $rec, $decision, $user): void {
            DB::table('rms_pricing_recommendations')->where('id', $rec->id)->update([
                'status' => $decision,
                'decided_by_name' => $user->name,
                'updated_at' => now(),
            ]);

            if ($decision === 'applied') {
                DB::table('rms_rates')
                    ->where('tenant_id', $tenantId)
                    ->where('stay_date', $rec->stay_date)
                    ->where('room_type', $rec->room_type)
                    ->update(['rate_cents' => $rec->recommended_rate_cents, 'updated_at' => now()]);
            }

            $this->logAudit($tenantId, $user, "pricing.{$decision}", "{$rec->room_type}:{$rec->stay_date}", "{$decision} AI rate {$rec->recommended_rate_cents} for {$rec->room_type}");
        });

        return $this->pricingEngine($request);
    }

    public function channels(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'channels' => DB::table('rms_channel_performance')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function groupsPromos(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'groups' => DB::table('rms_group_requests')->where('tenant_id', $tenantId)->get(),
            'promotions' => DB::table('rms_promotions')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'logs' => DB::table('rms_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(50)->get(),
        ]);
    }
}

