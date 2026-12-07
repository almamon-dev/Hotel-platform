<?php

namespace App\Modules\BookingDistribution\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\BookingDistribution\Services\BookingEngineBootstrap;
use App\Modules\BookingDistribution\Services\BookingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingEngineController extends Controller
{
    private function tenantId(Request $request): int
    {
        $tid = (int) ($request->user()?->tenant_id ?? $request->input('tenant_id', 1));
        BookingEngineBootstrap::ensureInitialized($tid);
        return $tid;
    }

    // --- PUBLIC GUEST ENDPOINTS ---
    public function publicSearch(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'rooms' => 'nullable|integer|min:1|max:10',
            'promo_code' => 'nullable|string|max:40',
        ]);

        DB::table('be_analytics_events')->insert([
            'tenant_id' => $tid,
            'event_type' => 'search',
            'device_type' => 'web',
            'created_at' => now()->utc(),
        ]);

        return response()->json(BookingEngineService::searchAvailability(
            $tid,
            $data['check_in'],
            $data['check_out'],
            (int) ($data['rooms'] ?? 1),
            $data['promo_code'] ?? null
        ));
    }

    public function publicHold(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'room_type' => 'required|string|max:80',
            'rate_plan_code' => 'required|string|max:32',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'rooms_count' => 'nullable|integer|min:1|max:10',
        ]);

        return response()->json(BookingEngineService::createHold($tid, $data), 201);
    }

    public function publicCheckout(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'hold_token' => 'required|string|max:60',
            'idempotency_key' => 'required|string|max:100',
            'guest_name' => 'required|string|max:140',
            'guest_email' => 'required|email|max:140',
            'guest_phone' => 'required|string|max:40',
            'adults' => 'nullable|integer|min:1|max:20',
            'children' => 'nullable|integer|min:0|max:20',
            'promo_code' => 'nullable|string|max:40',
            'addon_ids' => 'nullable|array',
            'payment_mode' => 'required|in:full,deposit,pay_at_hotel',
            'gateway' => 'required|in:sslcommerz,bkash,nagad,visa_mc,pay_at_hotel',
            'special_requests' => 'nullable|string|max:500',
            'consent_accepted' => 'required|accepted',
        ]);

        return response()->json(BookingEngineService::checkoutBooking($tid, $data), 201);
    }

    public function publicWebhook(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'idempotency_key' => 'required|string|max:100',
            'status' => 'required|in:succeeded,failed',
        ]);

        return response()->json(BookingEngineService::processPaymentWebhook(
            $tid,
            $data['idempotency_key'],
            $data['status'],
            $request->all()
        ));
    }

    public function publicLookup(Request $request, string $confirmationNo): JsonResponse
    {
        $tid = $this->tenantId($request);
        $booking = DB::table('be_bookings')
            ->where('tenant_id', $tid)
            ->where('confirmation_no', $confirmationNo)
            ->first();

        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        return response()->json(['booking' => $booking]);
    }

    public function publicCancel(Request $request, string $confirmationNo): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json(BookingEngineService::cancelBooking($tid, $confirmationNo));
    }

    // --- ADMIN ENDPOINTS ---
    public function adminOverview(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $settings = DB::table('be_settings')->where('tenant_id', $tid)->first();
        $otaCommPct = (float) ($settings->ota_commission_pct ?? 18.0);

        $confirmedBookings = DB::table('be_bookings')->where('tenant_id', $tid)->where('status', 'confirmed')->get();
        $directRevenueCents = (int) $confirmedBookings->sum('total_cents');
        $commissionSavedCents = (int) round($directRevenueCents * ($otaCommPct / 100));
        $totalNights = max(1, (int) $confirmedBookings->sum('nights'));
        $adrCents = $confirmedBookings->count() > 0 ? (int) round($directRevenueCents / $totalNights) : 0;

        $searches = DB::table('be_analytics_events')->where('tenant_id', $tid)->where('event_type', 'search')->count();
        $abandoned = DB::table('be_analytics_events')->where('tenant_id', $tid)->where('event_type', 'abandoned_cart')->count();
        $conversionPct = $searches > 0 ? round(($confirmedBookings->count() / $searches) * 100, 1) : 0;

        $promos = DB::table('promo_codes')->where('tenant_id', $tid)->get();
        $payments = DB::table('be_payments')->where('tenant_id', $tid)->orderByDesc('id')->limit(10)->get();

        return response()->json([
            'kpis' => [
                'confirmed_count' => $confirmedBookings->count(),
                'direct_revenue_cents' => $directRevenueCents,
                'commission_saved_cents' => $commissionSavedCents,
                'adr_cents' => $adrCents,
                'searches' => $searches,
                'abandoned_carts' => $abandoned,
                'conversion_pct' => $conversionPct,
                'active_holds' => DB::table('room_holds')->where('tenant_id', $tid)->where('status', 'active')->where('expires_utc', '>', now()->utc())->count(),
            ],
            'promos' => $promos,
            'recent_payments' => $payments,
            'settings' => $settings,
        ]);
    }

    public function adminSaveConfig(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'hotel_name' => 'required|string|max:160',
            'tagline' => 'nullable|string|max:240',
            'primary_color' => 'required|string|max:20',
            'custom_domain' => 'required|string|max:120',
            'same_day_cutoff_utc' => 'required|string|max:10',
            'tax_pct' => 'required|numeric|min:0|max:50',
            'service_charge_pct' => 'required|numeric|min:0|max:30',
            'is_maintenance_mode' => 'boolean',
        ]);

        DB::table('be_settings')->where('tenant_id', $tid)->update(array_merge($data, ['updated_at' => now()->utc()]));
        BookingEngineService::logAudit($tid, $request->user()?->name ?? 'Admin', $request->user()?->role, 'config_updated', 'be_settings', (string) $tid, "Updated domain {$data['custom_domain']} & branding");

        return response()->json(['status' => 'saved']);
    }

    public function adminOffers(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'promos' => DB::table('promo_codes')->where('tenant_id', $tid)->orderByDesc('id')->get(),
            'addons' => DB::table('be_addons')->where('tenant_id', $tid)->orderBy('id')->get(),
        ]);
    }

    public function adminCreatePromo(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        $data = $request->validate([
            'code' => 'required|string|max:40',
            'discount_type' => 'required|in:percent,fixed_cents',
            'discount_value' => 'required|integer|min:1',
            'min_nights' => 'required|integer|min:1',
            'max_uses' => 'required|integer|min:1',
        ]);

        $nowUtc = now()->utc();
        $id = DB::table('promo_codes')->insertGetId([
            'tenant_id' => $tid,
            'code' => strtoupper(trim($data['code'])),
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_nights' => $data['min_nights'],
            'max_uses' => $data['max_uses'],
            'used_count' => 0,
            'valid_from' => $nowUtc->toDateString(),
            'valid_until' => $nowUtc->copy()->addDays(90)->toDateString(),
            'is_active' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        BookingEngineService::logAudit($tid, $request->user()?->name ?? 'Admin', $request->user()?->role, 'promo_created', 'promo_code', (string) $id, "Created promo {$data['code']}");
        return response()->json(['id' => $id], 201);
    }

    public function adminBookings(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'bookings' => DB::table('be_bookings')->where('tenant_id', $tid)->orderByDesc('id')->get(),
            'payments' => DB::table('be_payments')->where('tenant_id', $tid)->orderByDesc('id')->get(),
        ]);
    }

    public function adminAudit(Request $request): JsonResponse
    {
        $tid = $this->tenantId($request);
        return response()->json([
            'audit_logs' => DB::table('be_audit_logs')->where('tenant_id', $tid)->orderByDesc('created_at')->limit(50)->get(),
        ]);
    }
}

