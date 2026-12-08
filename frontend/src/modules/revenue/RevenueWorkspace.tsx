"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  BarChart3,
  Calendar,
  CheckCircle2,
  DollarSign,
  Globe,
  Lock,
  Percent,
  ShieldAlert,
  Sparkles,
  Tag,
  TrendingUp,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { apiRequest } from "@/services/auth.service";

export type RevenueSection =
  | "rms:overview"
  | "rms:rate-calendar"
  | "rms:rate-plans"
  | "rms:restrictions"
  | "rms:forecast-pace"
  | "rms:competitors"
  | "rms:pricing-engine"
  | "rms:channels"
  | "rms:groups-promos"
  | "rms:audit";

interface RevenueWorkspaceProps {
  section: RevenueSection;
  onNavigate: (tab: RevenueSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

export function RevenueWorkspace({ section, onNavigate }: RevenueWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [calData, setCalData] = useState<Record<string, any> | null>(null);
  const [plansData, setPlansData] = useState<Record<string, any> | null>(null);
  const [restData, setRestData] = useState<Record<string, any> | null>(null);
  const [paceData, setPaceData] = useState<Record<string, any> | null>(null);
  const [compData, setCompData] = useState<Record<string, any> | null>(null);
  const [engineData, setEngineData] = useState<Record<string, any> | null>(null);
  const [chanData, setChanData] = useState<Record<string, any> | null>(null);
  const [groupData, setGroupData] = useState<Record<string, any> | null>(null);
  const [auditData, setAuditData] = useState<Record<string, any> | null>(null);

  const showNotice = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3500);
  };

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "rms:overview") {
        setOverview(await apiRequest("/api/v1/revenue/overview"));
      } else if (section === "rms:rate-calendar") {
        setCalData(await apiRequest("/api/v1/revenue/rate-calendar"));
      } else if (section === "rms:rate-plans") {
        setPlansData(await apiRequest("/api/v1/revenue/rate-plans"));
      } else if (section === "rms:restrictions") {
        setRestData(await apiRequest("/api/v1/revenue/restrictions"));
      } else if (section === "rms:forecast-pace") {
        setPaceData(await apiRequest("/api/v1/revenue/forecast-pace"));
      } else if (section === "rms:competitors") {
        setCompData(await apiRequest("/api/v1/revenue/competitors"));
      } else if (section === "rms:pricing-engine") {
        setEngineData(await apiRequest("/api/v1/revenue/pricing-engine"));
      } else if (section === "rms:channels") {
        setChanData(await apiRequest("/api/v1/revenue/channels"));
      } else if (section === "rms:groups-promos") {
        setGroupData(await apiRequest("/api/v1/revenue/groups-promos"));
      } else if (section === "rms:audit") {
        setAuditData(await apiRequest("/api/v1/revenue/audit-logs"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load revenue data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleBumpRate(id: number, currentCents: number, deltaCents: number) {
    setError(null);
    try {
      setCalData(
        await apiRequest(`/api/v1/revenue/rates/${id}`, {
          method: "PATCH",
          body: JSON.stringify({
            rate_cents: currentCents + deltaCents,
            reason: deltaCents > 0 ? "Yield increase (+500)" : "Competitive adjustment (-500)",
          }),
        }),
      );
      showNotice("Rate updated within floor/ceiling guardrails & synced to channels.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Rate update rejected");
    }
  }

  async function handleToggleStopSell(id: number) {
    setError(null);
    try {
      setRestData(
        await apiRequest(`/api/v1/revenue/restrictions/${id}/toggle-stop-sell`, { method: "POST" }),
      );
      showNotice("Stop-sell restriction updated.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Restriction toggle failed");
    }
  }

  async function handleDecideRec(id: number, decision: "applied" | "rejected") {
    setError(null);
    try {
      setEngineData(
        await apiRequest(`/api/v1/revenue/pricing-engine/recommendations/${id}/decide`, {
          method: "POST",
          body: JSON.stringify({ decision }),
        }),
      );
      showNotice(`Pricing recommendation ${decision}.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Pricing action failed");
    }
  }

  return (
    <div className="space-y-4">
      {notice && (
        <div className="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
          <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
          <span>{notice}</span>
        </div>
      )}
      {error && (
        <div className="flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800">
          <AlertTriangle className="h-4 w-4 shrink-0 text-rose-600" />
          <span>{error}</span>
        </div>
      )}

      {loading ? (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {Array.from({ length: 8 }).map((_, i) => (
            <div key={i} className="h-24 animate-pulse rounded-[3px] border border-slate-200 bg-white" />
          ))}
        </div>
      ) : null}

      {/* 1. OVERVIEW (All 10 Revenue Manager Widgets) */}
      {!loading && section === "rms:overview" && overview && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard
              title="Today Occupancy"
              value={`${overview.kpis?.occupancy_pct ?? 0}%`}
              subtitle={`STR RGI Index: ${overview.kpis?.rgi ?? 100}`}
              icon={BarChart3}
            />
            <SummaryCard
              title="ADR & RevPAR"
              value={fmtMoney(overview.kpis?.adr_cents)}
              subtitle={`RevPAR: ${fmtMoney(overview.kpis?.revpar_cents)}`}
              icon={DollarSign}
            />
            <SummaryCard
              title="Pickup (1d / 3d / 7d)"
              value={`+${overview.pickup?.pickup_7d ?? 0} Rooms (7d)`}
              subtitle={`1d: +${overview.pickup?.pickup_1d ?? 0} • 3d: +${overview.pickup?.pickup_3d ?? 0} • Pace vs LY: ${overview.pace?.otb_rooms ?? 0} vs ${overview.pace?.ly_otb_rooms ?? 0}`}
              icon={TrendingUp}
            />
            <SummaryCard
              title="7-Day Forecast vs Budget"
              value={fmtMoney(overview.forecast_30d?.forecast_revenue_cents)}
              subtitle={`Budget: ${fmtMoney(overview.forecast_30d?.budget_revenue_cents)}`}
              icon={Sparkles}
            />
          </SummaryCardGrid>

          <div className="grid gap-4 lg:grid-cols-3">
            {/* Channel Mix */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Channel Mix &amp; Commission
                </h3>
                <button type="button" onClick={() => onNavigate("rms:channels")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Channels &rarr;
                </button>
              </div>
              {(overview.channel_mix ?? []).map((ch: any) => (
                <div key={ch.id} className="flex items-center justify-between text-xs">
                  <span className="text-slate-700">{ch.channel_name} ({ch.room_nights} rn)</span>
                  <span className="font-mono font-semibold text-slate-900">{fmtMoney(ch.gross_revenue_cents)}</span>
                </div>
              ))}
            </div>

            {/* Competitor Rates */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Competitor Rates &amp; Parity
                </h3>
                <button type="button" onClick={() => onNavigate("rms:competitors")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Rate Shop &rarr;
                </button>
              </div>
              {(overview.competitor_rates ?? []).map((c: any) => (
                <div key={c.id} className="flex items-center justify-between text-xs">
                  <span className="text-slate-700">{c.competitor_name}</span>
                  <span className={`font-mono font-semibold ${c.parity_violation ? "text-rose-600" : "text-slate-900"}`}>
                    {fmtMoney(c.comp_rate_cents)} {c.parity_violation ? "(Parity!)" : ""}
                  </span>
                </div>
              ))}
            </div>

            {/* Pricing Recommendations & Alerts */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Alerts &amp; AI Pricing ({(overview.pending_recommendations ?? []).length})
                </h3>
                <button type="button" onClick={() => onNavigate("rms:pricing-engine")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Pricing Engine &rarr;
                </button>
              </div>
              {(overview.alerts ?? []).map((a: any, i: number) => (
                <div
                  key={i}
                  className={`flex items-center gap-2 rounded-lg border px-2.5 py-2 text-xs ${
                    a.severity === "critical"
                      ? "border-rose-200 bg-rose-50 text-rose-800"
                      : "border-amber-200 bg-amber-50 text-amber-800"
                  }`}
                >
                  <ShieldAlert className="h-3.5 w-3.5 shrink-0" />
                  <span>{a.message}</span>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* 2. RATE CALENDAR (With Floor/Ceiling Guardrails) */}
      {!loading && section === "rms:rate-calendar" && calData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
              { key: "room_type", header: "Room Type", render: (r: any) => r.room_type },
              { key: "demand_level", header: "Demand", render: (r: any) => String(r.demand_level).toUpperCase() },
              { key: "occ", header: "OTB", render: (r: any) => `${r.rooms_sold}/${r.rooms_total}` },
              { key: "rate_cents", header: "BAR Rate", render: (r: any) => fmtMoney(r.rate_cents) },
              { key: "bounds", header: "Floor / Ceiling", render: (r: any) => `${fmtMoney(r.floor_cents)} – ${fmtMoney(r.ceiling_cents)}` },
              { key: "sync_status", header: "Channel Sync", render: (r: any) => r.sync_status },
              {
                key: "adjust",
                header: "Yield Adjust",
                render: (r: any) => (
                  <div className="flex gap-1.5">
                    <Button size="sm" variant="outline" onClick={() => void handleBumpRate(r.id, r.rate_cents, -50000)}>
                      -500
                    </Button>
                    <Button size="sm" onClick={() => void handleBumpRate(r.id, r.rate_cents, 50000)}>
                      +500
                    </Button>
                  </div>
                ),
              },
            ]}
            data={(calData.rates ?? []) as any[]}
            emptyTitle="No rate cells."
          />

          <h3 className="text-sm font-semibold text-slate-900">Rate Change Audit History</h3>
          <DataTable
            columns={[
              { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
              { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
              { key: "room_type", header: "Room Type", render: (r: any) => r.room_type },
              { key: "old_rate_cents", header: "Old Rate", render: (r: any) => fmtMoney(r.old_rate_cents) },
              { key: "new_rate_cents", header: "New Rate", render: (r: any) => fmtMoney(r.new_rate_cents) },
              { key: "changed_by_name", header: "Changed By", render: (r: any) => r.changed_by_name },
              { key: "reason", header: "Reason", render: (r: any) => r.reason },
            ]}
            data={(calData.changes ?? []) as any[]}
            emptyTitle="No rate changes recorded yet."
          />
        </div>
      )}

      {/* 3. RATE PLANS & PACKAGES */}
      {!loading && section === "rms:rate-plans" && plansData && (
        <DataTable
          columns={[
            { key: "code", header: "Code", render: (r: any) => r.code },
            { key: "name", header: "Rate Plan / Package", render: (r: any) => r.name },
            { key: "plan_type", header: "Type", render: (r: any) => r.plan_type },
            { key: "meal_plan", header: "Meal", render: (r: any) => r.meal_plan },
            { key: "derived_offset_pct", header: "Derived vs BAR", render: (r: any) => `${r.derived_offset_pct}%` },
            { key: "channels", header: "Channels", render: (r: any) => r.channels },
            { key: "cancellation_policy", header: "Policy", render: (r: any) => r.cancellation_policy },
          ]}
          data={(plansData.rate_plans ?? []) as any[]}
          emptyTitle="No rate plans."
        />
      )}

      {/* 4. RESTRICTIONS & STOP-SELL */}
      {!loading && section === "rms:restrictions" && restData && (
        <DataTable
          columns={[
            { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
            { key: "room_type", header: "Room Type", render: (r: any) => r.room_type },
            { key: "channel", header: "Channel", render: (r: any) => r.channel },
            { key: "min_stay", header: "Min/Max Stay", render: (r: any) => `${r.min_stay} / ${r.max_stay}` },
            { key: "cta", header: "CTA / CTD", render: (r: any) => `${r.cta ? "CTA" : "—"} / ${r.ctd ? "CTD" : "—"}` },
            { key: "overbooking_limit", header: "Overbook Limit", render: (r: any) => r.overbooking_limit },
            { key: "stop_sell", header: "Stop-Sell", render: (r: any) => (r.stop_sell ? "STOPPED" : "Open") },
            {
              key: "toggle",
              header: "Control",
              render: (r: any) => (
                <Button size="sm" variant={r.stop_sell ? "outline" : "default"} onClick={() => void handleToggleStopSell(r.id)}>
                  {r.stop_sell ? "Reopen" : "Stop-Sell"}
                </Button>
              ),
            },
          ]}
          data={(restData.restrictions ?? []) as any[]}
          emptyTitle="No restrictions."
        />
      )}

      {/* 5. FORECAST, PICKUP & PACE */}
      {!loading && section === "rms:forecast-pace" && paceData && (
        <DataTable
          columns={[
            { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
            { key: "event_name", header: "Event / Season", render: (r: any) => r.event_name ?? "—" },
            { key: "otb_rooms", header: "OTB", render: (r: any) => r.otb_rooms },
            { key: "ly_otb_rooms", header: "LY OTB", render: (r: any) => r.ly_otb_rooms },
            { key: "pickup", header: "Pickup (1d/3d/7d)", render: (r: any) => `+${r.pickup_1d} / +${r.pickup_3d} / +${r.pickup_7d}` },
            { key: "adr_cents", header: "ADR", render: (r: any) => fmtMoney(r.adr_cents) },
            { key: "forecast_revenue_cents", header: "Forecast Rev", render: (r: any) => fmtMoney(r.forecast_revenue_cents) },
            { key: "budget_revenue_cents", header: "Budget Rev", render: (r: any) => fmtMoney(r.budget_revenue_cents) },
          ]}
          data={(paceData.pace_rows ?? []) as any[]}
          emptyTitle="No pace data."
        />
      )}

      {/* 6. COMPETITOR RATES & STR INDICES */}
      {!loading && section === "rms:competitors" && compData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "period_label", header: "Period", render: (r: any) => r.period_label },
              { key: "mpi", header: "MPI (Occupancy Index)", render: (r: any) => r.mpi },
              { key: "ari", header: "ARI (Rate Index)", render: (r: any) => r.ari },
              { key: "rgi", header: "RGI (RevPAR Index)", render: (r: any) => r.rgi },
            ]}
            data={(compData.market_indices ?? []) as any[]}
            emptyTitle="No STR indices."
          />

          <DataTable
            columns={[
              { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
              { key: "competitor_name", header: "Competitor", render: (r: any) => r.competitor_name },
              { key: "room_type", header: "Room Type", render: (r: any) => r.room_type },
              { key: "ota_source", header: "Source", render: (r: any) => r.ota_source },
              { key: "our_rate_cents", header: "Our Rate", render: (r: any) => fmtMoney(r.our_rate_cents) },
              { key: "comp_rate_cents", header: "Competitor", render: (r: any) => fmtMoney(r.comp_rate_cents) },
              { key: "parity_violation", header: "Rate Parity", render: (r: any) => (r.parity_violation ? "VIOLATION" : "OK") },
            ]}
            data={(compData.competitor_rates ?? []) as any[]}
            emptyTitle="No competitor rates."
          />
        </div>
      )}

      {/* 7. DYNAMIC PRICING ENGINE */}
      {!loading && section === "rms:pricing-engine" && engineData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">AI Pricing Recommendations</h3>
          <DataTable
            columns={[
              { key: "stay_date", header: "Stay Date", render: (r: any) => r.stay_date },
              { key: "room_type", header: "Room Type", render: (r: any) => r.room_type },
              { key: "current_rate_cents", header: "Current", render: (r: any) => fmtMoney(r.current_rate_cents) },
              { key: "recommended_rate_cents", header: "Recommended", render: (r: any) => fmtMoney(r.recommended_rate_cents) },
              { key: "rationale", header: "AI Rationale", render: (r: any) => r.rationale },
              { key: "status", header: "Status", render: (r: any) => r.status },
              {
                key: "action",
                header: "Decision",
                render: (r: any) =>
                  r.status === "pending" ? (
                    <div className="flex gap-1.5">
                      <Button size="sm" onClick={() => void handleDecideRec(r.id, "applied")}>
                        Apply Rate
                      </Button>
                      <Button size="sm" variant="outline" onClick={() => void handleDecideRec(r.id, "rejected")}>
                        Reject
                      </Button>
                    </div>
                  ) : (
                    <span className="text-xs text-slate-500">{r.decided_by_name ?? "—"}</span>
                  ),
              },
            ]}
            data={(engineData.recommendations ?? []) as any[]}
            emptyTitle="No recommendations."
          />

          <h3 className="text-sm font-semibold text-slate-900">Active Pricing Rules</h3>
          <DataTable
            columns={[
              { key: "name", header: "Rule Name", render: (r: any) => r.name },
              { key: "condition_summary", header: "Condition", render: (r: any) => r.condition_summary },
              { key: "adjustment_pct", header: "Adjustment", render: (r: any) => `${r.adjustment_pct}%` },
              { key: "mode", header: "Mode", render: (r: any) => r.mode },
            ]}
            data={(engineData.rules ?? []) as any[]}
            emptyTitle="No pricing rules."
          />
        </div>
      )}

      {/* 8. CHANNELS */}
      {!loading && section === "rms:channels" && chanData && (
        <DataTable
          columns={[
            { key: "channel_name", header: "Channel", render: (r: any) => r.channel_name },
            { key: "channel_type", header: "Type", render: (r: any) => r.channel_type },
            { key: "room_nights", header: "Room Nights", render: (r: any) => r.room_nights },
            { key: "gross_revenue_cents", header: "Gross Revenue", render: (r: any) => fmtMoney(r.gross_revenue_cents) },
            { key: "commission_cents", header: "Commission", render: (r: any) => fmtMoney(r.commission_cents) },
            { key: "cancel_rate_pct", header: "Cancel %", render: (r: any) => `${r.cancel_rate_pct}%` },
            { key: "sync_status", header: "Sync Status", render: (r: any) => r.sync_status },
          ]}
          data={(chanData.channels ?? []) as any[]}
          emptyTitle="No channel data."
        />
      )}

      {/* 9. GROUP DISPLACEMENT & PROMOTIONS */}
      {!loading && section === "rms:groups-promos" && groupData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Group Displacement Analysis</h3>
          <DataTable
            columns={[
              { key: "group_name", header: "Group / Event", render: (r: any) => r.group_name },
              { key: "arrival_date", header: "Arrival", render: (r: any) => r.arrival_date },
              { key: "room_nights", header: "Room Nights", render: (r: any) => r.room_nights },
              { key: "quoted_adr_cents", header: "Quoted ADR", render: (r: any) => fmtMoney(r.quoted_adr_cents) },
              { key: "catering_revenue_cents", header: "Catering Rev", render: (r: any) => fmtMoney(r.catering_revenue_cents) },
              { key: "displaced_transient_cents", header: "Displaced Transient", render: (r: any) => fmtMoney(r.displaced_transient_cents) },
              { key: "net_displacement_gain_cents", header: "Net Gain", render: (r: any) => fmtMoney(r.net_displacement_gain_cents) },
            ]}
            data={(groupData.groups ?? []) as any[]}
            emptyTitle="No group requests."
          />

          <h3 className="text-sm font-semibold text-slate-900">Active Promotions &amp; Direct Incentives</h3>
          <DataTable
            columns={[
              { key: "code", header: "Promo Code", render: (r: any) => r.code },
              { key: "title", header: "Campaign", render: (r: any) => r.title },
              { key: "discount_pct", header: "Discount", render: (r: any) => `${r.discount_pct}%` },
              { key: "channel", header: "Channel", render: (r: any) => r.channel },
              { key: "bookings_count", header: "Bookings", render: (r: any) => r.bookings_count },
              { key: "revenue_generated_cents", header: "Revenue", render: (r: any) => fmtMoney(r.revenue_generated_cents) },
            ]}
            data={(groupData.promotions ?? []) as any[]}
            emptyTitle="No promotions."
          />
        </div>
      )}

      {/* 10. AUDIT LOGS */}
      {!loading && section === "rms:audit" && auditData && (
        <DataTable
          columns={[
            { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
            { key: "actor_name", header: "Actor", render: (r: any) => r.actor_name },
            { key: "action", header: "Action", render: (r: any) => r.action },
            { key: "entity_ref", header: "Reference", render: (r: any) => r.entity_ref ?? "—" },
            { key: "summary", header: "Summary", render: (r: any) => r.summary },
          ]}
          data={(auditData.logs ?? []) as any[]}
          emptyTitle="No revenue audit logs."
        />
      )}
    </div>
  );
}

