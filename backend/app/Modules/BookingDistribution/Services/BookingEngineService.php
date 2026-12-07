<?php

namespace App\Modules\BookingDistribution\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingEngineService
{
    public static function logAudit(int $tenantId, string $actor, ?string $role, string $action, string $targetType, ?string $targetId, string $details): void
    {
        DB::table('be_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'actor' => $actor,
            'role' => $role,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details,
            'created_at' => now()->utc(),
        ]);
    }

    public static function getAvailableCount(int $tenantId, string $roomType, string $checkIn, string $checkOut): int
    {
        $totalRooms = DB::table('rooms')
            ->where('tenant_id', $tenantId)
            ->where('type', $roomType)
            ->where('status', '!=', 'out_of_order')
            ->count();

        if ($totalRooms === 0) {
            return 0;
        }

        $booked = DB::table('reservations')
            ->where('tenant_id', $tenantId)
            ->where('room_type', $roomType)
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn)
            ->count();

        $held = (int) DB::table('room_holds')
            ->where('tenant_id', $tenantId)
            ->where('room_type', $roomType)
            ->where('status', 'active')
            ->where('expires_utc', '>', now()->utc())
            ->where('check_in_date', '<', $checkOut)
            ->where('check_out_date', '>', $checkIn)
            ->sum('rooms_count');

        return max(0, $totalRooms - $booked - $held);
    }

    public static function searchAvailability(int $tenantId, string $checkIn, string $checkOut, int $roomsRequested, ?string $promoCode = null): array
    {
        BookingEngineBootstrap::ensureInitialized($tenantId);
        $settings = DB::table('be_settings')->where('tenant_id', $tenantId)->first();

        $inDate = Carbon::parse($checkIn);
        $outDate = Carbon::parse($checkOut);
        $nights = max(1, $inDate->diffInDays($outDate));

        $promo = null;
        if ($promoCode && trim($promoCode) !== '') {
            $promo = DB::table('promo_codes')
                ->where('tenant_id', $tenantId)
                ->whereRaw('UPPER(code) = ?', [strtoupper(trim($promoCode))])
                ->where('is_active', true)
                ->first();
            if ($promo) {
                $today = now()->utc()->toDateString();
                if (($promo->valid_from && $today < $promo->valid_from) || ($promo->valid_until && $today > $promo->valid_until)) {
                    $promo = null;
                } elseif ($promo->used_count >= $promo->max_uses || $nights < $promo->min_nights) {
                    $promo = null;
                }
            }
        }

        $roomTypes = DB::table('rooms')
            ->where('tenant_id', $tenantId)
            ->select('type', DB::raw('MAX(base_rate_cents) as base_rate_cents'), DB::raw('MAX(capacity) as capacity'))
            ->groupBy('type')
            ->get();

        $taxPct = (float) ($settings->tax_pct ?? 15.0);
        $svcPct = (float) ($settings->service_charge_pct ?? 10.0);

        $results = [];
        foreach ($roomTypes as $rt) {
            $available = self::getAvailableCount($tenantId, $rt->type, $checkIn, $checkOut);
            if ($available < $roomsRequested) {
                continue;
            }

            $baseRate = (int) $rt->base_rate_cents;
            $plans = [
                [
                    'code' => 'BAR',
                    'name' => 'Best Available Rate (Flexible)',
                    'nightly_cents' => $baseRate,
                    'refundable' => true,
                    'cancellation_policy' => 'Free cancellation up to 24 hours before check-in.',
                    'perks' => ['Free Wi-Fi', 'Late Check-out (subject to availability)'],
                ],
                [
                    'code' => 'BB',
                    'name' => 'Bed & Breakfast Direct',
                    'nightly_cents' => $baseRate + 150000,
                    'refundable' => true,
                    'cancellation_policy' => 'Free cancellation up to 24 hours before check-in.',
                    'perks' => ['Complimentary Buffet Breakfast', 'Welcome Drink'],
                ],
                [
                    'code' => 'NONREF',
                    'name' => 'Advance Saver (Non-Refundable)',
                    'nightly_cents' => (int) round($baseRate * 0.85),
                    'refundable' => false,
                    'cancellation_policy' => 'Non-refundable. 100% charged at booking.',
                    'perks' => ['15% Instant Savings'],
                ],
            ];

            $pricedPlans = [];
            foreach ($plans as $plan) {
                $subtotal = $plan['nightly_cents'] * $nights * $roomsRequested;
                $discount = 0;
                if ($promo) {
                    if ($promo->discount_type === 'percent') {
                        $discount = (int) round($subtotal * ((int) $promo->discount_value / 100));
                    } elseif ($promo->discount_type === 'fixed_cents') {
                        $discount = min($subtotal, (int) $promo->discount_value);
                    }
                }
                $afterDiscount = max(0, $subtotal - $discount);
                $svc = (int) round($afterDiscount * ($svcPct / 100));
                $tax = (int) round(($afterDiscount + $svc) * ($taxPct / 100));
                $total = $afterDiscount + $svc + $tax;

                $pricedPlans[] = array_merge($plan, [
                    'subtotal_cents' => $subtotal,
                    'discount_cents' => $discount,
                    'service_charge_cents' => $svc,
                    'tax_cents' => $tax,
                    'total_cents' => $total,
                ]);
            }

            $results[] = [
                'room_type' => $rt->type,
                'capacity' => (int) $rt->capacity,
                'available_rooms' => $available,
                'scarcity_badge' => $available <= 2 ? "Only {$available} room(s) left!" : null,
                'rate_plans' => $pricedPlans,
            ];
        }

        return [
            'settings' => $settings,
            'nights' => $nights,
            'promo_applied' => $promo ? $promo->code : null,
            'rooms' => $results,
            'addons' => DB::table('be_addons')->where('tenant_id', $tenantId)->where('is_active', true)->get(),
        ];
    }

    public static function createHold(int $tenantId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $data) {
            // Lock rooms & active holds for concurrency-safe availability check
            DB::table('rooms')
                ->where('tenant_id', $tenantId)
                ->where('type', $data['room_type'])
                ->lockForUpdate()
                ->get();

            DB::table('room_holds')
                ->where('tenant_id', $tenantId)
                ->where('room_type', $data['room_type'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            $available = self::getAvailableCount($tenantId, $data['room_type'], $data['check_in_date'], $data['check_out_date']);
            $requested = (int) ($data['rooms_count'] ?? 1);

            if ($available < $requested) {
                throw ValidationException::withMessages([
                    'room_type' => ["Sorry, only {$available} {$data['room_type']} room(s) remain for the selected dates."],
                ]);
            }

            $settings = DB::table('be_settings')->where('tenant_id', $tenantId)->first();
            $holdMinutes = (int) ($settings->hold_minutes ?? 10);
            $nowUtc = now()->utc();
            $expiresUtc = $nowUtc->copy()->addMinutes($holdMinutes);
            $token = 'HLD-' . strtoupper(Str::random(10));

            DB::table('room_holds')->insert([
                'tenant_id' => $tenantId,
                'hold_token' => $token,
                'room_type' => $data['room_type'],
                'rate_plan_code' => $data['rate_plan_code'],
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'rooms_count' => $requested,
                'expires_utc' => $expiresUtc,
                'status' => 'active',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            return [
                'hold_token' => $token,
                'expires_utc' => $expiresUtc->toIso8601String(),
                'hold_minutes' => $holdMinutes,
            ];
        });
    }

    public static function checkoutBooking(int $tenantId, array $data): array
    {
        return DB::transaction(function () use ($tenantId, $data) {
            $idempotencyKey = (string) $data['idempotency_key'];

            // Idempotency guard: prevent double charges or duplicate bookings
            $existingPayment = DB::table('be_payments')
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingPayment) {
                $existingBooking = DB::table('be_bookings')->where('id', $existingPayment->be_booking_id)->first();
                return [
                    'idempotent_replay' => true,
                    'booking' => $existingBooking,
                    'payment' => $existingPayment,
                ];
            }

            $hold = DB::table('room_holds')
                ->where('tenant_id', $tenantId)
                ->where('hold_token', $data['hold_token'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (!$hold || Carbon::parse($hold->expires_utc)->isPast()) {
                throw ValidationException::withMessages([
                    'hold_token' => ['Your 10-minute room hold has expired. Please search again to lock availability.'],
                ]);
            }

            $search = self::searchAvailability($tenantId, $hold->check_in_date, $hold->check_out_date, $hold->rooms_count, $data['promo_code'] ?? null);
            $roomRow = collect($search['rooms'])->firstWhere('room_type', $hold->room_type);
            $planRow = $roomRow ? collect($roomRow['rate_plans'])->firstWhere('code', $hold->rate_plan_code) : null;

            if (!$planRow) {
                throw ValidationException::withMessages(['rate_plan_code' => ['Selected rate plan is no longer available.']]);
            }

            $addonIds = $data['addon_ids'] ?? [];
            $selectedAddons = DB::table('be_addons')->where('tenant_id', $tenantId)->whereIn('id', $addonIds)->get();
            $addonsCents = 0;
            foreach ($selectedAddons as $addon) {
                $mult = $addon->per_unit === 'night' ? $search['nights'] : ($addon->per_unit === 'person' ? (int) ($data['adults'] ?? 2) : 1);
                $addonsCents += ((int) $addon->price_cents) * $mult;
            }

            $settings = $search['settings'];
            $taxPct = (float) ($settings->tax_pct ?? 15.0);
            $svcPct = (float) ($settings->service_charge_pct ?? 10.0);

            $afterDiscount = max(0, $planRow['subtotal_cents'] - $planRow['discount_cents']) + $addonsCents;
            $svcCents = (int) round($afterDiscount * ($svcPct / 100));
            $taxCents = (int) round(($afterDiscount + $svcCents) * ($taxPct / 100));
            $totalCents = $afterDiscount + $svcCents + $taxCents;

            $nowUtc = now()->utc();
            $confNo = 'GH-' . strtoupper(Str::random(6));
            $paymentMode = (string) ($data['payment_mode'] ?? 'full');
            $gateway = (string) ($data['gateway'] ?? 'sslcommerz');

            $chargeCents = $paymentMode === 'deposit' ? (int) round($totalCents * 0.30) : ($paymentMode === 'pay_at_hotel' ? 0 : $totalCents);

            $bookingId = DB::table('be_bookings')->insertGetId([
                'tenant_id' => $tenantId,
                'confirmation_no' => $confNo,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $data['guest_phone'],
                'room_type' => $hold->room_type,
                'rate_plan_code' => $hold->rate_plan_code,
                'check_in_date' => $hold->check_in_date,
                'check_out_date' => $hold->check_out_date,
                'nights' => $search['nights'],
                'rooms_count' => $hold->rooms_count,
                'adults' => (int) ($data['adults'] ?? 2),
                'children' => (int) ($data['children'] ?? 0),
                'subtotal_cents' => $planRow['subtotal_cents'],
                'discount_cents' => $planRow['discount_cents'],
                'addons_cents' => $addonsCents,
                'tax_cents' => $taxCents,
                'service_charge_cents' => $svcCents,
                'total_cents' => $totalCents,
                'currency' => $settings->currency ?? 'BDT',
                'promo_code' => $search['promo_applied'],
                'payment_mode' => $paymentMode,
                'payment_status' => $paymentMode === 'pay_at_hotel' ? 'pending' : 'pending',
                'policy_snapshot_json' => json_encode([
                    'refundable' => $planRow['refundable'],
                    'cancellation_policy' => $planRow['cancellation_policy'],
                    'tax_pct' => $taxPct,
                    'service_charge_pct' => $svcPct,
                ]),
                'addons_json' => json_encode($selectedAddons),
                'status' => $paymentMode === 'pay_at_hotel' ? 'confirmed' : 'pending_payment',
                'special_requests' => $data['special_requests'] ?? null,
                'utm_source' => $data['utm_source'] ?? 'direct',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            $paymentId = DB::table('be_payments')->insertGetId([
                'tenant_id' => $tenantId,
                'be_booking_id' => $bookingId,
                'idempotency_key' => $idempotencyKey,
                'gateway' => $gateway,
                'gateway_token' => 'TOK-' . strtoupper(Str::random(12)), // PCI-DSS tokenized ref only
                'amount_cents' => $chargeCents,
                'currency' => $settings->currency ?? 'BDT',
                'status' => $paymentMode === 'pay_at_hotel' ? 'succeeded' : 'initiated',
                'processed_utc' => $paymentMode === 'pay_at_hotel' ? $nowUtc : null,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            if ($search['promo_applied']) {
                DB::table('promo_codes')
                    ->where('tenant_id', $tenantId)
                    ->where('code', $search['promo_applied'])
                    ->increment('used_count');
            }

            if ($paymentMode === 'pay_at_hotel') {
                self::confirmIntoPms($tenantId, $bookingId, $hold->id);
            }

            return [
                'idempotent_replay' => false,
                'booking' => DB::table('be_bookings')->where('id', $bookingId)->first(),
                'payment' => DB::table('be_payments')->where('id', $paymentId)->first(),
            ];
        });
    }

    public static function processPaymentWebhook(int $tenantId, string $idempotencyKey, string $status, array $rawPayload): array
    {
        return DB::transaction(function () use ($tenantId, $idempotencyKey, $status, $rawPayload) {
            $payment = DB::table('be_payments')
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                throw ValidationException::withMessages(['idempotency_key' => ['Payment transaction not found.']]);
            }

            if ($payment->status === 'succeeded') {
                $booking = DB::table('be_bookings')->where('id', $payment->be_booking_id)->first();
                return ['already_processed' => true, 'booking' => $booking];
            }

            $nowUtc = now()->utc();
            DB::table('be_payments')->where('id', $payment->id)->update([
                'status' => $status,
                'webhook_payload' => json_encode($rawPayload),
                'processed_utc' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);

            if ($status === 'succeeded') {
                DB::table('be_bookings')->where('id', $payment->be_booking_id)->update([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                    'updated_at' => $nowUtc,
                ]);
                self::confirmIntoPms($tenantId, $payment->be_booking_id, null);
                DB::table('be_analytics_events')->insert([
                    'tenant_id' => $tenantId,
                    'event_type' => 'booking_confirmed',
                    'device_type' => 'web',
                    'created_at' => $nowUtc,
                ]);
            } else {
                DB::table('be_bookings')->where('id', $payment->be_booking_id)->update([
                    'payment_status' => 'failed',
                    'updated_at' => $nowUtc,
                ]);
            }

            return [
                'already_processed' => false,
                'booking' => DB::table('be_bookings')->where('id', $payment->be_booking_id)->first(),
            ];
        });
    }

    private static function confirmIntoPms(int $tenantId, int $beBookingId, ?int $holdId): void
    {
        $booking = DB::table('be_bookings')->where('id', $beBookingId)->first();
        if (!$booking || $booking->reservation_id) {
            return;
        }

        $nowUtc = now()->utc();

        if ($holdId) {
            DB::table('room_holds')->where('id', $holdId)->update(['status' => 'converted', 'updated_at' => $nowUtc]);
        } else {
            DB::table('room_holds')
                ->where('tenant_id', $tenantId)
                ->where('room_type', $booking->room_type)
                ->where('check_in_date', $booking->check_in_date)
                ->where('status', 'active')
                ->limit(1)
                ->update(['status' => 'converted', 'updated_at' => $nowUtc]);
        }

        $guest = DB::table('guests')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($booking) {
                $q->where('email', $booking->guest_email)->orWhere('phone', $booking->guest_phone);
            })
            ->first();

        $guestId = $guest ? $guest->id : DB::table('guests')->insertGetId([
            'tenant_id' => $tenantId,
            'full_name' => $booking->guest_name,
            'email' => $booking->guest_email,
            'phone' => $booking->guest_phone,
            'marketing_consent' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        $reservationId = DB::table('reservations')->insertGetId([
            'tenant_id' => $tenantId,
            'guest_id' => $guestId,
            'confirmation_no' => $booking->confirmation_no,
            'room_type' => $booking->room_type,
            'rate_plan_code' => $booking->rate_plan_code,
            'check_in_date' => $booking->check_in_date,
            'check_out_date' => $booking->check_out_date,
            'adults' => $booking->adults,
            'children' => $booking->children,
            'nightly_rate_cents' => (int) round($booking->subtotal_cents / max(1, $booking->nights)),
            'tax_cents' => $booking->tax_cents + $booking->service_charge_cents,
            'total_cents' => $booking->total_cents,
            'deposit_required_cents' => $booking->total_cents,
            'deposit_paid_cents' => $booking->payment_status === 'paid' ? $booking->total_cents : 0,
            'source' => 'Direct Web',
            'status' => 'confirmed',
            'special_requests' => $booking->special_requests,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        DB::table('be_bookings')->where('id', $beBookingId)->update([
            'reservation_id' => $reservationId,
            'updated_at' => $nowUtc,
        ]);

        self::logAudit($tenantId, $booking->guest_name, 'guest', 'booking_confirmed', 'be_booking', (string) $beBookingId, "Confirmed {$booking->confirmation_no} -> PMS Reservation #{$reservationId}");
    }

    public static function cancelBooking(int $tenantId, string $confirmationNo, string $actor = 'Guest'): array
    {
        $booking = DB::table('be_bookings')
            ->where('tenant_id', $tenantId)
            ->where('confirmation_no', $confirmationNo)
            ->first();

        if (!$booking) {
            throw ValidationException::withMessages(['confirmation_no' => ['Booking not found.']]);
        }

        $policy = json_decode((string) $booking->policy_snapshot_json, true) ?: ['refundable' => true];
        $hoursUntilCheckIn = now()->utc()->diffInHours(Carbon::parse($booking->check_in_date), false);
        $refundCents = ($policy['refundable'] ?? false) && $hoursUntilCheckIn >= 24 && $booking->payment_status === 'paid'
            ? (int) $booking->total_cents
            : 0;

        $nowUtc = now()->utc();
        DB::table('be_bookings')->where('id', $booking->id)->update([
            'status' => 'cancelled',
            'cancellation_refund_cents' => $refundCents,
            'payment_status' => $refundCents > 0 ? 'refunded' : $booking->payment_status,
            'updated_at' => $nowUtc,
        ]);

        if ($booking->reservation_id) {
            DB::table('reservations')->where('id', $booking->reservation_id)->update([
                'status' => 'cancelled',
                'updated_at' => $nowUtc,
            ]);
        }

        self::logAudit($tenantId, $actor, 'guest', 'booking_cancelled', 'be_booking', (string) $booking->id, "Cancelled {$confirmationNo}; auto-refund=" . ($refundCents / 100));

        return [
            'confirmation_no' => $confirmationNo,
            'status' => 'cancelled',
            'refund_cents' => $refundCents,
        ];
    }
}

