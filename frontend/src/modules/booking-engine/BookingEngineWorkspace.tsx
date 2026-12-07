"use client";

import { useCallback, useEffect, useState } from "react";
import { DataTable } from "@/components/common/DataTable";
import { apiRequest } from "@/services/auth.service";
import { formatMoney } from "@/services/pricing.service";

export type BookingEngineSection =
  | "be:overview"
  | "be:config"
  | "be:offers"
  | "be:bookings"
  | "be:audit";

interface BookingEngineWorkspaceProps {
  section: BookingEngineSection;
  onNavigate?: (tab: BookingEngineSection) => void;
}

interface OverviewRes {
  kpis: {
    confirmed_count: number;
    direct_revenue_cents: number;
    commission_saved_cents: number;
    adr_cents: number;
    searches: number;
    abandoned_carts: number;
    conversion_pct: number;
    active_holds: number;
  };
  promos: PromoRow[];
  recent_payments: PaymentRow[];
  settings: BeSettings;
}

interface BeSettings {
  hotel_name: string;
  tagline: string;
  primary_color: string;
  custom_domain: string;
  same_day_cutoff_utc: string;
  tax_pct: string | number;
  service_charge_pct: string | number;
  is_maintenance_mode: boolean;
}

interface PromoRow {
  id: number;
  code: string;
  discount_type: string;
  discount_value: number;
  min_nights: number;
  used_count: number;
  max_uses: number;
  is_active: boolean;
}

interface BookingRow {
  id: number;
  confirmation_no: string;
  guest_name: string;
  room_type: string;
  rate_plan_code: string;
  check_in_date: string;
  check_out_date: string;
  total_cents: number;
  payment_status: string;
  status: string;
}

interface PaymentRow {
  id: number;
  idempotency_key: string;
  gateway: string;
  gateway_token: string;
  amount_cents: number;
  status: string;
}

interface AuditRow {
  id: number;
  actor: string;
  action: string;
  details: string | null;
  created_at: string;
}

