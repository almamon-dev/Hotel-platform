"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  CalendarCheck,
  Car,
  CheckCircle2,
  DollarSign,
  Dumbbell,
  PartyPopper,
  Plus,
  ShieldAlert,
  Sparkles,
  Users,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { apiRequest } from "@/services/auth.service";

export type LeisureSection =
  | "lei:overview"
  | "lei:spa"
  | "lei:events"
  | "lei:transport"
  | "lei:gym"
  | "lei:audit";

interface LeisureWorkspaceProps {
  section: LeisureSection;
  onNavigate: (tab: LeisureSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

export function LeisureWorkspace({ section, onNavigate }: LeisureWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [deptFilter, setDeptFilter] = useState<"all" | "spa" | "events" | "transport" | "gym">("all");

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [spaData, setSpaData] = useState<Record<string, any> | null>(null);
  const [eventsData, setEventsData] = useState<Record<string, any> | null>(null);
  const [transportData, setTransportData] = useState<Record<string, any> | null>(null);
  const [gymData, setGymData] = useState<Record<string, any> | null>(null);
  const [auditData, setAuditData] = useState<Record<string, any> | null>(null);

  // Quick Slot Booking form
  const [bkDept, setBkDept] = useState<"spa" | "events" | "transport" | "gym">("spa");
  const [bkResId, setBkResId] = useState("");
  const [bkGuest, setBkGuest] = useState("");
  const [bkService, setBkService] = useState("");
  const [bkStart, setBkStart] = useState("16:00");
  const [bkEnd, setBkEnd] = useState("17:00");
  const [bkHealthSigned, setBkHealthSigned] = useState(true);

  const showNotice = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3500);
  };

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "lei:overview") {
        const res = await apiRequest<Record<string, any>>(`/api/v1/leisure/overview?department=${deptFilter}`);
        setOverview(res);
        if (res.resources?.length) setBkResId((p) => p || String(res.resources[0].id));
      } else if (section === "lei:spa") {
        setSpaData(await apiRequest("/api/v1/leisure/spa"));
      } else if (section === "lei:events") {
        setEventsData(await apiRequest("/api/v1/leisure/events"));
      } else if (section === "lei:transport") {
        setTransportData(await apiRequest("/api/v1/leisure/transport"));
      } else if (section === "lei:gym") {
        setGymData(await apiRequest("/api/v1/leisure/gym"));
      } else if (section === "lei:audit") {
        setAuditData(await apiRequest("/api/v1/leisure/audit-logs"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load leisure data");
    } finally {
      setLoading(false);
    }
  }, [section, deptFilter]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleBookSlot(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    const today = new Date().toISOString().slice(0, 10);
    try {
      await apiRequest("/api/v1/leisure/bookings", {
        method: "POST",
        body: JSON.stringify({
          department: bkDept,
          resource_id: Number(bkResId),
          guest_type: "in_house",
          room_no: "802",
          guest_name: bkGuest.trim() || "Walk-In Guest",
          service_name: bkService.trim() || "Scheduled Session",
          start_utc: `${today} ${bkStart}:00`,
          end_utc: `${today} ${bkEnd}:00`,
          amount_cents: 500000,
          health_form_signed: bkHealthSigned,
        }),
      });
      setBkGuest("");
      setBkService("");
      showNotice("Resource slot booked (UTC overlap & compliance checks passed).");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Booking rejected");
    }
  }

  async function handleToggleLifeguard(poolId: number) {
    setError(null);
    try {
      setGymData(await apiRequest(`/api/v1/leisure/gym/pool/${poolId}/toggle-lifeguard`, { method: "POST" }));
      showNotice("Pool lifeguard safety status updated.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to update pool status");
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
          {Array.from({ length: 6 }).map((_, i) => (
            <div key={i} className="h-24 animate-pulse rounded-[3px] border border-slate-200 bg-white" />
          ))}
        </div>
      ) : null}

      {/* 1. UNIFIED OVERVIEW (Filterable across Spa, Events, Transport, Gym) */}
      {!loading && section === "lei:overview" && overview && (
        <div className="space-y-4">
          <div className="flex flex-wrap items-center gap-2">
            {(["all", "spa", "events", "transport", "gym"] as const).map((d) => (
              <Button
                key={d}
                size="sm"
                variant={deptFilter === d ? "default" : "outline"}
                onClick={() => setDeptFilter(d)}
                className="capitalize"
              >
                {d === "all" ? "All 4 Departments" : d}
              </Button>
            ))}
          </div>

          <SummaryCardGrid>
            <SummaryCard
              title="Today's Bookings"
              value={String(overview.today_bookings?.total ?? 0)}
              subtitle={`Confirmed: ${overview.today_bookings?.confirmed ?? 0} • Cancelled: ${overview.today_bookings?.cancelled ?? 0}`}
              icon={CalendarCheck}
            />
            <SummaryCard
              title="Resource Utilisation"
              value={`${overview.utilisation_pct ?? 0}%`}
              subtitle="Rooms, Therapists, Halls, Fleet, Trainers"
              icon={Sparkles}
            />
            <SummaryCard
              title="Today's Ancillary Revenue"
              value={fmtMoney(overview.today_revenue_cents)}
              subtitle={`In-house: ${overview.guest_split?.in_house ?? 0} • External/Member: ${overview.guest_split?.external_member ?? 0}`}
              icon={DollarSign}
            />
            <SummaryCard
              title="Pending Proposals & Alerts"
              value={`${overview.pending_tasks ?? 0} Pending`}
              subtitle={`${(overview.alerts ?? []).length} safety/expiry alerts`}
              icon={ShieldAlert}
            />
          </SummaryCardGrid>

          {/* Unified Time-Slot Resource Booking Form */}
          <form onSubmit={handleBookSlot} className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
            <h3 className="text-sm font-semibold text-slate-900">
              Book Resource Time-Slot (UTC Overlap &amp; Compliance Guarded)
            </h3>
            <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
              <select value={bkDept} onChange={(e) => setBkDept(e.target.value as any)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                <option value="spa">Spa &amp; Wellness</option>
                <option value="events">Events &amp; Banquet</option>
                <option value="transport">Transport</option>
                <option value="gym">Gym &amp; Pool</option>
              </select>
              <select value={bkResId} onChange={(e) => setBkResId(e.target.value)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                {(overview.resources ?? []).map((r: any) => (
                  <option key={r.id} value={r.id}>{r.code} — {r.name}</option>
                ))}
              </select>
              <input type="text" required placeholder="Guest Name *" value={bkGuest} onChange={(e) => setBkGuest(e.target.value)} className="rounded-md border border-slate-300 px-3 py-2 text-xs" />
              <input type="text" required placeholder="Service / Package *" value={bkService} onChange={(e) => setBkService(e.target.value)} className="rounded-md border border-slate-300 px-3 py-2 text-xs" />
              <input type="time" value={bkStart} onChange={(e) => setBkStart(e.target.value)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
              <input type="time" value={bkEnd} onChange={(e) => setBkEnd(e.target.value)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs" />
            </div>
            <div className="flex flex-wrap items-center justify-between gap-3">
              <label className="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" checked={bkHealthSigned} onChange={(e) => setBkHealthSigned(e.target.checked)} />
                Spa Health Questionnaire &amp; Contraindication Signed
              </label>
              <Button type="submit" size="sm">
                <Plus className="mr-1 h-3.5 w-3.5" />
                Book UTC Slot
              </Button>
            </div>
          </form>

          <DataTable
            columns={[
              { key: "booking_ref", header: "Ref", render: (r: any) => r.booking_ref },
              { key: "department", header: "Dept", render: (r: any) => String(r.department).toUpperCase() },
              { key: "guest_name", header: "Guest / Client", render: (r: any) => r.guest_name },
              { key: "service_name", header: "Service", render: (r: any) => r.service_name },
              { key: "start_utc", header: "Start (UTC)", render: (r: any) => r.start_utc },
              { key: "end_utc", header: "End (UTC)", render: (r: any) => r.end_utc },
              { key: "amount_cents", header: "Charge", render: (r: any) => fmtMoney(r.amount_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(overview.bookings ?? []) as any[]}
            emptyTitle="No resource bookings."
          />
        </div>
      )}

      {/* 2. SPA & WELLNESS */}
      {!loading && section === "lei:spa" && spaData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Treatment Menu &amp; Contraindications</h3>
          <DataTable
            columns={[
              { key: "code", header: "Code", render: (r: any) => r.code },
              { key: "name", header: "Treatment", render: (r: any) => r.name },
              { key: "category", header: "Category", render: (r: any) => r.category },
              { key: "duration_mins", header: "Duration (+Buffer)", render: (r: any) => `${r.duration_mins}m (+${r.buffer_mins}m)` },
              { key: "price_cents", header: "Price", render: (r: any) => fmtMoney(r.price_cents) },
              { key: "commission_pct", header: "Therapist Comm.", render: (r: any) => `${r.commission_pct}%` },
              { key: "contraindication", header: "Contraindication", render: (r: any) => r.contraindication ?? "None" },
            ]}
            data={(spaData.treatments ?? []) as any[]}
            emptyTitle="No treatments."
          />

          <h3 className="text-sm font-semibold text-slate-900">Spa Appointments</h3>
          <DataTable
            columns={[
              { key: "booking_ref", header: "Ref", render: (r: any) => r.booking_ref },
              { key: "guest_name", header: "Guest", render: (r: any) => r.guest_name },
              { key: "service_name", header: "Treatment", render: (r: any) => r.service_name },
              { key: "start_utc", header: "Start UTC", render: (r: any) => r.start_utc },
              { key: "health_form_signed", header: "Health Form", render: (r: any) => (r.health_form_signed ? "Signed" : "Missing") },
              { key: "amount_cents", header: "Amount", render: (r: any) => fmtMoney(r.amount_cents) },
            ]}
            data={(spaData.appointments ?? []) as any[]}
            emptyTitle="No spa appointments."
          />
        </div>
      )}

      {/* 3. BANQUET & EVENTS */}
      {!loading && section === "lei:events" && eventsData && (
        <DataTable
          columns={[
            { key: "lead_no", header: "Lead No", render: (r: any) => r.lead_no },
            { key: "client_name", header: "Client / Event", render: (r: any) => r.client_name },
            { key: "event_type", header: "Type", render: (r: any) => r.event_type },
            { key: "venue_name", header: "Venue", render: (r: any) => r.venue_name },
            { key: "event_date", header: "Event Date", render: (r: any) => r.event_date },
            { key: "guest_count", header: "Pax", render: (r: any) => r.guest_count },
            { key: "beo_version", header: "BEO Ver.", render: (r: any) => `v${r.beo_version}` },
            { key: "quoted_cents", header: "Quoted", render: (r: any) => fmtMoney(r.quoted_cents) },
            { key: "advance_paid_cents", header: "Advance Paid", render: (r: any) => fmtMoney(r.advance_paid_cents) },
            { key: "stage", header: "Pipeline Stage", render: (r: any) => r.stage },
          ]}
          data={(eventsData.leads ?? []) as any[]}
          emptyTitle="No event leads."
        />
      )}

      {/* 4. TRANSPORT & CONCIERGE */}
      {!loading && section === "lei:transport" && transportData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Fleet &amp; Chauffeur Compliance</h3>
          <DataTable
            columns={[
              { key: "plate_no", header: "Plate No", render: (r: any) => r.plate_no },
              { key: "model", header: "Vehicle", render: (r: any) => `${r.model} (${r.vehicle_type})` },
              { key: "driver_name", header: "Driver", render: (r: any) => r.driver_name },
              { key: "license_expiry", header: "License Exp.", render: (r: any) => r.license_expiry },
              { key: "fitness_expiry", header: "Fitness Exp.", render: (r: any) => r.fitness_expiry },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(transportData.fleet ?? []) as any[]}
            emptyTitle="No fleet vehicles."
          />

          <h3 className="text-sm font-semibold text-slate-900">Concierge &amp; Dispatch Queue</h3>
          <DataTable
            columns={[
              { key: "req_no", header: "Req No", render: (r: any) => r.req_no },
              { key: "guest_name", header: "Guest", render: (r: any) => r.guest_name },
              { key: "room_no", header: "Room", render: (r: any) => r.room_no ?? "—" },
              { key: "category", header: "Type", render: (r: any) => r.category },
              { key: "details", header: "Details", render: (r: any) => r.details },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(transportData.concierge ?? []) as any[]}
            emptyTitle="No concierge requests."
          />
        </div>
      )}

      {/* 5. GYM, POOL & RECREATION */}
      {!loading && section === "lei:gym" && gymData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Pool Safety, Lifeguard &amp; Water Quality</h3>
          <DataTable
            columns={[
              { key: "pool_name", header: "Pool", render: (r: any) => r.pool_name },
              { key: "lifeguard_name", header: "Lifeguard", render: (r: any) => r.lifeguard_name ?? "None" },
              { key: "water", header: "pH / Cl₂ / Temp", render: (r: any) => `pH ${r.ph_level} • ${r.chlorine_ppm} ppm • ${r.temp_c}°C` },
              { key: "capacity", header: "Occupancy", render: (r: any) => `${r.current_count} / ${r.max_capacity}` },
              { key: "is_open", header: "Pool Status", render: (r: any) => (r.is_open ? "OPEN" : "CLOSED (No Lifeguard)") },
              {
                key: "action",
                header: "Safety Toggle",
                render: (r: any) => (
                  <Button size="sm" variant={r.lifeguard_on_duty ? "outline" : "default"} onClick={() => void handleToggleLifeguard(r.id)}>
                    {r.lifeguard_on_duty ? "Mark Lifeguard Off" : "Assign Lifeguard"}
                  </Button>
                ),
              },
            ]}
            data={(gymData.pools ?? []) as any[]}
            emptyTitle="No pool logs."
          />

          <h3 className="text-sm font-semibold text-slate-900">Gym Memberships</h3>
          <DataTable
            columns={[
              { key: "member_code", header: "Member ID", render: (r: any) => r.member_code },
              { key: "member_name", header: "Name", render: (r: any) => r.member_name },
              { key: "plan_name", header: "Plan", render: (r: any) => r.plan_name },
              { key: "expiry_date", header: "Expiry", render: (r: any) => r.expiry_date },
              { key: "balance_due_cents", header: "Balance Due", render: (r: any) => fmtMoney(r.balance_due_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(gymData.memberships ?? []) as any[]}
            emptyTitle="No memberships."
          />
        </div>
      )}

      {/* 6. AUDIT LOGS */}
      {!loading && section === "lei:audit" && auditData && (
        <DataTable
          columns={[
            { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
            { key: "department", header: "Dept", render: (r: any) => r.department },
            { key: "actor_name", header: "Actor", render: (r: any) => r.actor_name },
            { key: "action", header: "Action", render: (r: any) => r.action },
            { key: "entity_ref", header: "Ref", render: (r: any) => r.entity_ref ?? "—" },
            { key: "summary", header: "Summary", render: (r: any) => r.summary },
          ]}
          data={(auditData.logs ?? []) as any[]}
          emptyTitle="No audit logs."
        />
      )}
    </div>
  );
}

