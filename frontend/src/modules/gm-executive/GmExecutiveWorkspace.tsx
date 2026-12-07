"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  BarChart3,
  Bot,
  Building2,
  CalendarClock,
  CheckCircle2,
  Clock,
  Crown,
  DollarSign,
  FileSpreadsheet,
  Globe,
  HeartHandshake,
  Layers,
  Lock,
  Plus,
  Send,
  ShieldAlert,
  Sparkles,
  Star,
  TrendingUp,
  UserCheck,
  XCircle,
} from "lucide-react";
import { DataTable, type DataTableColumn } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { apiRequest } from "@/services/auth.service";

export type GmExecutiveSection =
  | "gm:overview"
  | "gm:revenue"
  | "gm:forecast"
  | "gm:departments"
  | "gm:guest"
  | "gm:approvals"
  | "gm:reports";

interface GmExecutiveWorkspaceProps {
  section: GmExecutiveSection;
  onNavigate: (tab: GmExecutiveSection) => void;
}

interface PropertyItem {
  id: number;
  name: string;
  code: string;
  city: string;
  currency: string;
  timezone: string;
  status: string;
}

interface ApprovalItem {
  id: number;
  request_type: string;
  reference_code: string;
  title: string;
  department: string;
  amount_cents: number;
  currency: string;
  requested_by_name: string;
  reason: string;
  priority: string;
  status: string;
}

interface AlertItem {
  id: number;
  category: string;
  severity: string;
  title: string;
  details: string;
  metric_value: string;
  status: string;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return "Restricted";
  const amount = cents / 100;
  return `${currency} ${amount.toLocaleString("en-US", { maximumFractionDigits: 0 })}`;
}