export function BookingEngineWorkspace({ section }: BookingEngineWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [banner, setBanner] = useState<string | null>(null);

  const [overview, setOverview] = useState<OverviewRes | null>(null);
  const [promos, setPromos] = useState<PromoRow[]>([]);
  const [bookings, setBookings] = useState<BookingRow[]>([]);
  const [payments, setPayments] = useState<PaymentRow[]>([]);
  const [auditLogs, setAuditLogs] = useState<AuditRow[]>([]);

  const [cfgHotel, setCfgHotel] = useState("");
  const [cfgDomain, setCfgDomain] = useState("");
  const [cfgColor, setCfgColor] = useState("#0f172a");
  const [cfgCutoff, setCfgCutoff] = useState("16:00");
  const [cfgTax, setCfgTax] = useState("15");
  const [cfgSvc, setCfgSvc] = useState("10");

  const [promoCode, setPromoCode] = useState("");
  const [promoVal, setPromoVal] = useState("12");
  const [promoMinNights, setPromoMinNights] = useState("1");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "be:overview" || section === "be:config") {
        const res = await apiRequest<OverviewRes>("/booking-engine/admin/overview");
        setOverview(res);
        if (res.settings) {
          setCfgHotel(res.settings.hotel_name);
          setCfgDomain(res.settings.custom_domain);
          setCfgColor(res.settings.primary_color);
          setCfgCutoff(res.settings.same_day_cutoff_utc);
          setCfgTax(String(res.settings.tax_pct));
          setCfgSvc(String(res.settings.service_charge_pct));
        }
      } else if (section === "be:offers") {
        const res = await apiRequest<{ promos: PromoRow[] }>("/booking-engine/admin/offers");
        setPromos(res.promos);
      } else if (section === "be:bookings") {
        const res = await apiRequest<{ bookings: BookingRow[]; payments: PaymentRow[] }>("/booking-engine/admin/bookings");
        setBookings(res.bookings);
        setPayments(res.payments);
      } else if (section === "be:audit") {
        const res = await apiRequest<{ audit_logs: AuditRow[] }>("/booking-engine/admin/audit");
        setAuditLogs(res.audit_logs);
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : "Failed to load Booking Engine Admin");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  const handleSaveConfig = async (e: React.FormEvent) => {
    e.preventDefault();
    await apiRequest("/booking-engine/admin/config", {
      method: "POST",
      body: JSON.stringify({
        hotel_name: cfgHotel,
        primary_color: cfgColor,
        custom_domain: cfgDomain,
        same_day_cutoff_utc: cfgCutoff,
        tax_pct: Number(cfgTax),
        service_charge_pct: Number(cfgSvc),
      }),
    });
    setBanner("Booking Engine configuration & branding saved.");
    await loadSection();
  };

  const handleCreatePromo = async (e: React.FormEvent) => {
    e.preventDefault();
    await apiRequest("/booking-engine/admin/promos", {
      method: "POST",
      body: JSON.stringify({
        code: promoCode,
        discount_type: "percent",
        discount_value: Number(promoVal),
        min_nights: Number(promoMinNights),
        max_uses: 200,
      }),
    });
    setBanner(`Promo code ${promoCode.toUpperCase()} created.`);
    setPromoCode("");
    await loadSection();
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Booking Engine Control Center</h2>
          <p className="text-xs text-slate-500">Direct Web Bookings · Real-Time PMS Sync · Zero OTA Commission</p>
        </div>
        <a href="/book" target="_blank" rel="noreferrer" className="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">
          Open Public Booking Site (/book) ↗
        </a>
      </div>

      {banner && <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{banner}</div>}
      {error && <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700">{error}</div>}
      {loading && <div className="text-sm text-slate-500">Loading Booking Engine Admin...</div>}

      {!loading && section === "be:overview" && overview && (
        <div className="space-y-6">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Direct Revenue (Confirmed)</div>
              <div className="text-xl font-bold mt-1">{formatMoney(overview.kpis.direct_revenue_cents)}</div>
            </div>
            <div className="rounded-xl border bg-emerald-50 border-emerald-200 p-4">
              <div className="text-xs text-emerald-700">OTA Commission Saved (18%)</div>
              <div className="text-xl font-bold mt-1 text-emerald-800">{formatMoney(overview.kpis.commission_saved_cents)}</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Confirmed / Conversion</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.confirmed_count} ({overview.kpis.conversion_pct}%)</div>
            </div>
            <div className="rounded-xl border bg-white p-4">
              <div className="text-xs text-slate-500">Active 10-Min Holds / Abandoned</div>
              <div className="text-xl font-bold mt-1">{overview.kpis.active_holds} / <span className="text-amber-700">{overview.kpis.abandoned_carts}</span></div>
            </div>
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Active Promo Codes</h3>
            <DataTable
              data={overview.promos}
              columns={[
                { key: "code", header: "Code", render: (r) => <span className="font-mono font-semibold">{r.code}</span> },
                { key: "discount", header: "Discount", render: (r) => `${r.discount_value}% (min ${r.min_nights}n)` },
                { key: "used", header: "Usage", render: (r) => `${r.used_count} / ${r.max_uses}` },
                { key: "active", header: "Status", render: (r) => r.is_active ? "Active" : "Paused" },
              ]}
              emptyTitle="No promo codes"
            />
          </div>
        </div>
      )}

      {!loading && section === "be:config" && (
        <div className="space-y-6">
          <form onSubmit={handleSaveConfig} className="rounded-xl border bg-white p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label className="block text-xs text-slate-500 mb-1">Hotel Brand Name</label>
              <input value={cfgHotel} onChange={(e) => setCfgHotel(e.target.value)} className="w-full border rounded px-3 py-2 text-sm" />
            </div>
            <div>
              <label className="block text-xs text-slate-500 mb-1">Custom Booking Domain</label>
              <input value={cfgDomain} onChange={(e) => setCfgDomain(e.target.value)} className="w-full border rounded px-3 py-2 text-sm" />
            </div>
            <div>
              <label className="block text-xs text-slate-500 mb-1">Same-Day Cut-off (UTC)</label>
              <input value={cfgCutoff} onChange={(e) => setCfgCutoff(e.target.value)} className="w-full border rounded px-3 py-2 text-sm" />
            </div>
            <div>
              <label className="block text-xs text-slate-500 mb-1">Tax %</label>
              <input value={cfgTax} onChange={(e) => setCfgTax(e.target.value)} className="w-full border rounded px-3 py-2 text-sm" />
            </div>
            <div>
              <label className="block text-xs text-slate-500 mb-1">Service Charge %</label>
              <input value={cfgSvc} onChange={(e) => setCfgSvc(e.target.value)} className="w-full border rounded px-3 py-2 text-sm" />
            </div>
            <div className="flex items-end">
              <button type="submit" className="w-full rounded bg-slate-900 text-white py-2 text-sm font-semibold">Save Settings</button>
            </div>
          </form>

          <div className="rounded-xl border bg-white p-5 space-y-2">
            <h3 className="font-semibold text-sm">Embeddable Website Widget Snippet</h3>
            <pre className="rounded bg-slate-900 text-slate-100 p-3 text-xs overflow-x-auto">{`<iframe src="http://localhost:3010/book" style="width:100%;height:780px;border:0;border-radius:12px;" title="Direct Hotel Booking"></iframe>`}</pre>
          </div>
        </div>
      )}

      {!loading && section === "be:offers" && (
        <div className="space-y-6">
          <form onSubmit={handleCreatePromo} className="rounded-xl border bg-white p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
            <input value={promoCode} onChange={(e) => setPromoCode(e.target.value)} placeholder="Promo Code (e.g. WINTER20)" required className="border rounded px-3 py-2 text-sm" />
            <input type="number" value={promoVal} onChange={(e) => setPromoVal(e.target.value)} placeholder="Discount %" required className="border rounded px-3 py-2 text-sm" />
            <input type="number" value={promoMinNights} onChange={(e) => setPromoMinNights(e.target.value)} placeholder="Min Nights" required className="border rounded px-3 py-2 text-sm" />
            <button type="submit" className="rounded bg-slate-900 text-white px-4 py-2 text-sm font-semibold">Create Promo Code</button>
          </form>

          <div className="rounded-xl border bg-white p-4">
            <DataTable
              data={promos}
              columns={[
                { key: "code", header: "Code", render: (r) => r.code },
                { key: "discount_value", header: "Discount", render: (r) => `${r.discount_value}%` },
                { key: "min_nights", header: "Min Nights", render: (r) => r.min_nights },
                { key: "used_count", header: "Used / Max", render: (r) => `${r.used_count} / ${r.max_uses}` },
              ]}
              emptyTitle="No promo codes"
            />
          </div>
        </div>
      )}

      {!loading && section === "be:bookings" && (
        <div className="space-y-6">
          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Direct Online Bookings</h3>
            <DataTable
              data={bookings}
              columns={[
                { key: "confirmation_no", header: "Conf #", render: (r) => <span className="font-mono font-semibold">{r.confirmation_no}</span> },
                { key: "guest_name", header: "Guest", render: (r) => r.guest_name },
                { key: "room_type", header: "Room / Plan", render: (r) => `${r.room_type} (${r.rate_plan_code})` },
                { key: "dates", header: "Stay", render: (r) => `${r.check_in_date} → ${r.check_out_date}` },
                { key: "total", header: "Total", render: (r) => formatMoney(r.total_cents) },
                { key: "status", header: "Status", render: (r) => `${r.status} / ${r.payment_status}` },
              ]}
              emptyTitle="No direct bookings yet"
            />
          </div>

          <div className="rounded-xl border bg-white p-4">
            <h3 className="font-semibold mb-3">Tokenized Payments & Idempotency Log</h3>
            <DataTable
              data={payments}
              columns={[
                { key: "idempotency_key", header: "Idempotency Key", render: (r) => <span className="font-mono text-xs">{r.idempotency_key}</span> },
                { key: "gateway", header: "Gateway", render: (r) => r.gateway },
                { key: "gateway_token", header: "Token (PCI-DSS)", render: (r) => <span className="font-mono text-xs">{r.gateway_token}</span> },
                { key: "amount_cents", header: "Amount", render: (r) => formatMoney(r.amount_cents) },
                { key: "status", header: "Status", render: (r) => r.status },
              ]}
              emptyTitle="No payments recorded"
            />
          </div>
        </div>
      )}

      {!loading && section === "be:audit" && (
        <div className="rounded-xl border bg-white p-4">
          <h3 className="font-semibold mb-3">Booking Engine Audit Log</h3>
          <DataTable
            data={auditLogs}
            columns={[
              { key: "actor", header: "Actor", render: (r) => r.actor },
              { key: "action", header: "Action", render: (r) => r.action },
              { key: "details", header: "Details", render: (r) => r.details ?? "-" },
              { key: "created_at", header: "UTC Time", render: (r) => r.created_at },
            ]}
            emptyTitle="No audit entries"
          />
        </div>
      )}
    </div>
  );
}

