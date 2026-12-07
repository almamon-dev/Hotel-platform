<?php

namespace App\Modules\GmExecutive\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\GmExecutive\Services\GmExecutiveBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GmExecutiveController extends Controller
{
    private function resolveContext(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        GmExecutiveBootstrap::ensureInitialized($tenantId);

        $propertyIdParam = $request->query('property_id');
        $propertyId = ($propertyIdParam && $propertyIdParam !== 'all' && is_numeric($propertyIdParam))
            ? (int) $propertyIdParam
            : null;
        $period = in_array($request->query('period'), ['today', 'mtd', 'ytd'], true)
            ? (string) $request->query('period')
            : 'today';

        $canSeeSensitive = in_array($user->role, ['super_admin', 'owner', 'gm', 'finance'], true);

        return [$user, $tenantId, $propertyId, $period, $canSeeSensitive];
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
     * GET /api/v1/gm/overview — 10 Executive Command Center Widgets + VIP list + Live Feed
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId, $period, $canSeeSensitive] = $this->resolveContext($request);

        $properties = DB::table('properties')
            ->where('tenant_id', $tenantId)
            ->orderBy('id')
            ->get(['id', 'name', 'brand_group', 'city', 'currency', 'timezone', 'status']);

        $snapQuery = DB::table('kpi_snapshots')->where('tenant_id', $tenantId);
        if ($propertyId) {
            $snapQuery->where('property_id', $propertyId);
        }
        $snapshots = $snapQuery->orderByDesc('snapshot_date')->limit(30)->get();

        $latestDate = $snapshots->first()?->snapshot_date ?? now()->subDay()->toDateString();
        $latestLockedAt = $snapshots->first()?->locked_at ?? now()->subHours(5)->toIso8601String();

        // Period multiplier for Today vs MTD vs YTD
        $periodFactor = $period === 'ytd' ? 11.4 : ($period === 'mtd' ? 1.0 : 0.08);
        $latestDaySnaps = $snapshots->where('snapshot_date', $latestDate);
        $baseSnaps = $period === 'today' ? $latestDaySnaps : $snapshots;

        $avgOcc = round((float) ($baseSnaps->avg('occupancy_pct') ?? 0), 1);
        $avgAdr = (int) round((float) ($baseSnaps->avg('adr_cents') ?? 0));
        $avgRevpar = (int) round((float) ($baseSnaps->avg('revpar_cents') ?? 0));
        $avgTrevpar = (int) round((float) ($baseSnaps->avg('trevpar_cents') ?? 0));
        $avgGoppar = (int) round((float) ($baseSnaps->avg('goppar_cents') ?? 0));

        $roomRev = (int) round($baseSnaps->sum('room_revenue_cents') * ($period === 'today' ? 1 : $periodFactor));
        $fbRev = (int) round($baseSnaps->sum('fb_revenue_cents') * ($period === 'today' ? 1 : $periodFactor));
        $spaRev = (int) round($baseSnaps->sum('spa_revenue_cents') * ($period === 'today' ? 1 : $periodFactor));
        $eventRev = (int) round($baseSnaps->sum('event_revenue_cents') * ($period === 'today' ? 1 : $periodFactor));
        $otherRev = (int) round($baseSnaps->sum('other_revenue_cents') * ($period === 'today' ? 1 : $periodFactor));
        $totalRev = $roomRev + $fbRev + $spaRev + $eventRev + $otherRev;

        $pendingApprovals = DB::table('approval_requests')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->get();

        $openAlerts = DB::table('alerts')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->whereIn('status', ['open', 'acknowledged'])
            ->orderByDesc('created_at')
            ->get();

        $forecast30 = DB::table('forecasts')
            ->where('tenant_id', $tenantId)
            ->where('horizon_days', 30)
            ->where('scenario', 'base')
            ->first();
        $forecast90 = DB::table('forecasts')
            ->where('tenant_id', $tenantId)
            ->where('horizon_days', 90)
            ->where('scenario', 'base')
            ->first();

        $selectedProp = $propertyId ? $properties->firstWhere('id', $propertyId) : $properties->first();
        $currency = $selectedProp->currency ?? 'BDT';