export function GmExecutiveWorkspace({
  section,
  onNavigate,
}: GmExecutiveWorkspaceProps) {
  const [propertyId, setPropertyId] = useState<string>("all");
  const [period, setPeriod] = useState<"today" | "mtd" | "ytd">("today");
  const [properties, setProperties] = useState<PropertyItem[]>([]);
  const [meta, setMeta] = useState<{
    currency: string;
    timezone: string;
    last_updated_at: string;
    night_audit_locked_date: string;
    sensitive_finance_visible: boolean;
  } | null>(null);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  // Section payloads
  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [revOcc, setRevOcc] = useState<Record<string, any> | null>(null);
  const [forecastData, setForecastData] = useState<Record<string, any> | null>(null);
  const [deptGop, setDeptGop] = useState<Record<string, any> | null>(null);
  const [guestSat, setGuestSat] = useState<Record<string, any> | null>(null);
  const [approvalsData, setApprovalsData] = useState<Record<string, any> | null>(null);
  const [reportsData, setReportsData] = useState<Record<string, any> | null>(null);

  // Interactive states
  const [decidingId, setDecidingId] = useState<number | null>(null);
  const [decisionReason, setDecisionReason] = useState<string>("");
  const [showDelegationForm, setShowDelegationForm] = useState(false);
  const [delName, setDelName] = useState("");
  const [delStart, setDelStart] = useState("");
  const [delEnd, setDelEnd] = useState("");
  const [delReason, setDelReason] = useState("");

  // AI Assistant state
  const [aiQuestion, setAiQuestion] = useState("");
  const [aiLoading, setAiLoading] = useState(false);
  const [aiReply, setAiReply] = useState<{
    question: string;
    answer: string;
    recommendation: string;
  } | null>(null);

  // Schedule report form
  const [showScheduleForm, setShowScheduleForm] = useState(false);
  const [schedName, setSchedName] = useState("");
  const [schedChannel, setSchedChannel] = useState<"email" | "whatsapp">("email");
  const [schedFreq, setSchedFreq] = useState<"daily" | "weekly" | "monthly">("daily");
  const [schedFormat, setSchedFormat] = useState<"pdf" | "excel">("pdf");
  const [schedRecipient, setSchedRecipient] = useState("");

  const currency = meta?.currency ?? "BDT";

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    const qs = `?property_id=${encodeURIComponent(propertyId)}&period=${period}`;
    try {
      if (section === "gm:overview") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/overview${qs}`);
        setOverview(res);
        setProperties(res.properties ?? []);
        setMeta(res.meta ?? null);
      } else if (section === "gm:revenue") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/revenue-occupancy${qs}`);
        setRevOcc(res);
      } else if (section === "gm:forecast") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/forecast-channels${qs}`);
        setForecastData(res);
      } else if (section === "gm:departments") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/departments-gop${qs}`);
        setDeptGop(res);
      } else if (section === "gm:guest") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/guest-satisfaction${qs}`);
        setGuestSat(res);
      } else if (section === "gm:approvals") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/approvals-alerts${qs}`);
        setApprovalsData(res);
      } else if (section === "gm:reports") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/gm/reports-benchmark${qs}`);
        setReportsData(res);
      }

      // Ensure properties list is loaded even if landing directly on a sub-tab
      if (properties.length === 0 && section !== "gm:overview") {
        const ov = await apiRequest<Record<string, any>>(`/api/v1/gm/overview${qs}`);
        setProperties(ov.properties ?? []);
        setMeta(ov.meta ?? null);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load GM Executive data");
    } finally {
      setLoading(false);
    }
  }, [section, propertyId, period, properties.length]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleApprovalDecision(id: number, action: "approved" | "rejected") {
    const reason = decisionReason.trim() || (action === "approved" ? "Approved by GM within executive policy" : "Rejected by GM due to margin/policy variance");
    setError(null);
    setNotice(null);
    try {
      await apiRequest(`/api/v1/gm/approvals/${id}/decide`, {
        method: "POST",
        body: JSON.stringify({ action, reason }),
      });
      setDecidingId(null);
      setDecisionReason("");
      setNotice(`Request #${id} ${action.toUpperCase()} and recorded in immutable audit log.`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to submit approval decision");
    }
  }

  async function handleAlertStatus(id: number, status: "acknowledged" | "resolved") {
    setError(null);
    try {
      await apiRequest(`/api/v1/gm/alerts/${id}/status`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      });
      setNotice(`Alert #${id} marked as ${status}.`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to update alert");
    }
  }

  async function handleCreateDelegation(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await apiRequest("/api/v1/gm/delegations", {
        method: "POST",
        body: JSON.stringify({
          delegate_name: delName,
          starts_at: delStart,
          ends_at: delEnd,
          scopes: ["discount", "complimentary", "leave"],
          reason: delReason || "Executive OOF delegation",
        }),
      });
      setShowDelegationForm(false);
      setDelName("");
      setDelStart("");
      setDelEnd("");
      setDelReason("");
      setNotice("Approval delegation created and audited.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not create delegation");
    }
  }

  async function handleCreateSchedule(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await apiRequest("/api/v1/gm/reports/schedule", {
        method: "POST",
        body: JSON.stringify({
          name: schedName,
          channel: schedChannel,
          frequency: schedFreq,
          run_time: "07:30",
          format: schedFormat,
          recipient: schedRecipient,
        }),
      });
      setShowScheduleForm(false);
      setSchedName("");
      setSchedRecipient("");
      setNotice("Scheduled report delivery created.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not schedule report");
    }
  }

  async function handleAskAi(q?: string) {
    const query = (q ?? aiQuestion).trim();
    if (!query) return;
    setAiLoading(true);
    setError(null);
    try {
      const res = await apiRequest<{
        question: string;
        answer: string;
        recommendation: string;
      }>("/api/v1/gm/ai-assistant", {
        method: "POST",
        body: JSON.stringify({ question: query }),
      });
      setAiReply(res);
      if (!q) setAiQuestion("");
    } catch (err) {
      setError(err instanceof Error ? err.message : "AI Assistant unavailable");
    } finally {
      setAiLoading(false);
    }
  }

  return (
    <div className="space-y-3.5">
      {/* Executive Control Bar: Property Switcher + Period Filter + Night Audit Lock + Last Updated */}
      <div className="flex flex-wrap items-center justify-between gap-2 rounded-[3px] bg-white px-3.5 py-2.5 shadow-xs">
        <div className="flex flex-wrap items-center gap-2">
          <div className="flex items-center gap-1.5 text-xs font-semibold text-[#0d223c]">
            <Building2 className="h-3.5 w-3.5 text-[#006a4e]" />
            <span>Property:</span>
          </div>
          <select
            value={propertyId}
            onChange={(e) => setPropertyId(e.target.value)}
            className="h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-0"
          >
            <option value="all">All Properties (Consolidated Group)</option>
            {properties.map((p) => (
              <option key={p.id} value={String(p.id)}>
                {p.name} ({p.city} · {p.currency})
              </option>
            ))}
          </select>

          <div className="ml-1 flex items-center rounded-[3px] border border-slate-200 p-0.5">
            {(["today", "mtd", "ytd"] as const).map((p) => (
              <button
                key={p}
                type="button"
                onClick={() => setPeriod(p)}
                className={`rounded-[2px] px-2.5 py-0.5 text-[11px] font-semibold uppercase cursor-pointer transition-colors ${
                  period === p
                    ? "bg-[#0d223c] text-white"
                    : "text-slate-600 hover:bg-slate-100"
                }`}
              >
                {p}
              </button>
            ))}
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
          {meta?.night_audit_locked_date && (
            <span className="inline-flex items-center gap-1 rounded-[3px] bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 border border-emerald-200">
              <Lock className="h-3 w-3" />
              Night Audit Locked: {meta.night_audit_locked_date}
            </span>
          )}
          <span className="inline-flex items-center gap-1 text-slate-500">
            <Clock className="h-3 w-3" />
            Updated:{" "}
            {meta?.last_updated_at
              ? new Date(meta.last_updated_at).toLocaleTimeString([], {
                  hour: "2-digit",
                  minute: "2-digit",
                  second: "2-digit",
                })
              : "Live"}
          </span>
        </div>
      </div>

      {error && (
        <div className="rounded-[3px] border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-medium text-rose-700">
          {error}
        </div>
      )}
      {notice && (
        <div className="rounded-[3px] border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-medium text-emerald-700">
          {notice}
        </div>
      )}

      {loading ? (
        <div className="rounded-[3px] bg-white p-8 text-center text-xs text-slate-500 shadow-xs">
          Loading GM / Executive intelligence...
        </div>
      ) : (
        <>
          {/* ===================== 1. COMMAND CENTER (OVERVIEW) ===================== */}
          {section === "gm:overview" && overview?.widgets && (
            <div className="space-y-3.5">
              {/* Widget 1: Core KPIs (Occ, ADR, RevPAR, TRevPAR, GOPPAR) */}
              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title={`Occupancy (${period.toUpperCase()})`}
                  value={`${overview.widgets.kpi.occupancy_pct}%`}
                  subtitle={`In-House: ${overview.widgets.today_status.in_house} · Avail: ${overview.widgets.today_status.available_rooms}`}
                  icon={BarChart3}
                  iconColor="text-[#0d223c]"
                  onClick={() => onNavigate("gm:revenue")}
                />
                <SummaryCard
                  title="ADR / RevPAR"
                  value={fmtMoney(overview.widgets.kpi.adr_cents, currency)}
                  subtitle={`RevPAR: ${fmtMoney(overview.widgets.kpi.revpar_cents, currency)}`}
                  icon={DollarSign}
                  iconColor="text-[#006a4e]"
                  valueColor="text-[#006a4e]"
                  onClick={() => onNavigate("gm:revenue")}
                />
                <SummaryCard
                  title="TRevPAR / GOPPAR"
                  value={fmtMoney(overview.widgets.kpi.trevpar_cents, currency)}
                  subtitle={`GOPPAR: ${fmtMoney(overview.widgets.kpi.goppar_cents, currency)}`}
                  icon={TrendingUp}
                  iconColor="text-blue-600"
                  onClick={() => onNavigate("gm:departments")}
                />
                <SummaryCard
                  title="Total Revenue"
                  value={fmtMoney(overview.widgets.revenue.total_cents, currency)}
                  subtitle={`vs Budget +${overview.widgets.comparisons.vs_budget_pct}% · YoY +${overview.widgets.comparisons.vs_last_year_pct}%`}
                  icon={Sparkles}
                  iconColor="text-amber-600"
                  onClick={() => onNavigate("gm:forecast")}
                />
              </SummaryCardGrid>

              {/* Row 2: Today's Status, Comparisons & Forecast, Guest Satisfaction, Approvals & Alerts */}
              <div className="grid grid-cols-1 lg:grid-cols-4 gap-3">
                {/* Widget 2: Today's Operations */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Today&apos;s Operations</h3>
                    <span className="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded-[2px]">
                      Live PMS
                    </span>
                  </div>
                  <div className="grid grid-cols-3 gap-2 text-center">
                    {[
                      { label: "Arrivals", val: overview.widgets.today_status.arrivals, cls: "text-blue-700" },
                      { label: "Departures", val: overview.widgets.today_status.departures, cls: "text-slate-800" },
                      { label: "In-House", val: overview.widgets.today_status.in_house, cls: "text-emerald-700" },
                      { label: "Available", val: overview.widgets.today_status.available_rooms, cls: "text-[#006a4e]" },
                      { label: "OOO", val: overview.widgets.today_status.ooo_rooms, cls: "text-amber-600" },
                      { label: "No-Show", val: overview.widgets.today_status.no_shows, cls: "text-rose-600" },
                    ].map((s) => (
                      <div key={s.label} className="rounded-[3px] bg-[#F1F3F6] p-1.5">
                        <div className={`text-sm font-bold tabular-nums ${s.cls}`}>{s.val}</div>
                        <div className="text-[10px] text-slate-500">{s.label}</div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Widget 4 & 5: Comparisons & 30/90-day Forecast */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Pace &amp; AI Forecast</h3>
                    <button
                      type="button"
                      onClick={() => onNavigate("gm:forecast")}
                      className="text-[10.5px] font-semibold text-[#00687f] hover:underline cursor-pointer"
                    >
                      Details
                    </button>
                  </div>
                  <div className="grid grid-cols-2 gap-1.5 text-[11px]">
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5 flex justify-between">
                      <span className="text-slate-600">vs Last Year</span>
                      <span className="font-bold text-emerald-700">+{overview.widgets.comparisons.vs_last_year_pct}%</span>
                    </div>
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5 flex justify-between">
                      <span className="text-slate-600">vs Last Month</span>
                      <span className="font-bold text-emerald-700">+{overview.widgets.comparisons.vs_last_month_pct}%</span>
                    </div>
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5 flex justify-between">
                      <span className="text-slate-600">Next 30d Occ</span>
                      <span className="font-bold text-slate-900">{overview.widgets.forecast.next_30d_occ_pct}%</span>
                    </div>
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5 flex justify-between">
                      <span className="text-slate-600">Next 90d Occ</span>
                      <span className="font-bold text-slate-900">{overview.widgets.forecast.next_90d_occ_pct}%</span>
                    </div>
                  </div>
                  <div className="text-[10.5px] text-slate-500">
                    30d Forecast Rev:{" "}
                    <span className="font-bold text-slate-800">
                      {fmtMoney(overview.widgets.forecast.next_30d_rev_cents, currency)}
                    </span>
                  </div>
                </div>

                {/* Widget 7: Guest Satisfaction */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Guest Satisfaction</h3>
                    <button
                      type="button"
                      onClick={() => onNavigate("gm:guest")}
                      className="text-[10.5px] font-semibold text-[#00687f] hover:underline cursor-pointer"
                    >
                      Reviews
                    </button>
                  </div>
                  <div className="flex items-baseline justify-between">
                    <div>
                      <div className="flex items-center gap-1 text-lg font-bold text-slate-900">
                        <Star className="h-4 w-4 fill-amber-400 text-amber-400" />
                        {overview.widgets.guest_satisfaction.avg_rating}
                        <span className="text-[11px] font-normal text-slate-500">/ 5.0</span>
                      </div>
                      <div className="text-[10.5px] text-slate-500">Multi-channel Avg Rating</div>
                    </div>
                    <div className="text-right">
                      <div className="text-lg font-bold text-[#006a4e]">
                        +{overview.widgets.guest_satisfaction.nps}
                      </div>
                      <div className="text-[10.5px] text-slate-500">Net Promoter (NPS)</div>
                    </div>
                  </div>
                  <div className="rounded-[3px] bg-amber-50 border border-amber-200 px-2.5 py-1 text-[11px] text-amber-800 font-medium">
                    {overview.widgets.guest_satisfaction.open_complaints} open guest complaints under SLA
                  </div>
                </div>

                {/* Widget 8 & 9: Approval Queue + Alerts */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Action Required</h3>
                    <button
                      type="button"
                      onClick={() => onNavigate("gm:approvals")}
                      className="text-[10.5px] font-semibold text-[#00687f] hover:underline cursor-pointer"
                    >
                      Open Queue
                    </button>
                  </div>
                  <div className="space-y-1.5">
                    <div
                      onClick={() => onNavigate("gm:approvals")}
                      className="flex items-center justify-between rounded-[3px] bg-blue-50 border border-blue-200 px-2.5 py-1.5 text-xs cursor-pointer hover:bg-blue-100/70"
                    >
                      <span className="font-semibold text-blue-900">Pending Approvals</span>
                      <span className="font-bold text-blue-700">
                        {overview.widgets.approval_queue.pending_count} ({overview.widgets.approval_queue.urgent_count} urgent)
                      </span>
                    </div>
                    <div
                      onClick={() => onNavigate("gm:approvals")}
                      className="flex items-center justify-between rounded-[3px] bg-rose-50 border border-rose-200 px-2.5 py-1.5 text-xs cursor-pointer hover:bg-rose-100/70"
                    >
                      <span className="font-semibold text-rose-900">Open Alerts / Risks</span>
                      <span className="font-bold text-rose-700">
                        {overview.widgets.alerts.open_count} ({overview.widgets.alerts.critical_count} critical)
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              {/* Row 3: Revenue Mix (Dept) + Booking Source Mix */}
              <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">
                    Revenue by Department ({period.toUpperCase()})
                  </h3>
                  <div className="space-y-2">
                    {(overview.widgets.revenue.departments ?? []).map((d: any) => (
                      <div key={d.department} className="space-y-1">
                        <div className="flex items-center justify-between text-xs">
                          <span className="font-medium text-slate-700">{d.department}</span>
                          <span className="font-bold tabular-nums text-slate-900">
                            {fmtMoney(d.amount_cents, currency)}{" "}
                            <span className="font-normal text-slate-500">({d.share_pct}%)</span>
                          </span>
                        </div>
                        <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                          <div
                            className="h-full bg-[#0d223c]"
                            style={{ width: `${Math.min(100, d.share_pct)}%` }}
                          />
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">
                    Booking Source Mix &amp; Net Margin
                  </h3>
                  <div className="space-y-2">
                    {(overview.widgets.booking_sources ?? []).map((s: any) => (
                      <div key={s.source} className="space-y-1">
                        <div className="flex items-center justify-between text-xs">
                          <span className="font-medium text-slate-700">{s.source}</span>
                          <span className="font-bold tabular-nums text-slate-900">
                            {s.share_pct}%{" "}
                            <span className="font-normal text-emerald-700">
                              (Net {s.net_margin_pct}%)
                            </span>
                          </span>
                        </div>
                        <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                          <div
                            className="h-full bg-[#006a4e]"
                            style={{ width: `${Math.min(100, s.share_pct)}%` }}
                          />
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>

              {/* Row 4: VIP/VVIP Guests Today + Live Executive Activity Feed */}
              <div className="grid grid-cols-1 lg:grid-cols-3 gap-3">
                <div className="lg:col-span-2 rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center gap-1.5">
                    <Crown className="h-3.5 w-3.5 text-amber-500" />
                    <h3 className="text-xs font-bold text-slate-800">
                      VIP &amp; VVIP Guests Today — Special Instructions
                    </h3>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left text-xs border-collapse">
                      <thead>
                        <tr className="border-b border-slate-200 bg-slate-50 text-[11px] text-slate-600">
                          <th className="px-2.5 py-1.5 font-semibold whitespace-nowrap">Guest</th>
                          <th className="px-2.5 py-1.5 font-semibold whitespace-nowrap">Tier</th>
                          <th className="px-2.5 py-1.5 font-semibold whitespace-nowrap">Room</th>
                          <th className="px-2.5 py-1.5 font-semibold whitespace-nowrap">ETA</th>
                          <th className="px-2.5 py-1.5 font-semibold whitespace-nowrap">Protocol / Notes</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {(overview.vip_guests_today ?? []).map((v: any, idx: number) => (
                          <tr key={idx} className="hover:bg-slate-50/70">
                            <td className="px-2.5 py-2 font-semibold text-slate-900 whitespace-nowrap">{v.guest_name}</td>
                            <td className="px-2.5 py-2 whitespace-nowrap">
                              <span className="rounded-[2px] bg-amber-50 border border-amber-200 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">
                                {v.tier}
                              </span>
                            </td>
                            <td className="px-2.5 py-2 text-slate-700 whitespace-nowrap">{v.room}</td>
                            <td className="px-2.5 py-2 tabular-nums text-slate-600 whitespace-nowrap">{v.eta}</td>
                            <td className="px-2.5 py-2 text-slate-600 whitespace-nowrap">{v.instruction}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>

                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">Live Executive Activity Feed</h3>
                  <div className="space-y-2">
                    {(overview.live_activity_feed ?? []).map((ev: any, idx: number) => (
                      <div key={idx} className="rounded-[3px] bg-[#F1F3F6] px-2.5 py-2 text-xs">
                        <div className="flex items-center justify-between text-[10.5px] font-semibold">
                          <span className="text-[#0d223c]">{ev.type}</span>
                          <span className="text-slate-500">{ev.time}</span>
                        </div>
                        <p className="mt-0.5 text-[11px] text-slate-700">{ev.message}</p>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ===================== 2. REVENUE & OCCUPANCY ===================== */}
          {section === "gm:revenue" && revOcc && (
            <div className="space-y-3.5">
              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title="Avg Length of Stay"
                  value={`${revOcc.occupancy_metrics.avg_los} nights`}
                  subtitle={`Booking Lead Time: ${revOcc.occupancy_metrics.avg_lead_days} days`}
                  icon={CalendarClock}
                  iconColor="text-[#0d223c]"
                />
                <SummaryCard
                  title="Cancellation Rate"
                  value={`${revOcc.occupancy_metrics.cancellation_rate_pct}%`}
                  subtitle={`No-Show Rate: ${revOcc.occupancy_metrics.no_show_rate_pct}%`}
                  icon={XCircle}
                  iconColor="text-amber-600"
                />
                <SummaryCard
                  title="Out-of-Order Rooms"
                  value={revOcc.occupancy_metrics.ooo_rooms}
                  subtitle="Currently off market"
                  icon={AlertTriangle}
                  iconColor="text-rose-600"
                />
                <SummaryCard
                  title="OOO Lost Revenue (14d)"
                  value={fmtMoney(revOcc.occupancy_metrics.ooo_lost_revenue_cents, currency)}
                  subtitle="Estimated displaced room rev"
                  icon={DollarSign}
                  iconColor="text-rose-600"
                  valueColor="text-rose-700"
                />
              </SummaryCardGrid>

              <DataTable
                data={revOcc.outlet_revenue ?? []}
                rowKey={(r: any) => r.outlet}
                searchPlaceholder="Search outlet or department..."
                searchFilter={(r: any, q) =>
                  r.outlet.toLowerCase().includes(q) || r.department.toLowerCase().includes(q)
                }
                columns={[
                  { key: "outlet", header: "Outlet Name", render: (r: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{r.outlet}</span> },
                  { key: "dept", header: "Department", render: (r: any) => <span className="whitespace-nowrap">{r.department}</span> },
                  { key: "covers", header: "Covers / Appts", align: "right", render: (r: any) => <span className="tabular-nums">{r.covers}</span> },
                  { key: "avg", header: "Avg Check", align: "right", render: (r: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(r.avg_check_cents, currency)}</span> },
                  { key: "rev", header: "Revenue", align: "right", render: (r: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(r.revenue_cents, currency)}</span> },
                  {
                    key: "var",
                    header: "vs Budget",
                    align: "right",
                    render: (r: any) => (
                      <span className={`font-bold tabular-nums ${r.vs_budget_pct >= 0 ? "text-emerald-700" : "text-rose-600"}`}>
                        {r.vs_budget_pct >= 0 ? `+${r.vs_budget_pct}%` : `${r.vs_budget_pct}%`}
                      </span>
                    ),
                  },
                ]}
              />

              <DataTable
                data={revOcc.room_type_performance ?? []}
                rowKey={(r: any) => r.room_type}
                searchPlaceholder="Search room type..."
                searchFilter={(r: any, q) => r.room_type.toLowerCase().includes(q)}
                columns={[
                  { key: "type", header: "Room Type", render: (r: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{r.room_type}</span> },
                  { key: "rooms", header: "Inventory", align: "right", render: (r: any) => <span className="tabular-nums">{r.rooms}</span> },
                  { key: "occ", header: "Occupancy %", align: "right", render: (r: any) => <span className="font-bold tabular-nums text-[#006a4e]">{r.occ_pct}%</span> },
                  { key: "adr", header: "ADR", align: "right", render: (r: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(r.adr_cents, currency)}</span> },
                  { key: "revpar", header: "RevPAR", align: "right", render: (r: any) => <span className="font-semibold tabular-nums whitespace-nowrap">{fmtMoney(r.revpar_cents, currency)}</span> },
                  { key: "revpor", header: "RevPOR", align: "right", render: (r: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(r.revpor_cents, currency)}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 3. FORECAST, BUDGET & CHANNELS ===================== */}
          {section === "gm:forecast" && forecastData && (
            <div className="space-y-3.5">
              {/* Budget Version Header */}
              {forecastData.budget && (
                <div className="rounded-[3px] bg-white px-4 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                  <div>
                    <span className="font-bold text-slate-900">{forecastData.budget.name}</span>
                    <span className="ml-2 rounded-[2px] bg-blue-50 border border-blue-200 px-1.5 py-0.5 text-[10px] font-bold text-blue-700">
                      Version {forecastData.budget.version}
                    </span>
                    <span className="ml-2 text-slate-500">{forecastData.budget.notes}</span>
                  </div>
                  <span className="text-[11px] font-semibold text-emerald-700">
                    Approved by: {forecastData.budget.approved_by}
                  </span>
                </div>
              )}

              {/* AI Scenarios Table */}
              <DataTable
                data={forecastData.forecasts ?? []}
                rowKey={(f: any) => String(f.id)}
                searchPlaceholder="Filter 30/90-day scenario..."
                searchFilter={(f: any, q) => f.scenario.toLowerCase().includes(q)}
                columns={[
                  { key: "horizon", header: "Horizon", render: (f: any) => <span className="font-semibold whitespace-nowrap">Next {f.horizon_days} Days</span> },
                  { key: "scenario", header: "Scenario", render: (f: any) => <span className="uppercase text-[11px] font-bold text-[#0d223c]">{f.scenario}</span> },
                  { key: "otb", header: "OTB Rooms", align: "right", render: (f: any) => <span className="tabular-nums">{f.on_the_books_rooms}</span> },
                  { key: "pickup", header: "Est. Pickup", align: "right", render: (f: any) => <span className="tabular-nums text-emerald-700">+{f.pickup_rooms}</span> },
                  { key: "occ", header: "AI Occ %", align: "right", render: (f: any) => <span className="font-bold tabular-nums">{f.predicted_occupancy_pct}%</span> },
                  { key: "adr", header: "AI ADR", align: "right", render: (f: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(f.predicted_adr_cents, currency)}</span> },
                  { key: "rev", header: "Forecast Revenue", align: "right", render: (f: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(f.predicted_revenue_cents, currency)}</span> },
                  { key: "conf", header: "Confidence", align: "right", render: (f: any) => <span className="tabular-nums text-slate-600">{f.confidence_pct}%</span> },
                ]}
              />

              {/* Budget vs Actual Table */}
              <DataTable
                data={forecastData.budget_lines ?? []}
                rowKey={(b: any) => String(b.id)}
                searchPlaceholder="Search department budget line..."
                searchFilter={(b: any, q) => b.department.toLowerCase().includes(q)}
                columns={[
                  { key: "dept", header: "Department", render: (b: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{b.department}</span> },
                  { key: "target", header: "Budget Revenue", align: "right", render: (b: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(b.revenue_target_cents, currency)}</span> },
                  { key: "actual", header: "Actual Revenue", align: "right", render: (b: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(b.actual_revenue_cents, currency)}</span> },
                  {
                    key: "var",
                    header: "Variance",
                    align: "right",
                    render: (b: any) => {
                      const diff = b.actual_revenue_cents - b.revenue_target_cents;
                      return (
                        <span className={`font-bold tabular-nums whitespace-nowrap ${diff >= 0 ? "text-emerald-700" : "text-rose-600"}`}>
                          {diff >= 0 ? "+" : ""}
                          {fmtMoney(diff, currency)}
                        </span>
                      );
                    },
                  },
                  { key: "note", header: "Variance Commentary", render: (b: any) => <span className="text-slate-600 whitespace-nowrap">{b.variance_note}</span> },
                ]}
              />

              {/* Channel & Source Net Margin Table */}
              <DataTable
                data={forecastData.channels ?? []}
                rowKey={(c: any) => c.channel}
                searchPlaceholder="Search channel (Direct, Booking.com, Corporate)..."
                searchFilter={(c: any, q) => c.channel.toLowerCase().includes(q)}
                columns={[
                  { key: "channel", header: "Channel / Source", render: (c: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{c.channel}</span> },
                  { key: "bookings", header: "Bookings", align: "right", render: (c: any) => <span className="tabular-nums">{c.bookings}</span> },
                  { key: "gross", header: "Gross Revenue", align: "right", render: (c: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(c.gross_revenue_cents, currency)}</span> },
                  { key: "comm", header: "Commission %", align: "right", render: (c: any) => <span className="tabular-nums text-rose-600">{c.commission_pct}%</span> },
                  { key: "net", header: "Net Revenue", align: "right", render: (c: any) => <span className="font-bold tabular-nums text-[#006a4e] whitespace-nowrap">{fmtMoney(c.net_revenue_cents, currency)}</span> },
                  { key: "adr", header: "Avg ADR", align: "right", render: (c: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(c.adr_cents, currency)}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 4. DEPARTMENT PERFORMANCE & GOP ===================== */}
          {section === "gm:departments" && deptGop && (
            <div className="space-y-3.5">
              {!deptGop.sensitive_finance_visible && (
                <div className="rounded-[3px] border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
                  Sensitive financial figures (Payroll, GOP, Net Margin) are masked for your current role.
                </div>
              )}

              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title="Total Revenue (14d)"
                  value={fmtMoney(deptGop.cost_and_gop.total_revenue_cents, currency)}
                  subtitle="Night-audit verified"
                  icon={DollarSign}
                  iconColor="text-[#0d223c]"
                />
                <SummaryCard
                  title="GOP & Margin"
                  value={fmtMoney(deptGop.cost_and_gop.gop_cents, currency)}
                  subtitle={
                    deptGop.cost_and_gop.gop_margin_pct !== null
                      ? `GOP Margin: ${deptGop.cost_and_gop.gop_margin_pct}%`
                      : "Restricted"
                  }
                  icon={TrendingUp}
                  iconColor="text-[#006a4e]"
                  valueColor="text-[#006a4e]"
                />
                <SummaryCard
                  title="Payroll Cost"
                  value={fmtMoney(deptGop.cost_and_gop.payroll_cents, currency)}
                  subtitle={
                    deptGop.cost_and_gop.payroll_pct_of_rev !== null
                      ? `${deptGop.cost_and_gop.payroll_pct_of_rev}% of Total Revenue`
                      : "Restricted"
                  }
                  icon={UserCheck}
                  iconColor="text-blue-600"
                />
                <SummaryCard
                  title="Energy & Utilities"
                  value={fmtMoney(deptGop.cost_and_gop.utility_cents, currency)}
                  subtitle={`${deptGop.cost_and_gop.utility_pct_of_rev}% of Total Revenue`}
                  icon={Layers}
                  iconColor="text-amber-600"
                />
              </SummaryCardGrid>

              <DataTable
                data={deptGop.scorecards ?? []}
                rowKey={(s: any) => s.department}
                searchPlaceholder="Search department KPI..."
                searchFilter={(s: any, q) => s.department.toLowerCase().includes(q) || s.kpi.toLowerCase().includes(q)}
                columns={[
                  { key: "dept", header: "Department", render: (s: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{s.department}</span> },
                  { key: "kpi", header: "Primary KPI", render: (s: any) => <span className="whitespace-nowrap">{s.kpi}</span> },
                  { key: "target", header: "Target", align: "right", render: (s: any) => <span className="tabular-nums text-slate-600 whitespace-nowrap">{s.target}</span> },
                  { key: "actual", header: "Actual", align: "right", render: (s: any) => <span className="font-bold tabular-nums text-slate-900 whitespace-nowrap">{s.actual}</span> },
                  { key: "sec", header: "Operational Context", render: (s: any) => <span className="text-slate-600 whitespace-nowrap">{s.secondary}</span> },
                  {
                    key: "status",
                    header: "Status",
                    align: "center",
                    render: (s: any) => (
                      <span
                        className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${
                          s.status === "on_track"
                            ? "bg-emerald-50 text-emerald-700 border border-emerald-200"
                            : "bg-amber-50 text-amber-700 border border-amber-200"
                        }`}
                      >
                        {s.status.replace("_", " ")}
                      </span>
                    ),
                  },
                ]}
              />

              <DataTable
                data={deptGop.department_pl ?? []}
                rowKey={(p: any) => p.department}
                searchPlaceholder="Search division P&L..."
                searchFilter={(p: any, q) => p.department.toLowerCase().includes(q)}
                columns={[
                  { key: "dept", header: "Division", render: (p: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{p.department}</span> },
                  { key: "rev", header: "Revenue", align: "right", render: (p: any) => <span className="font-semibold tabular-nums whitespace-nowrap">{fmtMoney(p.revenue_cents, currency)}</span> },
                  { key: "cost", header: "Direct Cost", align: "right", render: (p: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(p.cost_cents, currency)}</span> },
                  { key: "margin", header: "Dept Profit Margin", align: "right", render: (p: any) => <span className="font-bold text-[#006a4e] tabular-nums">{p.margin_pct !== null ? `${p.margin_pct}%` : "Restricted"}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 5. GUEST SATISFACTION ===================== */}
          {section === "gm:guest" && guestSat && (
            <div className="space-y-3.5">
              <SummaryCardGrid columns={4}>
                <SummaryCard title="Overall Rating" value={`${guestSat.summary.overall_rating} / 5.0`} subtitle="TripAdvisor, Google & Booking" icon={Star} iconColor="text-amber-500" />
                <SummaryCard title="Net Promoter (NPS)" value={`+${guestSat.summary.nps}`} subtitle="Top quartile luxury benchmark" icon={HeartHandshake} iconColor="text-[#006a4e]" valueColor="text-[#006a4e]" />
                <SummaryCard title="Avg Complaint SLA" value={`${guestSat.summary.avg_complaint_resolution_min} min`} subtitle={`Response Rate: ${guestSat.summary.response_rate_pct}%`} icon={Clock} iconColor="text-blue-600" />
                <SummaryCard title="Negative Reviews (7d)" value={guestSat.summary.negative_reviews_7d} subtitle="Flagged for GM follow-up" icon={AlertTriangle} iconColor="text-rose-600" valueColor="text-rose-700" />
              </SummaryCardGrid>

              <DataTable
                data={guestSat.reviews ?? []}
                rowKey={(r: any, idx?: number) => `${r.platform}-${r.guest}-${idx}`}
                searchPlaceholder="Search guest review or platform..."
                searchFilter={(r: any, q) => r.guest.toLowerCase().includes(q) || r.platform.toLowerCase().includes(q) || r.comment.toLowerCase().includes(q)}
                columns={[
                  { key: "platform", header: "Platform", render: (r: any) => <span className="font-semibold text-[#0d223c] whitespace-nowrap">{r.platform}</span> },
                  { key: "guest", header: "Guest", render: (r: any) => <span className="font-medium text-slate-900 whitespace-nowrap">{r.guest}</span> },
                  { key: "rating", header: "Rating", align: "right", render: (r: any) => <span className="font-bold tabular-nums">{r.rating}</span> },
                  {
                    key: "sentiment",
                    header: "Sentiment",
                    align: "center",
                    render: (r: any) => (
                      <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${r.sentiment === "positive" ? "bg-emerald-50 text-emerald-700 border border-emerald-200" : "bg-rose-50 text-rose-700 border border-rose-200"}`}>
                        {r.sentiment}
                      </span>
                    ),
                  },
                  { key: "comment", header: "Review Excerpt", render: (r: any) => <span className="text-slate-600 whitespace-nowrap">{r.comment}</span> },
                  { key: "date", header: "Date", render: (r: any) => <span className="tabular-nums text-slate-500 whitespace-nowrap">{r.date}</span> },
                ]}
              />

              <DataTable
                data={guestSat.complaints ?? []}
                rowKey={(c: any) => c.ticket}
                searchPlaceholder="Search complaint ticket..."
                searchFilter={(c: any, q) => c.ticket.toLowerCase().includes(q) || c.issue.toLowerCase().includes(q)}
                columns={[
                  { key: "ticket", header: "Ticket", render: (c: any) => <span className="font-mono font-bold text-slate-900 whitespace-nowrap">{c.ticket}</span> },
                  { key: "dept", header: "Department", render: (c: any) => <span className="whitespace-nowrap">{c.department}</span> },
                  { key: "room", header: "Room", render: (c: any) => <span className="tabular-nums">#{c.room}</span> },
                  { key: "issue", header: "Issue Summary", render: (c: any) => <span className="text-slate-700 whitespace-nowrap">{c.issue}</span> },
                  { key: "sla", header: "Resolution (min)", align: "right", render: (c: any) => <span className="tabular-nums">{c.sla_min}m</span> },
                  {
                    key: "status",
                    header: "Status",
                    align: "center",
                    render: (c: any) => (
                      <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${c.status === "resolved" ? "bg-emerald-50 text-emerald-700" : "bg-amber-50 text-amber-700"}`}>
                        {c.status}
                      </span>
                    ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 6. APPROVALS & ALERTS ===================== */}
          {section === "gm:approvals" && approvalsData && (
            <div className="space-y-3.5">
              {/* Decision Reason Bar when deciding */}
              {decidingId && (
                <div className="rounded-[3px] border border-blue-200 bg-blue-50 p-3 flex flex-wrap items-center gap-2">
                  <span className="text-xs font-bold text-blue-900">
                    Audit Reason for Approval #{decidingId}:
                  </span>
                  <input
                    type="text"
                    value={decisionReason}
                    onChange={(e) => setDecisionReason(e.target.value)}
                    placeholder="Enter reason (logged permanently in audit_logs)..."
                    className="flex-1 min-w-[240px] h-8 rounded-[3px] border border-blue-300 bg-white px-2.5 text-xs focus:outline-none focus:ring-0"
                  />
                  <button
                    type="button"
                    onClick={() => void handleApprovalDecision(decidingId, "approved")}
                    className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer hover:bg-[#005740]"
                  >
                    Confirm Approve
                  </button>
                  <button
                    type="button"
                    onClick={() => void handleApprovalDecision(decidingId, "rejected")}
                    className="h-8 rounded-[3px] bg-rose-600 px-3 text-xs font-semibold text-white cursor-pointer hover:bg-rose-700"
                  >
                    Confirm Reject
                  </button>
                  <button
                    type="button"
                    onClick={() => setDecidingId(null)}
                    className="h-8 rounded-[3px] border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 cursor-pointer"
                  >
                    Cancel
                  </button>
                </div>
              )}

              {/* Approvals Queue */}
              <DataTable
                data={(approvalsData.approvals ?? []) as ApprovalItem[]}
                rowKey={(a) => String(a.id)}
                searchPlaceholder="Search approval request, code, or department..."
                searchFilter={(a, q) =>
                  a.title.toLowerCase().includes(q) ||
                  a.reference_code.toLowerCase().includes(q) ||
                  a.department.toLowerCase().includes(q)
                }
                columns={[
                  { key: "ref", header: "Ref", render: (a) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{a.reference_code}</span> },
                  { key: "type", header: "Type", render: (a) => <span className="uppercase text-[10.5px] font-semibold whitespace-nowrap">{a.request_type.replace("_", " ")}</span> },
                  { key: "title", header: "Request", render: (a) => <span className="font-medium text-slate-900 whitespace-nowrap">{a.title}</span> },
                  { key: "by", header: "Requested By", render: (a) => <span className="text-slate-600 whitespace-nowrap">{a.requested_by_name}</span> },
                  { key: "amt", header: "Amount", align: "right", render: (a) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(a.amount_cents, a.currency)}</span> },
                  {
                    key: "status",
                    header: "Status",
                    align: "center",
                    render: (a) => (
                      <span
                        className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${
                          a.status === "approved"
                            ? "bg-emerald-50 text-emerald-700"
                            : a.status === "rejected"
                              ? "bg-rose-50 text-rose-700"
                              : "bg-amber-50 text-amber-700"
                        }`}
                      >
                        {a.status}
                      </span>
                    ),
                  },
                  {
                    key: "act",
                    header: "Decision",
                    align: "center",
                    render: (a) =>
                      a.status === "pending" ? (
                        <button
                          type="button"
                          onClick={() => {
                            setDecidingId(a.id);
                            setDecisionReason("");
                          }}
                          className="rounded-[3px] bg-[#0d223c] px-2.5 py-1 text-[11px] font-semibold text-white cursor-pointer hover:bg-[#163458] whitespace-nowrap"
                        >
                          Review &amp; Decide
                        </button>
                      ) : (
                        <span className="text-[11px] text-slate-400">Logged</span>
                      ),
                  },
                ]}
              />

              {/* Alerts & Exceptions */}
              <DataTable
                data={(approvalsData.alerts ?? []) as AlertItem[]}
                rowKey={(al) => String(al.id)}
                searchPlaceholder="Search alerts, overbooking, anomaly, license..."
                searchFilter={(al, q) => al.title.toLowerCase().includes(q) || al.category.toLowerCase().includes(q)}
                columns={[
                  {
                    key: "sev",
                    header: "Severity",
                    render: (al) => (
                      <span
                        className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${
                          al.severity === "critical"
                            ? "bg-rose-100 text-rose-800"
                            : al.severity === "high"
                              ? "bg-amber-100 text-amber-800"
                              : "bg-slate-100 text-slate-700"
                        }`}
                      >
                        {al.severity}
                      </span>
                    ),
                  },
                  { key: "cat", header: "Category", render: (al) => <span className="capitalize whitespace-nowrap">{al.category}</span> },
                  { key: "title", header: "Exception / Alert", render: (al) => <span className="font-semibold text-slate-900 whitespace-nowrap">{al.title}</span> },
                  { key: "val", header: "Metric", align: "right", render: (al) => <span className="font-bold tabular-nums whitespace-nowrap">{al.metric_value}</span> },
                  { key: "status", header: "Status", align: "center", render: (al) => <span className="uppercase text-[10.5px] font-semibold">{al.status}</span> },
                  {
                    key: "action",
                    header: "Action",
                    align: "center",
                    render: (al) =>
                      al.status !== "resolved" ? (
                        <div className="inline-flex gap-1">
                          {al.status === "open" && (
                            <button
                              type="button"
                              onClick={() => void handleAlertStatus(al.id, "acknowledged")}
                              className="rounded-[2px] border border-slate-300 bg-white px-2 py-0.5 text-[10.5px] font-semibold text-slate-700 cursor-pointer hover:bg-slate-50"
                            >
                              Ack
                            </button>
                          )}
                          <button
                            type="button"
                            onClick={() => void handleAlertStatus(al.id, "resolved")}
                            className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer hover:bg-[#005740]"
                          >
                            Resolve
                          </button>
                        </div>
                      ) : (
                        <span className="text-[11px] text-emerald-700 font-semibold">Resolved</span>
                      ),
                  },
                ]}
              />

              {/* Approval Delegations */}
              <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                <div className="flex items-center justify-between">
                  <h3 className="text-xs font-bold text-slate-800">
                    Out-of-Office Approval Delegations
                  </h3>
                  <button
                    type="button"
                    onClick={() => setShowDelegationForm((p) => !p)}
                    className="h-7 rounded-[3px] bg-[#0d223c] px-2.5 text-[11px] font-semibold text-white inline-flex items-center gap-1 cursor-pointer"
                  >
                    <Plus className="h-3 w-3" />
                    Add Delegation
                  </button>
                </div>

                {showDelegationForm && (
                  <form onSubmit={(e) => void handleCreateDelegation(e)} className="grid grid-cols-1 sm:grid-cols-5 gap-2 border border-slate-200 rounded-[3px] p-2.5">
                    <input required value={delName} onChange={(e) => setDelName(e.target.value)} placeholder="Delegate Name *" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <input required type="date" value={delStart} onChange={(e) => setDelStart(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <input required type="date" value={delEnd} onChange={(e) => setDelEnd(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <input value={delReason} onChange={(e) => setDelReason(e.target.value)} placeholder="Reason (e.g. Annual leave)" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold cursor-pointer">
                      Save Delegation
                    </button>
                  </form>
                )}

                <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                  {(approvalsData.delegations ?? []).map((d: any) => (
                    <div key={d.id} className="rounded-[3px] bg-[#F1F3F6] px-3 py-2 text-xs flex items-center justify-between">
                      <div>
                        <span className="font-bold text-slate-900">{d.delegate_name}</span>
                        <span className="text-slate-500"> · {d.starts_at} to {d.ends_at}</span>
                        <div className="text-[11px] text-slate-600">{d.reason}</div>
                      </div>
                      <span className="rounded-[2px] bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                        Active
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}

          {/* ===================== 7. REPORTS, AI ASSISTANT & MULTI-PROPERTY ===================== */}
          {section === "gm:reports" && reportsData && (
            <div className="space-y-3.5">
              {/* AI Executive Assistant */}
              <div className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Bot className="h-4 w-4 text-[#006a4e]" />
                    <h3 className="text-xs font-bold text-slate-900">
                      AI Executive Assistant &amp; Automated Insights
                    </h3>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {[
                      "Last month spa revenue?",
                      "Which OTA channel has highest commission?",
                      "Current GOP & cost status?",
                    ].map((preset) => (
                      <button
                        key={preset}
                        type="button"
                        onClick={() => void handleAskAi(preset)}
                        className="rounded-[3px] border border-slate-200 bg-[#F1F3F6] px-2 py-0.5 text-[10.5px] font-medium text-slate-700 hover:bg-slate-200 cursor-pointer"
                      >
                        {preset}
                      </button>
                    ))}
                  </div>
                </div>

                <div className="flex gap-2">
                  <input
                    type="text"
                    value={aiQuestion}
                    onChange={(e) => setAiQuestion(e.target.value)}
                    onKeyDown={(e) => {
                      if (e.key === "Enter") void handleAskAi();
                    }}
                    placeholder='Ask in English or Banglish: e.g. "Spa revenue koto?" or "Which channel has highest commission?"'
                    className="flex-1 h-9 rounded-[3px] border border-slate-300 bg-transparent px-3 text-xs focus:outline-none focus:ring-0"
                  />
                  <button
                    type="button"
                    disabled={aiLoading}
                    onClick={() => void handleAskAi()}
                    className="h-9 rounded-[3px] bg-[#006a4e] px-4 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer hover:bg-[#005740]"
                  >
                    <Send className="h-3.5 w-3.5" />
                    {aiLoading ? "Analyzing..." : "Ask AI"}
                  </button>
                </div>

                {aiReply && (
                  <div className="rounded-[3px] border border-emerald-200 bg-emerald-50/70 p-3 text-xs space-y-1">
                    <div className="font-bold text-[#0d223c]">Q: {aiReply.question}</div>
                    <div className="text-slate-800">{aiReply.answer}</div>
                    <div className="font-semibold text-[#006a4e]">
                      Recommendation: {aiReply.recommendation}
                    </div>
                  </div>
                )}

                <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                  {(reportsData.auto_insights ?? []).map((ins: any, idx: number) => (
                    <div key={idx} className="rounded-[3px] bg-[#F1F3F6] p-2.5 text-xs space-y-1">
                      <div className="font-bold text-slate-900">{ins.title}</div>
                      <p className="text-[11px] text-slate-600">{ins.detail}</p>
                    </div>
                  ))}
                </div>
              </div>

              {/* Multi-Property Side-by-Side Comparison & Ranking */}
              <DataTable
                data={reportsData.multi_property ?? []}
                rowKey={(mp: any) => String(mp.property_id)}
                searchPlaceholder="Compare properties side-by-side..."
                searchFilter={(mp: any, q) => mp.name.toLowerCase().includes(q) || mp.city.toLowerCase().includes(q)}
                columns={[
                  { key: "name", header: "Property (Ranked by RevPAR)", render: (mp: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{mp.name}</span> },
                  { key: "city", header: "City / TZ", render: (mp: any) => <span className="text-slate-600 whitespace-nowrap">{mp.city} ({mp.timezone})</span> },
                  { key: "occ", header: "Occupancy %", align: "right", render: (mp: any) => <span className="font-bold tabular-nums text-[#006a4e]">{mp.occupancy_pct}%</span> },
                  { key: "adr", header: "ADR", align: "right", render: (mp: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(mp.adr_cents, mp.currency)}</span> },
                  { key: "revpar", header: "RevPAR", align: "right", render: (mp: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(mp.revpar_cents, mp.currency)}</span> },
                  { key: "rev", header: "14d Revenue", align: "right", render: (mp: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(mp.revenue_14d_cents, mp.currency)}</span> },
                  { key: "gop", header: "14d GOP", align: "right", render: (mp: any) => <span className="font-semibold tabular-nums whitespace-nowrap">{fmtMoney(mp.gop_14d_cents, mp.currency)}</span> },
                  { key: "rating", header: "Rating", align: "right", render: (mp: any) => <span className="font-bold text-amber-600 tabular-nums">{mp.guest_rating}</span> },
                ]}
              />

              {/* STR Comp Set Benchmarking */}
              <DataTable
                data={reportsData.benchmarks ?? []}
                rowKey={(b: any) => String(b.id)}
                searchPlaceholder="Search STR comp set..."
                searchFilter={(b: any, q) => (b.comp_set_name ?? "").toLowerCase().includes(q)}
                columns={[
                  { key: "prop", header: "Property", render: (b: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{b.property_name ?? "Flagship"}</span> },
                  { key: "comp", header: "STR Comp Set", render: (b: any) => <span className="text-slate-600 whitespace-nowrap">{b.comp_set_name}</span> },
                  { key: "occ", header: "Hotel vs Comp Occ", align: "right", render: (b: any) => <span className="tabular-nums whitespace-nowrap">{b.hotel_occ_pct}% / {b.comp_occ_pct}%</span> },
                  { key: "mpi", header: "MPI Index", align: "right", render: (b: any) => <span className="font-bold tabular-nums text-blue-700">{b.mpi_index}</span> },
                  { key: "ari", header: "ARI Index", align: "right", render: (b: any) => <span className="font-bold tabular-nums text-blue-700">{b.ari_index}</span> },
                  { key: "rgi", header: "RGI Index", align: "right", render: (b: any) => <span className={`font-bold tabular-nums ${Number(b.rgi_index) >= 100 ? "text-emerald-700" : "text-rose-600"}`}>{b.rgi_index}</span> },
                ]}
              />

              {/* Scheduled Reports */}
              <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-1.5">
                    <FileSpreadsheet className="h-3.5 w-3.5 text-[#0d223c]" />
                    <h3 className="text-xs font-bold text-slate-800">
                      Automated Executive Reports &amp; Delivery Schedules (Email / WhatsApp)
                    </h3>
                  </div>
                  <button
                    type="button"
                    onClick={() => setShowScheduleForm((p) => !p)}
                    className="h-7 rounded-[3px] bg-[#0d223c] px-2.5 text-[11px] font-semibold text-white inline-flex items-center gap-1 cursor-pointer"
                  >
                    <Plus className="h-3 w-3" />
                    Schedule Report
                  </button>
                </div>

                {showScheduleForm && (
                  <form onSubmit={(e) => void handleCreateSchedule(e)} className="grid grid-cols-1 sm:grid-cols-6 gap-2 border border-slate-200 rounded-[3px] p-2.5">
                    <input required value={schedName} onChange={(e) => setSchedName(e.target.value)} placeholder="Report Name *" className="sm:col-span-2 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <select value={schedChannel} onChange={(e) => setSchedChannel(e.target.value as "email" | "whatsapp")} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="email">Email</option>
                      <option value="whatsapp">WhatsApp</option>
                    </select>
                    <select value={schedFreq} onChange={(e) => setSchedFreq(e.target.value as "daily" | "weekly" | "monthly")} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="daily">Daily (07:30)</option>
                      <option value="weekly">Weekly</option>
                      <option value="monthly">Monthly</option>
                    </select>
                    <input required value={schedRecipient} onChange={(e) => setSchedRecipient(e.target.value)} placeholder="Email or WhatsApp *" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold cursor-pointer">
                      Create Schedule
                    </button>
                  </form>
                )}

                <DataTable
                  data={reportsData.reports ?? []}
                  rowKey={(r: any) => String(r.id)}
                  searchPlaceholder="Search scheduled report..."
                  searchFilter={(r: any, q) => r.name.toLowerCase().includes(q)}
                  columns={[
                    { key: "code", header: "Code", render: (r: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{r.code}</span> },
                    { key: "name", header: "Report Name", render: (r: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{r.name}</span> },
                    { key: "channel", header: "Channel", render: (r: any) => <span className="uppercase text-[10.5px] font-bold text-blue-700">{r.channel ?? "email"}</span> },
                    { key: "freq", header: "Schedule", render: (r: any) => <span className="capitalize whitespace-nowrap">{r.frequency ?? "daily"} @ {r.run_time ?? "07:30"}</span> },
                    { key: "fmt", header: "Format", align: "center", render: (r: any) => <span className="uppercase text-[10.5px] font-semibold">{r.format ?? "pdf"}</span> },
                    { key: "status", header: "Active", align: "center", render: (r: any) => <span className="rounded-[2px] bg-emerald-50 text-emerald-700 px-2 py-0.5 text-[10px] font-bold">ACTIVE</span> },
                  ]}
                />
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}

