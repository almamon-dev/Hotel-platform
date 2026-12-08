"use client";

import { useState } from "react";
import { API_URL } from "@/services/auth.service";

interface RatePlan {
  code: string;
  name: string;
  nightly_cents: number;
  refundable: boolean;
  cancellation_policy: string;
  perks: string[];
  subtotal_cents: number;
  discount_cents: number;
  service_charge_cents: number;
  tax_cents: number;
  total_cents: number;
}

interface AvailableRoom {
  room_type: string;
  capacity: number;
  available_rooms: number;
  scarcity_badge: string | null;
  rate_plans: RatePlan[];
}

interface AddonItem {
  id: number;
  code: string;
  name: string;
  category: string;
  price_cents: number;
  per_unit: string;
}

interface ConfirmedBooking {
  confirmation_no: string;
  guest_name: string;
  room_type: string;
  rate_plan_code: string;
  check_in_date: string;
  check_out_date: string;
  total_cents: number;
  status: string;
  payment_status: string;
  cancellation_refund_cents?: number;
}

export default function PublicBookingPage() {
  const today = new Date();
  const tmr = new Date(today.getTime() + 86400000);
  const dayAfter = new Date(today.getTime() + 2 * 86400000);

  const [lang, setLang] = useState<"en" | "bn">("en");
  const [currency, setCurrency] = useState<"BDT" | "USD">("BDT");
  const [checkIn, setCheckIn] = useState(tmr.toISOString().slice(0, 10));
  const [checkOut, setCheckOut] = useState(dayAfter.toISOString().slice(0, 10));
  const [adults, setAdults] = useState(2);
  const [children, setChildren] = useState(0);
  const [roomsCount, setRoomsCount] = useState(1);
  const [promoCode, setPromoCode] = useState("");

  const [step, setStep] = useState<"search" | "checkout" | "confirmed" | "manage">("search");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const [hotelName, setHotelName] = useState("Grand Horizon Hotel & Resort");
  const [nights, setNights] = useState(1);
  const [promoApplied, setPromoApplied] = useState<string | null>(null);
  const [rooms, setRooms] = useState<AvailableRoom[]>([]);
  const [addons, setAddons] = useState<AddonItem[]>([]);

  const [selectedRoom, setSelectedRoom] = useState<AvailableRoom | null>(null);
  const [selectedPlan, setSelectedPlan] = useState<RatePlan | null>(null);
  const [holdToken, setHoldToken] = useState<string | null>(null);
  const [holdExpires, setHoldExpires] = useState<string | null>(null);
  const [selectedAddonIds, setSelectedAddonIds] = useState<number[]>([]);

  const [guestName, setGuestName] = useState("");
  const [guestEmail, setGuestEmail] = useState("");
  const [guestPhone, setGuestPhone] = useState("");
  const [specialRequests, setSpecialRequests] = useState("");
  const [paymentMode, setPaymentMode] = useState<"full" | "deposit" | "pay_at_hotel">("full");
  const [gateway, setGateway] = useState<"sslcommerz" | "bkash" | "nagad" | "visa_mc" | "pay_at_hotel">("sslcommerz");
  const [consent, setConsent] = useState(true);

  const [confirmed, setConfirmed] = useState<ConfirmedBooking | null>(null);
  const [lookupCode, setLookupCode] = useState("");

  const fmt = (cents: number) => {
    if (currency === "USD") {
      return `$${(cents / 100 / 120).toFixed(2)}`;
    }
    return `৳${Math.round(cents / 100).toLocaleString()}`;
  };

  const handleSearch = async (e?: React.FormEvent) => {
    if (e) e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const qs = new URLSearchParams({
        check_in: checkIn,
        check_out: checkOut,
        rooms: String(roomsCount),
        promo_code: promoCode,
      });
      const res = await fetch(`${API_URL}/api/v1/public/booking-engine/search?${qs.toString()}`);
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || "Search failed");
      setHotelName(data.settings?.hotel_name ?? "Grand Horizon Hotel & Resort");
      setNights(data.nights ?? 1);
      setPromoApplied(data.promo_applied ?? null);
      setRooms(data.rooms ?? []);
      setAddons(data.addons ?? []);
      setStep("search");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load availability");
    } finally {
      setLoading(false);
    }
  };

  const handleSelectPlan = async (room: AvailableRoom, plan: RatePlan) => {
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`${API_URL}/api/v1/public/booking-engine/hold`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          room_type: room.room_type,
          rate_plan_code: plan.code,
          check_in_date: checkIn,
          check_out_date: checkOut,
          rooms_count: roomsCount,
        }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || "Could not lock room");
      setSelectedRoom(room);
      setSelectedPlan(plan);
      setHoldToken(data.hold_token);
      setHoldExpires(data.expires_utc);
      setStep("checkout");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Room hold failed");
    } finally {
      setLoading(false);
    }
  };

  const toggleAddon = (id: number) => {
    setSelectedAddonIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
  };

  const handleCheckout = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!holdToken) return;
    setLoading(true);
    setError(null);
    try {
      const idempKey = `IDEMP-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
      const res = await fetch(`${API_URL}/api/v1/public/booking-engine/checkout`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          hold_token: holdToken,
          idempotency_key: idempKey,
          guest_name: guestName,
          guest_email: guestEmail,
          guest_phone: guestPhone,
          adults,
          children,
          promo_code: promoApplied,
          addon_ids: selectedAddonIds,
          payment_mode: paymentMode,
          gateway: paymentMode === "pay_at_hotel" ? "pay_at_hotel" : gateway,
          special_requests: specialRequests,
          consent_accepted: consent,
        }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || "Checkout failed");

      let finalBooking = data.booking;
      if (paymentMode !== "pay_at_hotel") {
        // Simulate verified gateway webhook confirmation
        const wh = await fetch(`${API_URL}/api/v1/public/booking-engine/webhook`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ idempotency_key: idempKey, status: "succeeded" }),
        });
        const whData = await wh.json();
        if (wh.ok && whData.booking) {
          finalBooking = whData.booking;
        }
      }

      setConfirmed(finalBooking);
      setStep("confirmed");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Payment or checkout failed");
    } finally {
      setLoading(false);
    }
  };

  const handleLookup = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`${API_URL}/api/v1/public/booking-engine/booking/${encodeURIComponent(lookupCode.trim())}`);
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || "Booking not found");
      setConfirmed(data.booking);
      setStep("confirmed");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Lookup failed");
    } finally {
      setLoading(false);
    }
  };

  const handleCancelBooking = async () => {
    if (!confirmed) return;
    setLoading(true);
    try {
      const res = await fetch(`${API_URL}/api/v1/public/booking-engine/booking/${confirmed.confirmation_no}/cancel`, {
        method: "POST",
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || "Cancel failed");
      setConfirmed({ ...confirmed, status: "cancelled", cancellation_refund_cents: data.refund_cents });
    } catch (err) {
      setError(err instanceof Error ? err.message : "Cancellation failed");
    } finally {
      setLoading(false);
    }
  };

  const downloadIcs = () => {
    if (!confirmed) return;
    const ics = [
      "BEGIN:VCALENDAR",
      "VERSION:2.0",
      "BEGIN:VEVENT",
      `SUMMARY:Hotel Stay - ${hotelName} (${confirmed.confirmation_no})`,
      `DTSTART;VALUE=DATE:${confirmed.check_in_date.replace(/-/g, "")}`,
      `DTEND;VALUE=DATE:${confirmed.check_out_date.replace(/-/g, "")}`,
      `DESCRIPTION:Room ${confirmed.room_type} (${confirmed.rate_plan_code})`,
      "END:VEVENT",
      "END:VCALENDAR",
    ].join("\r\n");
    const blob = new Blob([ics], { type: "text/calendar" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `${confirmed.confirmation_no}.ics`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <div className="min-h-screen bg-slate-50 text-slate-900">
      <header className="bg-slate-900 text-white px-6 py-4 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-xl font-bold">{hotelName}</h1>
          <p className="text-xs text-slate-300">
            {lang === "bn" ? "সরাসরি বুকিং — সেরা দামের নিশ্চয়তা ও ফ্রি ব্রেকফাস্ট" : "Direct Booking Engine · Best Price Guaranteed · Zero OTA Commission"}
          </p>
        </div>
        <div className="flex items-center gap-2 text-xs">
          <button onClick={() => setStep("manage")} className="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700">
            {lang === "bn" ? "বুকিং খুঁজুন" : "Manage Booking"}
          </button>
          <button onClick={() => setLang(lang === "en" ? "bn" : "en")} className="px-3 py-1.5 rounded bg-slate-800">
            {lang === "en" ? "বাংলা" : "English"}
          </button>
          <button onClick={() => setCurrency(currency === "BDT" ? "USD" : "BDT")} className="px-3 py-1.5 rounded bg-slate-800">
            {currency}
          </button>
        </div>
      </header>

      <main className="max-w-7xl 2xl:max-w-[1600px] mx-auto p-4 sm:p-6 lg:px-8 space-y-6">
        {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{error}</div>}

        {step === "manage" && (
          <div className="rounded-[3px] border bg-white p-6 space-y-4">
            <h2 className="text-lg font-semibold">Manage Your Direct Booking</h2>
            <form onSubmit={handleLookup} className="flex gap-3">
              <input value={lookupCode} onChange={(e) => setLookupCode(e.target.value)} placeholder="Confirmation No (e.g. GH-XXXXXX)" required className="border rounded px-3 py-2 text-sm flex-1" />
              <button type="submit" className="px-4 py-2 rounded bg-slate-900 text-white text-sm font-medium">Find Booking</button>
              <button type="button" onClick={() => setStep("search")} className="px-4 py-2 rounded border text-sm">Back to Search</button>
            </form>
          </div>
        )}

        {step === "search" && (
          <>
            <form onSubmit={handleSearch} className="rounded-[3px] border bg-white p-4 grid grid-cols-2 md:grid-cols-6 gap-3 items-end shadow-sm">
              <div>
                <label className="block text-xs text-slate-500 mb-1">{lang === "bn" ? "চেক-ইন" : "Check-in"}</label>
                <input type="date" value={checkIn} onChange={(e) => setCheckIn(e.target.value)} required className="w-full border rounded px-2.5 py-2 text-sm" />
              </div>
              <div>
                <label className="block text-xs text-slate-500 mb-1">{lang === "bn" ? "চেক-আউট" : "Check-out"}</label>
                <input type="date" value={checkOut} onChange={(e) => setCheckOut(e.target.value)} required className="w-full border rounded px-2.5 py-2 text-sm" />
              </div>
              <div>
                <label className="block text-xs text-slate-500 mb-1">Adults / Child</label>
                <div className="flex gap-1">
                  <input type="number" min={1} max={10} value={adults} onChange={(e) => setAdults(Number(e.target.value))} className="w-1/2 border rounded px-2 py-2 text-sm" />
                  <input type="number" min={0} max={10} value={children} onChange={(e) => setChildren(Number(e.target.value))} className="w-1/2 border rounded px-2 py-2 text-sm" />
                </div>
              </div>
              <div>
                <label className="block text-xs text-slate-500 mb-1">Rooms</label>
                <input type="number" min={1} max={5} value={roomsCount} onChange={(e) => setRoomsCount(Number(e.target.value))} className="w-full border rounded px-2.5 py-2 text-sm" />
              </div>
              <div>
                <label className="block text-xs text-slate-500 mb-1">Promo Code</label>
                <input value={promoCode} onChange={(e) => setPromoCode(e.target.value)} placeholder="DIRECT10" className="w-full border rounded px-2.5 py-2 text-sm" />
              </div>
              <button type="submit" disabled={loading} className="rounded bg-slate-900 text-white py-2.5 px-4 text-sm font-semibold">
                {loading ? "Searching..." : lang === "bn" ? "রুম খুঁজুন" : "Check Availability"}
              </button>
            </form>

            {promoApplied && (
              <div className="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-2 text-sm text-emerald-800">
                Promo code <strong>{promoApplied}</strong> applied!
              </div>
            )}

            <div className="space-y-4">
              {rooms.map((room) => (
                <div key={room.room_type} className="rounded-[3px] border bg-white p-5 space-y-4 shadow-sm">
                  <div className="flex items-center justify-between">
                    <div>
                      <h3 className="text-lg font-bold">{room.room_type}</h3>
                      <p className="text-xs text-slate-500">Max {room.capacity} Guests · {room.available_rooms} room(s) available for {nights} night(s)</p>
                    </div>
                    {room.scarcity_badge && (
                      <span className="px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">{room.scarcity_badge}</span>
                    )}
                  </div>
                  <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                    {room.rate_plans.map((plan) => (
                      <div key={plan.code} className="rounded-lg border p-3.5 flex flex-col justify-between space-y-3">
                        <div>
                          <div className="font-semibold text-sm">{plan.name}</div>
                          <div className="text-xs text-slate-500 mt-1">{plan.cancellation_policy}</div>
                          <ul className="mt-2 text-xs text-emerald-700 space-y-0.5">
                            {plan.perks.map((p) => <li key={p}>• {p}</li>)}
                          </ul>
                        </div>
                        <div className="pt-2 border-t space-y-1">
                          <div className="text-xs text-slate-500">Base: {fmt(plan.subtotal_cents)}{plan.discount_cents > 0 ? ` − ${fmt(plan.discount_cents)}` : ""}</div>
                          <div className="text-xs text-slate-500">Tax & Service: {fmt(plan.tax_cents + plan.service_charge_cents)}</div>
                          <div className="text-lg font-bold">{fmt(plan.total_cents)} <span className="text-xs font-normal text-slate-500">total</span></div>
                          <button onClick={() => handleSelectPlan(room, plan)} className="w-full mt-2 rounded bg-slate-900 text-white py-2 text-xs font-semibold hover:bg-slate-800">
                            Select & Hold (10 min)
                          </button>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              ))}
              {rooms.length === 0 && !loading && (
                <div className="rounded-[3px] border bg-white p-8 text-center text-sm text-slate-500">
                  Click &ldquo;Check Availability&rdquo; above to see live room types, rate plans, and transparent tax breakdowns.
                </div>
              )}
            </div>
          </>
        )}

        {step === "checkout" && selectedRoom && selectedPlan && (
          <form onSubmit={handleCheckout} className="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div className="md:col-span-2 space-y-4">
              <div className="rounded-[3px] border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800">
                Room locked for 10 minutes (Hold: <strong>{holdToken}</strong> · Expires UTC: {holdExpires})
              </div>

              <div className="rounded-[3px] border bg-white p-5 space-y-3">
                <h3 className="font-semibold">Enhance Your Stay (Add-ons)</h3>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                  {addons.map((a) => (
                    <label key={a.id} className="flex items-center justify-between border rounded-lg p-3 text-sm cursor-pointer">
                      <span className="flex items-center gap-2">
                        <input type="checkbox" checked={selectedAddonIds.includes(a.id)} onChange={() => toggleAddon(a.id)} />
                        <span>{a.name}</span>
                      </span>
                      <span className="font-semibold text-xs">{fmt(a.price_cents)}/{a.per_unit}</span>
                    </label>
                  ))}
                </div>
              </div>

              <div className="rounded-[3px] border bg-white p-5 space-y-3">
                <h3 className="font-semibold">Guest Details & Payment</h3>
                <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                  <input value={guestName} onChange={(e) => setGuestName(e.target.value)} placeholder="Full Name" required className="border rounded px-3 py-2 text-sm" />
                  <input type="email" value={guestEmail} onChange={(e) => setGuestEmail(e.target.value)} placeholder="Email" required className="border rounded px-3 py-2 text-sm" />
                  <input value={guestPhone} onChange={(e) => setGuestPhone(e.target.value)} placeholder="Phone (+880...)" required className="border rounded px-3 py-2 text-sm" />
                </div>
                <input value={specialRequests} onChange={(e) => setSpecialRequests(e.target.value)} placeholder="Special requests (high floor, allergy, late arrival)" className="w-full border rounded px-3 py-2 text-sm" />
                <div className="grid grid-cols-2 gap-3">
                  <select value={paymentMode} onChange={(e) => setPaymentMode(e.target.value as "full" | "deposit" | "pay_at_hotel")} className="border rounded px-3 py-2 text-sm">
                    <option value="full">Pay Full Amount Now</option>
                    <option value="deposit">Pay 30% Deposit Now</option>
                    <option value="pay_at_hotel">Pay at Hotel (Guaranteed)</option>
                  </select>
                  {paymentMode !== "pay_at_hotel" && (
                    <select value={gateway} onChange={(e) => setGateway(e.target.value as "sslcommerz" | "bkash" | "nagad" | "visa_mc")} className="border rounded px-3 py-2 text-sm">
                      <option value="sslcommerz">SSLCommerz (Cards / Netbanking)</option>
                      <option value="bkash">bKash</option>
                      <option value="nagad">Nagad</option>
                      <option value="visa_mc">Visa / Mastercard (Tokenized)</option>
                    </select>
                  )}
                </div>
                <label className="flex items-center gap-2 text-xs text-slate-600">
                  <input type="checkbox" checked={consent} onChange={(e) => setConsent(e.target.checked)} required />
                  I accept the cancellation policy ({selectedPlan.cancellation_policy}) & GDPR privacy notice.
                </label>
                <div className="flex gap-3">
                  <button type="submit" disabled={loading} className="rounded bg-emerald-600 text-white px-6 py-2.5 text-sm font-semibold">
                    {loading ? "Confirming..." : "Confirm & Complete Booking"}
                  </button>
                  <button type="button" onClick={() => setStep("search")} className="rounded border px-4 py-2.5 text-sm">Back</button>
                </div>
              </div>
            </div>

            <div className="rounded-[3px] border bg-white p-5 h-fit space-y-2">
              <h3 className="font-semibold">Price Summary</h3>
              <div className="text-sm font-medium">{selectedRoom.room_type} — {selectedPlan.code}</div>
              <div className="text-xs text-slate-500">{checkIn} → {checkOut} ({nights} night)</div>
              <div className="pt-2 border-t text-xs space-y-1">
                <div className="flex justify-between"><span>Room Subtotal</span><span>{fmt(selectedPlan.subtotal_cents)}</span></div>
                {selectedPlan.discount_cents > 0 && <div className="flex justify-between text-emerald-700"><span>Promo Discount</span><span>−{fmt(selectedPlan.discount_cents)}</span></div>}
                <div className="flex justify-between"><span>Service & Tax</span><span>{fmt(selectedPlan.service_charge_cents + selectedPlan.tax_cents)}</span></div>
                <div className="flex justify-between font-bold text-base pt-2 border-t"><span>Total (incl. Add-ons at checkout)</span><span>{fmt(selectedPlan.total_cents)}</span></div>
              </div>
            </div>
          </form>
        )}

        {step === "confirmed" && confirmed && (
          <div className="rounded-[3px] border bg-white p-6 space-y-4">
            <div className="flex items-center justify-between">
              <div>
                <span className={`px-2.5 py-1 rounded text-xs font-bold ${confirmed.status === "cancelled" ? "bg-red-100 text-red-700" : "bg-emerald-100 text-emerald-800"}`}>
                  {confirmed.status.toUpperCase()}
                </span>
                <h2 className="text-2xl font-bold mt-2">Confirmation #{confirmed.confirmation_no}</h2>
              </div>
              <div className="flex gap-2">
                <button onClick={downloadIcs} className="px-3 py-2 rounded border text-xs font-medium">Download .ics Calendar</button>
                {confirmed.status !== "cancelled" && (
                  <button onClick={handleCancelBooking} className="px-3 py-2 rounded bg-red-600 text-white text-xs font-medium">Cancel Booking</button>
                )}
              </div>
            </div>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm pt-2 border-t">
              <div><div className="text-xs text-slate-500">Guest</div><div className="font-medium">{confirmed.guest_name}</div></div>
              <div><div className="text-xs text-slate-500">Room / Plan</div><div className="font-medium">{confirmed.room_type} ({confirmed.rate_plan_code})</div></div>
              <div><div className="text-xs text-slate-500">Dates</div><div className="font-medium">{confirmed.check_in_date} → {confirmed.check_out_date}</div></div>
              <div><div className="text-xs text-slate-500">Total / Payment</div><div className="font-medium">{fmt(confirmed.total_cents)} ({confirmed.payment_status})</div></div>
            </div>
            {confirmed.status === "cancelled" && (
              <div className="rounded bg-slate-100 p-3 text-sm">
                Auto-calculated policy refund: <strong>{fmt(confirmed.cancellation_refund_cents ?? 0)}</strong>
              </div>
            )}
            <button onClick={() => setStep("search")} className="px-4 py-2 rounded bg-slate-900 text-white text-sm">Make Another Booking</button>
          </div>
        )}
      </main>
    </div>
  );
}