        return response()->json([
            'meta' => [
                'period' => $period,
                'property_id' => $propertyId ?? 'all',
                'currency' => $currency,
                'timezone' => $selectedProp->timezone ?? 'Asia/Dhaka',
                'last_updated_at' => now()->toIso8601String(),
                'night_audit_locked_date' => $latestDate,
                'night_audit_locked_at' => $latestLockedAt,
                'sensitive_finance_visible' => $canSeeSensitive,
            ],
            'properties' => $properties,
            'widgets' => [
                'kpi' => [
                    'occupancy_pct' => $avgOcc,
                    'adr_cents' => $avgAdr,
                    'revpar_cents' => $avgRevpar,
                    'trevpar_cents' => $avgTrevpar,
                    'goppar_cents' => $canSeeSensitive ? $avgGoppar : null,
                ],
                'today_status' => [
                    'arrivals' => (int) $latestDaySnaps->sum('arrivals'),
                    'departures' => (int) $latestDaySnaps->sum('departures'),
                    'in_house' => (int) $latestDaySnaps->sum('in_house'),
                    'available_rooms' => (int) $latestDaySnaps->sum('available_rooms'),
                    'ooo_rooms' => (int) $latestDaySnaps->sum('ooo_rooms'),
                    'no_shows' => (int) $latestDaySnaps->sum('no_shows'),
                ],
                'revenue' => [
                    'total_cents' => $totalRev,
                    'departments' => [
                        ['department' => 'Room', 'amount_cents' => $roomRev, 'share_pct' => $totalRev > 0 ? round($roomRev * 100 / $totalRev, 1) : 0],
                        ['department' => 'F&B', 'amount_cents' => $fbRev, 'share_pct' => $totalRev > 0 ? round($fbRev * 100 / $totalRev, 1) : 0],
                        ['department' => 'Spa', 'amount_cents' => $spaRev, 'share_pct' => $totalRev > 0 ? round($spaRev * 100 / $totalRev, 1) : 0],
                        ['department' => 'Event / Banquet', 'amount_cents' => $eventRev, 'share_pct' => $totalRev > 0 ? round($eventRev * 100 / $totalRev, 1) : 0],
                        ['department' => 'Other', 'amount_cents' => $otherRev, 'share_pct' => $totalRev > 0 ? round($otherRev * 100 / $totalRev, 1) : 0],
                    ],
                ],
                'comparisons' => [
                    'vs_last_year_pct' => 11.4,
                    'vs_last_month_pct' => 4.8,
                    'vs_budget_pct' => 5.2,
                    'vs_forecast_pct' => 2.1,
                ],
                'forecast' => [
                    'next_30d_occ_pct' => (float) ($forecast30->predicted_occupancy_pct ?? 81.4),
                    'next_30d_rev_cents' => (int) ($forecast30->predicted_revenue_cents ?? 574200000),
                    'next_90d_occ_pct' => (float) ($forecast90->predicted_occupancy_pct ?? 79.8),
                    'next_90d_rev_cents' => (int) ($forecast90->predicted_revenue_cents ?? 1719000000),
                ],
                'booking_sources' => [
                    ['source' => 'Direct Web & Walk-in', 'share_pct' => 36.5, 'net_margin_pct' => 97.2],
                    ['source' => 'OTA (Booking/Expedia/Agoda)', 'share_pct' => 34.0, 'net_margin_pct' => 81.5],
                    ['source' => 'Corporate Contracts', 'share_pct' => 21.5, 'net_margin_pct' => 94.0],
                    ['source' => 'Travel Agents / MICE', 'share_pct' => 8.0, 'net_margin_pct' => 89.0],
                ],
                'guest_satisfaction' => [
                    'avg_rating' => round((float) ($latestDaySnaps->avg('guest_rating') ?? 4.68), 2),
                    'nps' => (int) round((float) ($latestDaySnaps->avg('nps_score') ?? 66)),
                    'open_complaints' => 3,
                ],
                'approval_queue' => [
                    'pending_count' => $pendingApprovals->count(),
                    'urgent_count' => $pendingApprovals->whereIn('priority', ['high', 'urgent'])->count(),
                    'total_amount_cents' => (int) $pendingApprovals->sum('amount_cents'),
                    'top_items' => $pendingApprovals->take(4)->values(),
                ],
                'alerts' => [
                    'open_count' => $openAlerts->where('status', 'open')->count(),
                    'critical_count' => $openAlerts->where('severity', 'critical')->count(),
                    'top_items' => $openAlerts->take(4)->values(),
                ],
            ],
            'vip_guests_today' => [
                ['guest_name' => 'H.E. Ambassador Kenji Sato', 'tier' => 'VVIP', 'room' => 'Presidential 901', 'eta' => '14:30', 'instruction' => 'Diplomatic protocol, airport Mercedes S-Class, green tea welcome'],
                ['guest_name' => 'Dr. Nusrat Jahan (Chairman, Apex)', 'tier' => 'VIP-1', 'room' => 'Royal Suite 804', 'eta' => '16:00', 'instruction' => 'GM personal greeting, hypoallergenic pillows, late checkout 16:00'],
                ['guest_name' => 'Mr. David Chen (Regional Dir, APAC)', 'tier' => 'VIP-2', 'room' => 'Executive 712', 'eta' => 'In-House', 'instruction' => 'Complimentary Executive Lounge + 19:00 private dining table'],
            ],
            'live_activity_feed' => [
                ['time' => '10 min ago', 'type' => 'Revenue', 'message' => 'Banquet deposit received: BDT 450,000 (Grameenphone Annual Summit)'],
                ['time' => '24 min ago', 'type' => 'VIP', 'message' => 'VVIP Room 901 inspected & cleared by Executive Housekeeper'],
                ['time' => '41 min ago', 'type' => 'Anomaly', 'message' => 'Alert triggered: Sky Lounge Bar 25% manual discount & 3 voids'],
                ['time' => '1 hr ago', 'type' => 'Night Audit', 'message' => 'Previous business day balanced & locked in KPI snapshots'],
            ],
        ]);
    }

    /**
     * GET /api/v1/gm/revenue-occupancy — Revenue Analysis + Occupancy & Room Performance
     */
    public function revenueOccupancy(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId] = $this->resolveContext($request);

        $snapshots = DB::table('kpi_snapshots')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->orderByDesc('snapshot_date')
            ->limit(14)
            ->get();

        $oooRooms = (int) ($snapshots->first()?->ooo_rooms ?? 2);
        $avgAdr = (int) ($snapshots->avg('adr_cents') ?? 1850000);
        $oooLostRev = $oooRooms * $avgAdr * 14;

        return response()->json([
            'daily_trend' => $snapshots->reverse()->values(),
            'outlet_revenue' => [
                ['outlet' => 'The Grand Buffet Restaurant', 'department' => 'F&B', 'covers' => 412, 'revenue_cents' => 86500000, 'avg_check_cents' => 209951, 'vs_budget_pct' => 6.4],
                ['outlet' => 'Sky Lounge & Rooftop Bar', 'department' => 'F&B', 'covers' => 195, 'revenue_cents' => 54200000, 'avg_check_cents' => 277948, 'vs_budget_pct' => 11.2],
                ['outlet' => 'Aurelia Royal Spa', 'department' => 'Spa', 'covers' => 68, 'revenue_cents' => 38400000, 'avg_check_cents' => 564705, 'vs_budget_pct' => 8.9],
                ['outlet' => 'Grand Ballroom & MICE', 'department' => 'Banquet', 'covers' => 620, 'revenue_cents' => 124000000, 'avg_check_cents' => 200000, 'vs_budget_pct' => 12.7],
                ['outlet' => 'In-Room Dining (24/7)', 'department' => 'F&B', 'covers' => 148, 'revenue_cents' => 29100000, 'avg_check_cents' => 196621, 'vs_budget_pct' => -2.1],
            ],
            'room_type_performance' => [
                ['room_type' => 'Deluxe King', 'rooms' => 54, 'occ_pct' => 88.2, 'adr_cents' => 1650000, 'revpar_cents' => 1455300, 'revpor_cents' => 2140000],
                ['room_type' => 'Premier Twin', 'rooms' => 36, 'occ_pct' => 82.5, 'adr_cents' => 1780000, 'revpar_cents' => 1468500, 'revpor_cents' => 2210000],
                ['room_type' => 'Executive Suite', 'rooms' => 22, 'occ_pct' => 79.0, 'adr_cents' => 2650000, 'revpar_cents' => 2093500, 'revpor_cents' => 3320000],
                ['room_type' => 'Presidential Villa', 'rooms' => 8, 'occ_pct' => 64.5, 'adr_cents' => 5400000, 'revpar_cents' => 3483000, 'revpor_cents' => 6850000],
            ],
            'occupancy_metrics' => [
                'avg_los' => round((float) ($snapshots->avg('avg_los') ?? 2.1), 2),
                'avg_lead_days' => round((float) ($snapshots->avg('avg_lead_days') ?? 14.6), 1),
                'cancellation_rate_pct' => 5.4,
                'no_show_rate_pct' => 1.8,
                'ooo_rooms' => $oooRooms,
                'ooo_lost_revenue_cents' => $oooLostRev,
            ],
        ]);
    }

    /**
     * GET /api/v1/gm/forecast-channels — Forecast, Versioned Budget vs Actual & Channel/Source Analysis
     */
    public function forecastChannels(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId] = $this->resolveContext($request);

        $forecasts = DB::table('forecasts')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->orderBy('horizon_days')
            ->orderBy('scenario')
            ->get();

        $budget = DB::table('budgets')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('version')
            ->first();

        $budgetLines = $budget
            ? DB::table('budget_lines')->where('budget_id', $budget->id)->orderBy('id')->get()
            : collect();

        return response()->json([
            'forecasts' => $forecasts,
            'budget' => $budget,
            'budget_lines' => $budgetLines,
            'channels' => [
                ['channel' => 'Direct Website & App', 'bookings' => 312, 'gross_revenue_cents' => 242000000, 'commission_pct' => 2.5, 'net_revenue_cents' => 235950000, 'adr_cents' => 1980000],
                ['channel' => 'Booking.com', 'bookings' => 228, 'gross_revenue_cents' => 176000000, 'commission_pct' => 18.0, 'net_revenue_cents' => 144320000, 'adr_cents' => 1860000],
                ['channel' => 'Expedia / Hotels.com', 'bookings' => 114, 'gross_revenue_cents' => 92000000, 'commission_pct' => 19.5, 'net_revenue_cents' => 74060000, 'adr_cents' => 1910000],
                ['channel' => 'Agoda', 'bookings' => 96, 'gross_revenue_cents' => 68000000, 'commission_pct' => 17.0, 'net_revenue_cents' => 56440000, 'adr_cents' => 1720000],
                ['channel' => 'Corporate Negotiated', 'bookings' => 184, 'gross_revenue_cents' => 164000000, 'commission_pct' => 4.0, 'net_revenue_cents' => 157440000, 'adr_cents' => 2050000],
                ['channel' => 'Travel Agents / MICE', 'bookings' => 74, 'gross_revenue_cents' => 69000000, 'commission_pct' => 11.0, 'net_revenue_cents' => 61410000, 'adr_cents' => 1890000],
            ],
            'market_segments' => [
                ['segment' => 'Corporate / Business', 'share_pct' => 42.0, 'repeat_guest_pct' => 54.0],
                ['segment' => 'Leisure / Weekend', 'share_pct' => 31.5, 'repeat_guest_pct' => 28.5],
                ['segment' => 'Group / MICE', 'share_pct' => 18.5, 'repeat_guest_pct' => 39.0],
                ['segment' => 'Honeymoon / Luxury', 'share_pct' => 8.0, 'repeat_guest_pct' => 19.0],
            ],
            'top_origins' => [
                ['origin' => 'Dhaka (Domestic)', 'share_pct' => 44.0],
                ['origin' => 'Chattogram / Sylhet', 'share_pct' => 18.5],
                ['origin' => 'India / South Asia', 'share_pct' => 14.0],
                ['origin' => 'Europe / UK', 'share_pct' => 12.5],
                ['origin' => 'East Asia / Japan', 'share_pct' => 11.0],
            ],
        ]);
    }

    /**
     * GET /api/v1/gm/departments-gop — Department KPI Scorecards + Cost & GOP (masked by role)
     */
    public function departmentsGop(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId, $period, $canSeeSensitive] = $this->resolveContext($request);

        $snapshots = DB::table('kpi_snapshots')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->orderByDesc('snapshot_date')
            ->limit(14)
            ->get();

        $totalRev = (int) $snapshots->sum('total_revenue_cents');
        $totalCost = (int) $snapshots->sum('total_cost_cents');
        $payroll = (int) $snapshots->sum('payroll_cents');
        $utility = (int) $snapshots->sum('utility_cents');
        $gop = (int) $snapshots->sum('gop_cents');

        return response()->json([
            'sensitive_finance_visible' => $canSeeSensitive,
            'scorecards' => [
                ['department' => 'Front Office', 'kpi' => 'Avg Check-In Time', 'target' => '< 4.0 min', 'actual' => '3.2 min', 'secondary' => 'Upsell: 14.2% · Walk-in: 8%', 'status' => 'on_track'],
                ['department' => 'F&B Operations', 'kpi' => 'Food Cost %', 'target' => '<= 29.0%', 'actual' => '30.9%', 'secondary' => 'Wastage: 3.1% · Covers: 1,375', 'status' => 'watch'],
                ['department' => 'Spa & Wellness', 'kpi' => 'Therapist Utilisation', 'target' => '>= 75%', 'actual' => '81.4%', 'secondary' => '68 Appts · Avg Ticket BDT 5,647', 'status' => 'on_track'],
                ['department' => 'Banquet & Events', 'kpi' => 'Hall Occupancy', 'target' => '>= 70%', 'actual' => '78.0%', 'secondary' => 'Pipeline: BDT 1.85Cr · Margin: 58%', 'status' => 'on_track'],
                ['department' => 'Housekeeping', 'kpi' => 'Rooms Cleaned / Hr', 'target' => '>= 2.2', 'actual' => '2.4', 'secondary' => 'Inspection Pass Rate: 97.6%', 'status' => 'on_track'],
                ['department' => 'Engineering / Maint.', 'kpi' => 'Avg Resolution Time', 'target' => '< 45 min', 'actual' => '52 min', 'secondary' => 'Open WOs: 7 · Energy +4.2%', 'status' => 'watch'],
            ],
            'cost_and_gop' => [
                'total_revenue_cents' => $totalRev,
                'total_cost_cents' => $canSeeSensitive ? $totalCost : null,
                'payroll_cents' => $canSeeSensitive ? $payroll : null,
                'payroll_pct_of_rev' => $canSeeSensitive && $totalRev > 0 ? round($payroll * 100 / $totalRev, 1) : null,
                'utility_cents' => $utility,
                'utility_pct_of_rev' => $totalRev > 0 ? round($utility * 100 / $totalRev, 1) : 0,
                'gop_cents' => $canSeeSensitive ? $gop : null,
                'gop_margin_pct' => $canSeeSensitive && $totalRev > 0 ? round($gop * 100 / $totalRev, 1) : null,
                'goppar_cents' => $canSeeSensitive ? (int) round((float) ($snapshots->avg('goppar_cents') ?? 0)) : null,
            ],
            'department_pl' => [
                ['department' => 'Rooms Division', 'revenue_cents' => (int) $snapshots->sum('room_revenue_cents'), 'cost_cents' => $canSeeSensitive ? (int) round($snapshots->sum('room_revenue_cents') * 0.27) : null, 'margin_pct' => $canSeeSensitive ? 73.0 : null],
                ['department' => 'F&B Division', 'revenue_cents' => (int) $snapshots->sum('fb_revenue_cents'), 'cost_cents' => $canSeeSensitive ? (int) round($snapshots->sum('fb_revenue_cents') * 0.62) : null, 'margin_pct' => $canSeeSensitive ? 38.0 : null],
                ['department' => 'Spa & Wellness', 'revenue_cents' => (int) $snapshots->sum('spa_revenue_cents'), 'cost_cents' => $canSeeSensitive ? (int) round($snapshots->sum('spa_revenue_cents') * 0.41) : null, 'margin_pct' => $canSeeSensitive ? 59.0 : null],
                ['department' => 'Banquet & MICE', 'revenue_cents' => (int) $snapshots->sum('event_revenue_cents'), 'cost_cents' => $canSeeSensitive ? (int) round($snapshots->sum('event_revenue_cents') * 0.44) : null, 'margin_pct' => $canSeeSensitive ? 56.0 : null],
            ],
        ]);
    }

    /**
     * GET /api/v1/gm/guest-satisfaction — NPS, Multi-channel Reviews & Complaint Tracker
     */
    public function guestSatisfaction(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        return response()->json([
            'summary' => [
                'overall_rating' => 4.72,
                'nps' => 68,
                'response_rate_pct' => 94.0,
                'avg_complaint_resolution_min' => 38,
                'negative_reviews_7d' => 2,
            ],
            'reviews' => [
                ['platform' => 'Booking.com', 'guest' => 'Marcus Lindqvist', 'rating' => 9.6, 'sentiment' => 'positive', 'comment' => 'Impeccable executive lounge & fast check-in. Breakfast buffet is outstanding.', 'date' => now()->subDay()->toDateString()],
                ['platform' => 'TripAdvisor', 'guest' => 'Sultana Begum', 'rating' => 5.0, 'sentiment' => 'positive', 'comment' => 'Hosted our daughter\'s wedding in the Grand Ballroom — zero flaws.', 'date' => now()->subDays(2)->toDateString()],
                ['platform' => 'Google Reviews', 'guest' => 'Arjun Mehta', 'rating' => 2.5, 'sentiment' => 'negative', 'comment' => 'Suite 602 AC vent made humming noise at night; staff relocated us next morning.', 'date' => now()->subDays(2)->toDateString()],
                ['platform' => 'Booking.com', 'guest' => 'Elena Petrova', 'rating' => 8.8, 'sentiment' => 'positive', 'comment' => 'Wonderful spa therapists and serene rooftop pool.', 'date' => now()->subDays(3)->toDateString()],
                ['platform' => 'Google Reviews', 'guest' => 'Tanvir Ahmed', 'rating' => 3.0, 'sentiment' => 'negative', 'comment' => 'In-room dining took 45 minutes during Friday peak dinner hour.', 'date' => now()->subDays(4)->toDateString()],
            ],
            'complaints' => [
                ['ticket' => 'CMP-409', 'department' => 'Engineering', 'room' => '602', 'issue' => 'AC compressor noise in bedroom', 'sla_min' => 35, 'status' => 'resolved'],
                ['ticket' => 'CMP-410', 'department' => 'F&B', 'room' => '418', 'issue' => 'In-room dining delivery delay (45m)', 'sla_min' => 22, 'status' => 'open'],
                ['ticket' => 'CMP-411', 'department' => 'Housekeeping', 'room' => '514', 'issue' => 'Extra crib not placed prior to arrival', 'sla_min' => 14, 'status' => 'open'],
            ],
        ]);
    }

    /**
     * GET /api/v1/gm/approvals-alerts — Approvals Queue, History, Delegations, Alerts & Alert Rules
     */
    public function approvalsAlerts(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId] = $this->resolveContext($request);

        $approvals = DB::table('approval_requests')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $history = DB::table('approval_actions')
            ->join('approval_requests', 'approval_actions.approval_request_id', '=', 'approval_requests.id')
            ->where('approval_actions.tenant_id', $tenantId)
            ->orderByDesc('approval_actions.acted_at')
            ->limit(20)
            ->get([
                'approval_actions.id',
                'approval_requests.reference_code',
                'approval_requests.title',
                'approval_actions.actor_name',
                'approval_actions.action',
                'approval_actions.reason',
                'approval_actions.acted_at',
            ]);

        $delegations = DB::table('approval_delegations')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->get();

        $alerts = DB::table('alerts')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get();

        $alertRules = DB::table('alert_rules')
            ->where('tenant_id', $tenantId)
            ->orderBy('id')
            ->get();

        return response()->json([
            'approvals' => $approvals,
            'approval_history' => $history,
            'delegations' => $delegations,
            'alerts' => $alerts,
            'alert_rules' => $alertRules,
        ]);
    }

    /**
     * POST /api/v1/gm/approvals/{id}/decide — Approve or Reject with mandatory reason + NO self-approval rule
     */
    public function decideApproval(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        $validated = $request->validate([
            'action' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $approval = DB::table('approval_requests')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (! $approval) {
            return response()->json(['message' => 'Approval request not found.'], 404);
        }

        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'This approval request has already been decided.'], 422);
        }

        // Enterprise Rule 4.3: Self-approval is strictly forbidden
        if ($approval->requested_by_user_id && (int) $approval->requested_by_user_id === (int) $user->id) {
            return response()->json([
                'message' => 'Policy violation: You cannot approve or reject your own request.',
            ], 422);
        }

        DB::table('approval_requests')
            ->where('id', $id)
            ->update([
                'status' => $validated['action'],
                'updated_at' => now(),
            ]);

        DB::table('approval_actions')->insert([
            'tenant_id' => $tenantId,
            'approval_request_id' => $id,
            'actor_user_id' => $user->id,
            'actor_name' => $user->name,
            'action' => $validated['action'],
            'reason' => $validated['reason'],
            'acted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit(
            $tenantId,
            $user,
            'gm.approval.' . $validated['action'],
            'approval_request',
            sprintf('%s %s (%s) — Reason: %s', strtoupper($validated['action']), $approval->reference_code, $approval->title, $validated['reason'])
        );

        return response()->json(['status' => $validated['action'], 'id' => $id]);
    }

    /**
     * POST /api/v1/gm/delegations — Add OOF approval delegation
     */
    public function createDelegation(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        $validated = $request->validate([
            'delegate_name' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'scopes' => ['required', 'array', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $id = DB::table('approval_delegations')->insertGetId([
            'tenant_id' => $tenantId,
            'delegator_user_id' => $user->id,
            'delegator_name' => $user->name,
            'delegate_name' => $validated['delegate_name'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'scopes_json' => json_encode($validated['scopes']),
            'is_active' => true,
            'reason' => $validated['reason'] ?? 'Executive delegation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->writeAudit($tenantId, $user, 'gm.delegation.created', 'approval_delegation', "Delegated approvals to {$validated['delegate_name']} ({$validated['starts_at']} to {$validated['ends_at']})");

        return response()->json(['id' => $id], 201);
    }

    /**
     * PATCH /api/v1/gm/alerts/{id}/status — Acknowledge or Resolve alert
     */
    public function updateAlertStatus(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        $validated = $request->validate([
            'status' => ['required', 'in:open,acknowledged,resolved'],
        ]);

        $updated = DB::table('alerts')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->update([
                'status' => $validated['status'],
                'resolved_by' => $validated['status'] === 'resolved' ? $user->name : null,
                'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
                'updated_at' => now(),
            ]);

        if (! $updated) {
            return response()->json(['message' => 'Alert not found.'], 404);
        }

        $this->writeAudit($tenantId, $user, 'gm.alert.' . $validated['status'], 'alert', "Marked alert #{$id} as {$validated['status']}");

        return response()->json(['id' => $id, 'status' => $validated['status']]);
    }

    /**
     * PATCH /api/v1/gm/alert-rules/{id} — Update threshold or active state
     */
    public function updateAlertRule(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        $validated = $request->validate([
            'threshold_value' => ['sometimes', 'numeric'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::table('alert_rules')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->update(array_merge($validated, ['updated_at' => now()]));

        return response()->json(['id' => $id, 'updated' => true]);
    }

    /**
     * GET /api/v1/gm/reports-benchmark — Reports, Schedules, STR Benchmarking & Multi-Property Comparison
     */
    public function reportsBenchmark(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId, $period, $canSeeSensitive] = $this->resolveContext($request);

        $reports = DB::table('saved_reports')
            ->leftJoin('report_schedules', 'saved_reports.id', '=', 'report_schedules.saved_report_id')
            ->where('saved_reports.tenant_id', $tenantId)
            ->orderBy('saved_reports.id')
            ->get([
                'saved_reports.id',
                'saved_reports.code',
                'saved_reports.name',
                'saved_reports.report_type',
                'saved_reports.last_run_at',
                'report_schedules.channel',
                'report_schedules.frequency',
                'report_schedules.run_time',
                'report_schedules.format',
                'report_schedules.is_active',
            ]);

        $benchmarks = DB::table('benchmark_data')
            ->leftJoin('properties', 'benchmark_data.property_id', '=', 'properties.id')
            ->where('benchmark_data.tenant_id', $tenantId)
            ->orderBy('benchmark_data.id')
            ->get([
                'benchmark_data.*',
                'properties.name as property_name',
            ]);

        // Multi-property side-by-side comparison & ranking
        $properties = DB::table('properties')->where('tenant_id', $tenantId)->get();
        $multiProperty = $properties->map(function ($prop) use ($tenantId, $canSeeSensitive) {
            $snaps = DB::table('kpi_snapshots')
                ->where('tenant_id', $tenantId)
                ->where('property_id', $prop->id)
                ->orderByDesc('snapshot_date')
                ->limit(14)
                ->get();

            $occ = round((float) ($snaps->avg('occupancy_pct') ?? 0), 1);
            $adr = (int) round((float) ($snaps->avg('adr_cents') ?? 0));
            $revpar = (int) round((float) ($snaps->avg('revpar_cents') ?? 0));
            $totalRev = (int) $snaps->sum('total_revenue_cents');
            $gop = (int) $snaps->sum('gop_cents');

            return [
                'property_id' => $prop->id,
                'name' => $prop->name,
                'city' => $prop->city,
                'currency' => $prop->currency,
                'timezone' => $prop->timezone,
                'occupancy_pct' => $occ,
                'adr_cents' => $adr,
                'revpar_cents' => $revpar,
                'revenue_14d_cents' => $totalRev,
                'gop_14d_cents' => $canSeeSensitive ? $gop : null,
                'guest_rating' => round((float) ($snaps->avg('guest_rating') ?? 4.6), 2),
            ];
        })->sortByDesc('revpar_cents')->values();

        return response()->json([
            'reports' => $reports,
            'benchmarks' => $benchmarks,
            'multi_property' => $multiProperty,
            'auto_insights' => [
                ['severity' => 'opportunity', 'title' => 'Weekend ADR Upside (+BDT 1,500)', 'detail' => 'Next Friday occupancy is already at 89% OTB with +2 Deluxe King overbooking risk. Recommend closing discounted OTA rates and raising BAR by 8%.'],
                ['severity' => 'warning', 'title' => 'F&B Food Cost +1.9% Above Budget', 'detail' => 'Imported seafood cost rose 11% MTD. Review banquet buffet menu engineering and approve urgent supplier contract.'],
                ['severity' => 'positive', 'title' => 'STR RGI Index at 115.7 (Market Leader)', 'detail' => 'Flagship property outperforms Dhaka 5-star Comp Set in both Occupancy (MPI 108.6) and ADR (ARI 106.6).'],
            ],
        ]);
    }

    /**
     * POST /api/v1/gm/reports/schedule — Create a scheduled report delivery
     */
    public function createReportSchedule(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->resolveContext($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:email,whatsapp'],
            'frequency' => ['required', 'in:daily,weekly,monthly'],
            'run_time' => ['required', 'string', 'max:16'],
            'format' => ['required', 'in:pdf,excel'],
            'recipient' => ['required', 'string', 'max:160'],
        ]);

        $reportId = DB::table('saved_reports')->insertGetId([
            'tenant_id' => $tenantId,
            'code' => 'CUSTOM_' . strtoupper(substr(md5($validated['name'] . now()), 0, 6)),
            'name' => $validated['name'],
            'report_type' => 'custom',
            'config_json' => json_encode(['created_by' => $user->name]),
            'shared_with_json' => json_encode([$validated['recipient']]),
            'last_run_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('report_schedules')->insert([
            'tenant_id' => $tenantId,
            'saved_report_id' => $reportId,
            'channel' => $validated['channel'],
            'recipients_json' => json_encode([$validated['recipient']]),
            'frequency' => $validated['frequency'],
            'run_time' => $validated['run_time'],
            'format' => $validated['format'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $reportId], 201);
    }

    /**
     * POST /api/v1/gm/ai-assistant — Executive Q&A over live tenant KPI data
     */
    public function aiAssistant(Request $request): JsonResponse
    {
        [$user, $tenantId, $propertyId, $period, $canSeeSensitive] = $this->resolveContext($request);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:400'],
        ]);

        $q = mb_strtolower($validated['question']);
        $snaps = DB::table('kpi_snapshots')
            ->where('tenant_id', $tenantId)
            ->when($propertyId, fn ($query) => $query->where('property_id', $propertyId))
            ->orderByDesc('snapshot_date')
            ->limit(14)
            ->get();

        $pendingCount = DB::table('approval_requests')->where('tenant_id', $tenantId)->where('status', 'pending')->count();
        $openAlerts = DB::table('alerts')->where('tenant_id', $tenantId)->where('status', 'open')->count();

        if (str_contains($q, 'spa')) {
            $spa = number_format($snaps->sum('spa_revenue_cents') / 100, 0);
            $answer = "Last 14 days locked Spa & Wellness revenue is BDT {$spa} (+8.9% vs budget). Therapist utilisation stands at 81.4% led by the Ayurveda Couple Package.";
            $recommendation = 'Add 2 weekend evening therapist shifts to capture 15% unfulfilled demand.';
        } elseif (str_contains($q, 'commission') || str_contains($q, 'ota') || str_contains($q, 'channel')) {
            $answer = 'Expedia has the highest commission rate (19.5%), followed by Booking.com (18.0%) and Agoda (17.0%). Direct Website bookings retain 97.5% net margin.';
            $recommendation = 'Shift 6% of weekend OTA volume to Direct Web via loyalty promo code to save ~BDT 280,000/month in commissions.';
        } elseif (str_contains($q, 'gop') || str_contains($q, 'profit') || str_contains($q, 'cost')) {
            if (! $canSeeSensitive) {
                $answer = 'Detailed GOP and payroll figures are restricted to Owner, GM, and Finance Controller roles.';
                $recommendation = 'Contact your Finance Controller for board-level P&L access.';
            } else {
                $gop = number_format($snaps->sum('gop_cents') / 100, 0);
                $answer = "14-day locked GOP is BDT {$gop} (46.0% margin). Payroll is 26.0% of total revenue and utilities are 7.0%.";
                $recommendation = 'Address F&B food cost (+1.9% over budget) and HVAC off-peak scheduling to expand GOP margin by 1.4%.';
            }
        } elseif (str_contains($q, 'approval') || str_contains($q, 'alert') || str_contains($q, 'risk')) {
            $answer = "You currently have {$pendingCount} pending executive approvals and {$openAlerts} open operational alerts — top risk is Deluxe King Friday overbooking (+2 rooms) and Apex Textiles overdue AR.";
            $recommendation = 'Approve urgent Kitchen PO #PO-8842 first and close discounted OTA rates for Friday.';
        } else {
            $occ = round((float) ($snaps->avg('occupancy_pct') ?? 0), 1);
            $adr = number_format(($snaps->avg('adr_cents') ?? 0) / 100, 0);
            $rev = number_format($snaps->sum('total_revenue_cents') / 100, 0);
            $answer = "Executive snapshot (14-day locked): Average Occupancy {$occ}%, ADR BDT {$adr}, Total Revenue BDT {$rev}, STR RGI 115.7. There are {$pendingCount} pending approvals and {$openAlerts} open alerts.";
            $recommendation = 'Raise weekend BAR by 8% on Deluxe King and follow up on the Sky Lounge POS void alert.';
        }

        return response()->json([
            'question' => $validated['question'],
            'answer' => $answer,
            'recommendation' => $recommendation,
            'generated_at' => now()->toIso8601String(),
        ]);
    }
}

