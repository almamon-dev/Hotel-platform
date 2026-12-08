"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  Award,
  Briefcase,
  Cake,
  CalendarCheck,
  CheckCircle2,
  Clock,
  DollarSign,
  ShieldAlert,
  ShieldCheck,
  UserCheck,
  Users,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { apiRequest } from "@/services/auth.service";

export type HrSection =
  | "hr:overview"
  | "hr:employees"
  | "hr:attendance-roster"
  | "hr:leave"
  | "hr:payroll"
  | "hr:recruitment"
  | "hr:training-compliance"
  | "hr:discipline-welfare"
  | "hr:audit";

interface HrWorkspaceProps {
  section: HrSection;
  onNavigate: (tab: HrSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

function StatusPill({ value }: { value: string | null | undefined }) {
  const raw = String(value ?? "unknown").trim();
  const key = raw.toLowerCase();
  const styleMap: Record<string, string> = {
    open: "bg-emerald-50 text-emerald-700 border-emerald-200",
    active: "bg-emerald-50 text-emerald-700 border-emerald-200",
    approved: "bg-emerald-50 text-emerald-700 border-emerald-200",
    present: "bg-emerald-50 text-emerald-700 border-emerald-200",
    valid: "bg-emerald-50 text-emerald-700 border-emerald-200",
    resolved: "bg-emerald-50 text-emerald-700 border-emerald-200",
    paid: "bg-emerald-50 text-emerald-700 border-emerald-200",
    interviewing: "bg-indigo-50 text-indigo-700 border-indigo-200",
    offered: "bg-sky-50 text-sky-700 border-sky-200",
    scheduled: "bg-sky-50 text-sky-700 border-sky-200",
    pending: "bg-amber-50 text-amber-800 border-amber-200",
    late: "bg-amber-50 text-amber-800 border-amber-200",
    expiring_soon: "bg-amber-50 text-amber-800 border-amber-200",
    under_review: "bg-amber-50 text-amber-800 border-amber-200",
    draft: "bg-slate-100 text-slate-700 border-slate-200",
    closed: "bg-slate-100 text-slate-600 border-slate-200",
    absent: "bg-rose-50 text-rose-700 border-rose-200",
    expired: "bg-rose-50 text-rose-700 border-rose-200",
    rejected: "bg-rose-50 text-rose-700 border-rose-200",
  };
  const cls = styleMap[key] ?? "bg-slate-100 text-slate-700 border-slate-200";
  const label = raw.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
  return (
    <span className={`inline-flex items-center rounded-[3px] border px-2 py-0.5 text-[11px] font-semibold ${cls}`}>
      {label}
    </span>
  );
}

export function HrWorkspace({ section, onNavigate }: HrWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [empData, setEmpData] = useState<Record<string, any> | null>(null);
  const [attData, setAttData] = useState<Record<string, any> | null>(null);
  const [leaveData, setLeaveData] = useState<Record<string, any> | null>(null);
  const [payrollData, setPayrollData] = useState<Record<string, any> | null>(null);
  const [recruitData, setRecruitData] = useState<Record<string, any> | null>(null);
  const [certData, setCertData] = useState<Record<string, any> | null>(null);
  const [discData, setDiscData] = useState<Record<string, any> | null>(null);
  const [auditData, setAuditData] = useState<Record<string, any> | null>(null);

  const showNotice = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3500);
  };

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "hr:overview") {
        setOverview(await apiRequest("/api/v1/hr/overview"));
      } else if (section === "hr:employees") {
        setEmpData(await apiRequest("/api/v1/hr/employees"));
      } else if (section === "hr:attendance-roster") {
        setAttData(await apiRequest("/api/v1/hr/attendance-roster"));
      } else if (section === "hr:leave") {
        setLeaveData(await apiRequest("/api/v1/hr/leave"));
      } else if (section === "hr:payroll") {
        setPayrollData(await apiRequest("/api/v1/hr/payroll"));
      } else if (section === "hr:recruitment") {
        setRecruitData(await apiRequest("/api/v1/hr/recruitment"));
      } else if (section === "hr:training-compliance") {
        setCertData(await apiRequest("/api/v1/hr/training-compliance"));
      } else if (section === "hr:discipline-welfare") {
        setDiscData(await apiRequest("/api/v1/hr/discipline-welfare"));
      } else if (section === "hr:audit") {
        setAuditData(await apiRequest("/api/v1/hr/audit-logs"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load HR data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleApproveLeave(id: number, refreshOverviewToo = false) {
    setError(null);
    try {
      const updated = await apiRequest(`/api/v1/hr/leave/${id}/approve`, { method: "POST" });
      if (refreshOverviewToo) {
        setOverview(await apiRequest("/api/v1/hr/overview"));
      } else {
        setLeaveData(updated as Record<string, any>);
      }
      showNotice("Leave approved and conflicting roster shifts auto-cleared.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Leave approval failed");
    }
  }

  async function handleApprovePayroll(id: number) {
    setError(null);
    try {
      setPayrollData(await apiRequest(`/api/v1/hr/payroll/${id}/approve`, { method: "POST" }));
      showNotice("Payroll approved, locked, and posted to Finance General Ledger.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Payroll approval failed");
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

      {/* 1. OVERVIEW (All 11 HR Widgets) */}
      {!loading && section === "hr:overview" && overview && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard
              title="Active Headcount"
              value={String(overview.headcount?.total ?? 0)}
              subtitle={`Perm: ${overview.headcount?.permanent ?? 0} • Contract: ${overview.headcount?.contract ?? 0} • Probation ending: ${overview.headcount?.probation_ending ?? 0}`}
              icon={Users}
            />
            <SummaryCard
              title="Today's Attendance"
              value={`${overview.attendance_today?.present ?? 0} Present`}
              subtitle={`Late: ${overview.attendance_today?.late ?? 0} • Absent: ${overview.attendance_today?.absent ?? 0} • Leave: ${overview.attendance_today?.on_leave ?? 0}`}
              icon={UserCheck}
            />
            <SummaryCard
              title="Monthly Payroll Status"
              value={String(overview.payroll?.status ?? "draft").toUpperCase()}
              subtitle={`Net: ${fmtMoney(overview.payroll?.total_net_cents)} • Pay Date ${overview.payroll?.pay_date}`}
              icon={DollarSign}
            />
            <SummaryCard
              title="Compliance & Alerts"
              value={`${overview.expiry_alerts_count ?? 0} Expiring`}
              subtitle={`Roster gap: ${overview.roster_shortage_count ?? 0} • Pending leaves: ${overview.pending_leaves_count ?? 0}`}
              icon={ShieldAlert}
            />
          </SummaryCardGrid>

          <div className="grid gap-4 lg:grid-cols-3">
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Overtime &amp; Roster Summary
                </h3>
                <button type="button" onClick={() => onNavigate("hr:attendance-roster")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Attendance &amp; Roster &rarr;
                </button>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Today Overtime Hours</span>
                <span className="font-mono font-semibold">{overview.overtime?.hours ?? 0} hrs</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Monthly Overtime Cost</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.overtime?.cost_cents)}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Manpower Gap vs Approved</span>
                <span className="font-mono font-semibold text-amber-700">{overview.roster_shortage_count ?? 0} open positions</span>
              </div>
            </div>

            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Turnover, Leave &amp; Training
                </h3>
                <button type="button" onClick={() => onNavigate("hr:leave")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Leave Queue &rarr;
                </button>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Monthly Attrition / Turnover</span>
                <span className="font-mono font-semibold">{overview.turnover_pct ?? 0}%</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Pending Leave Requests</span>
                <span className="font-mono font-semibold text-amber-700">{overview.pending_leaves_count ?? 0}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Expiring Certifications</span>
                <span className="font-mono font-semibold text-rose-600">{overview.training_pending_count ?? 0}</span>
              </div>
            </div>

            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Birthdays &amp; Quick Actions
                </h3>
                <Cake className="h-4 w-4 text-indigo-600" />
              </div>
              {(overview.birthdays_today ?? []).length > 0 ? (
                <p className="text-xs text-slate-700">
                  Today&apos;s Birthday: <strong>{(overview.birthdays_today ?? []).join(", ")}</strong>
                </p>
              ) : (
                <p className="text-xs text-slate-500">No staff birthdays today.</p>
              )}
              <div className="flex gap-2 pt-1">
                <Button size="sm" onClick={() => onNavigate("hr:payroll")}>
                  Run / Approve Payroll
                </Button>
                <Button size="sm" variant="outline" onClick={() => onNavigate("hr:employees")}>
                  Staff Directory
                </Button>
              </div>
            </div>
          </div>

          {/* Enterprise Hotel Shift Coverage (24/7 Operations) */}
          {(overview.shift_coverage ?? []).length > 0 && (
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <Clock className="h-4 w-4 text-indigo-600" />
                  <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                    24/7 Shift Coverage — Today&apos;s Roster
                  </h3>
                </div>
                <button
                  type="button"
                  onClick={() => onNavigate("hr:attendance-roster")}
                  className="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer"
                >
                  Manage Shifts &rarr;
                </button>
              </div>
              <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {(overview.shift_coverage ?? []).map((s: any) => (
                  <div
                    key={s.id}
                    className="rounded-[3px] border border-slate-200 bg-slate-50/70 px-3 py-2.5 flex items-center justify-between"
                  >
                    <div>
                      <p className="text-xs font-semibold text-slate-800">{s.name}</p>
                      <p className="text-[11px] text-slate-500 font-mono">
                        {s.start_time} – {s.end_time}
                      </p>
                    </div>
                    <div className="text-right">
                      <span className="inline-flex items-center rounded-[3px] bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700 font-mono">
                        {s.scheduled_count ?? 0}
                      </span>
                      <p className="text-[10px] text-slate-400 mt-0.5 uppercase">{s.shift_type}</p>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* Department Staffing & Live Attendance Matrix + Pending Approvals / Compliance */}
          <div className="grid gap-4 lg:grid-cols-12">
            <div className="lg:col-span-7 rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <Briefcase className="h-4 w-4 text-slate-600" />
                  <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                    Department Staffing &amp; Live Attendance
                  </h3>
                </div>
                <button
                  type="button"
                  onClick={() => onNavigate("hr:employees")}
                  className="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer"
                >
                  All Staff &rarr;
                </button>
              </div>
              {(overview.departments_breakdown ?? []).length === 0 ? (
                <p className="text-xs text-slate-500 py-4 text-center">No departments configured yet.</p>
              ) : (
                <div className="divide-y divide-slate-100">
                  {(overview.departments_breakdown ?? []).map((dept: any) => {
                    const total = Math.max(1, Number(dept.approved_headcount ?? dept.headcount ?? 1));
                    const active = Number(dept.headcount ?? 0);
                    const pct = Math.min(100, Math.round((active / total) * 100));
                    const gap = Math.max(0, Number(dept.approved_headcount ?? 0) - active);
                    return (
                      <div key={dept.id} className="py-2.5 space-y-1.5">
                        <div className="flex items-center justify-between text-xs gap-2">
                          <span className="font-semibold text-slate-800">{dept.name}</span>
                          <div className="flex items-center gap-2 text-[11px] font-mono">
                            <span className="text-emerald-700 font-semibold">{dept.present ?? 0} present</span>
                            {Number(dept.late ?? 0) > 0 && (
                              <span className="text-amber-700">{dept.late} late</span>
                            )}
                            {Number(dept.on_leave ?? 0) > 0 && (
                              <span className="text-sky-700">{dept.on_leave} leave</span>
                            )}
                            <span className="text-slate-500">
                              {active}/{dept.approved_headcount}
                            </span>
                            {gap > 0 && (
                              <span className="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                -{gap} open
                              </span>
                            )}
                          </div>
                        </div>
                        <div className="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                          <div
                            className="h-full rounded-full bg-[#006a4e] transition-all"
                            style={{ width: `${pct}%` }}
                          />
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </div>

            <div className="lg:col-span-5 space-y-4">
              {/* Actionable Pending Leave Queue */}
              <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <CalendarCheck className="h-4 w-4 text-amber-600" />
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                      Pending Leave Approvals
                    </h3>
                  </div>
                  <button
                    type="button"
                    onClick={() => onNavigate("hr:leave")}
                    className="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer"
                  >
                    Full Queue &rarr;
                  </button>
                </div>
                {(overview.pending_leave_items ?? []).length === 0 ? (
                  <p className="text-xs text-slate-500 py-2">All leave requests are cleared.</p>
                ) : (
                  <div className="divide-y divide-slate-100">
                    {(overview.pending_leave_items ?? []).map((lv: any) => (
                      <div key={lv.id} className="py-2 flex items-center justify-between gap-2">
                        <div className="min-w-0">
                          <p className="text-xs font-semibold text-slate-800 truncate">
                            {lv.full_name}
                            {lv.department_name ? (
                              <span className="font-normal text-slate-500"> · {lv.department_name}</span>
                            ) : null}
                          </p>
                          <p className="text-[11px] text-slate-500">
                            {lv.leave_type_name} · {lv.start_date} to {lv.end_date}
                          </p>
                        </div>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => void handleApproveLeave(lv.id, true)}
                        >
                          Approve
                        </Button>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              {/* Expiring Certifications & Contracts */}
              <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <Award className="h-4 w-4 text-rose-600" />
                    <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                      Compliance &amp; Contract Expiry
                    </h3>
                  </div>
                  <button
                    type="button"
                    onClick={() => onNavigate("hr:training-compliance")}
                    className="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer"
                  >
                    View All &rarr;
                  </button>
                </div>
                {(overview.expiring_alerts ?? []).length === 0 ? (
                  <p className="text-xs text-slate-500 py-2">No certifications or contracts expiring within 30 days.</p>
                ) : (
                  <div className="divide-y divide-slate-100">
                    {(overview.expiring_alerts ?? []).map((al: any, idx: number) => {
                      const urgent = Number(al.days_left ?? 99) <= 7;
                      return (
                        <div key={idx} className="py-2 flex items-center justify-between gap-2">
                          <div className="min-w-0">
                            <p className="text-xs font-semibold text-slate-800 truncate">{al.title}</p>
                            <p className="text-[11px] text-slate-500 truncate">
                              {al.full_name} ({al.emp_code}) · {al.expiry_date}
                            </p>
                          </div>
                          <span
                            className={`shrink-0 rounded px-2 py-0.5 text-[10px] font-semibold font-mono ${
                              urgent
                                ? "bg-rose-100 text-rose-800"
                                : "bg-amber-100 text-amber-800"
                            }`}
                          >
                            {Number(al.days_left ?? 0) < 0 ? "Expired" : `${al.days_left}d left`}
                          </span>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            </div>
          </div>

          {/* Recent HR Audit Trail */}
          {(overview.recent_audit ?? []).length > 0 && (
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <ShieldCheck className="h-4 w-4 text-slate-600" />
                  <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-600">
                    Recent HR Governance &amp; Audit Activity
                  </h3>
                </div>
                <button
                  type="button"
                  onClick={() => onNavigate("hr:audit")}
                  className="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer"
                >
                  Audit Log &rarr;
                </button>
              </div>
              <div className="divide-y divide-slate-100">
                {(overview.recent_audit ?? []).map((log: any) => (
                  <div key={log.id} className="py-2 flex items-center justify-between gap-3 text-xs">
                    <div className="min-w-0">
                      <span className="font-semibold text-slate-800">{log.actor_name}</span>
                      <span className="text-slate-500"> · {log.summary}</span>
                    </div>
                    <span className="shrink-0 font-mono text-[11px] text-slate-400">{log.action}</span>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      )}

      {/* 2. EMPLOYEES & ORG STRUCTURE */}
      {!loading && section === "hr:employees" && empData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
              { key: "full_name", header: "Name", render: (r: any) => r.full_name },
              { key: "department_name", header: "Department", render: (r: any) => r.department_name },
              { key: "position_title", header: "Position", render: (r: any) => `${r.position_title ?? "—"} (${r.grade_code ?? "—"})` },
              { key: "employment_type", header: "Type", render: (r: any) => r.employment_type },
              { key: "access_level", header: "Security Access", render: (r: any) => r.access_level },
              { key: "gross_cents", header: "Gross Salary", render: (r: any) => fmtMoney(r.gross_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(empData.employees ?? []) as any[]}
            emptyTitle="No employees."
          />

          <h3 className="text-sm font-semibold text-slate-900">Approved Positions &amp; Grades</h3>
          <DataTable
            columns={[
              { key: "department_name", header: "Department", render: (r: any) => r.department_name },
              { key: "title", header: "Position", render: (r: any) => r.title },
              { key: "grade_code", header: "Grade", render: (r: any) => r.grade_code },
              { key: "approved_headcount", header: "Approved Headcount", render: (r: any) => r.approved_headcount },
            ]}
            data={(empData.positions ?? []) as any[]}
            emptyTitle="No positions."
          />
        </div>
      )}

      {/* 3. ATTENDANCE & ROSTER */}
      {!loading && section === "hr:attendance-roster" && attData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Today&apos;s Shift Roster</h3>
          <DataTable
            columns={[
              { key: "roster_date", header: "Date", render: (r: any) => r.roster_date },
              { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
              { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
              { key: "department_name", header: "Department", render: (r: any) => r.department_name },
              { key: "shift_name", header: "Shift", render: (r: any) => r.shift_name },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(attData.roster ?? []) as any[]}
            emptyTitle="No roster entries."
          />

          <h3 className="text-sm font-semibold text-slate-900">Biometric / RFID / Mobile Attendance Logs</h3>
          <DataTable
            columns={[
              { key: "work_date", header: "Date", render: (r: any) => r.work_date },
              { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
              { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
              { key: "source", header: "Device", render: (r: any) => r.source },
              { key: "check_in", header: "Check In", render: (r: any) => r.check_in ?? "—" },
              { key: "late_minutes", header: "Late (min)", render: (r: any) => r.late_minutes },
              { key: "overtime_hours", header: "OT (hrs)", render: (r: any) => r.overtime_hours },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(attData.attendance ?? []) as any[]}
            emptyTitle="No attendance logs."
          />
        </div>
      )}

      {/* 4. LEAVE MANAGEMENT */}
      {!loading && section === "hr:leave" && leaveData && (
        <DataTable
          columns={[
            { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
            { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
            { key: "leave_type_name", header: "Leave Type", render: (r: any) => `${r.leave_type_name} (${r.leave_code})` },
            { key: "dates", header: "Dates", render: (r: any) => `${r.start_date} → ${r.end_date}` },
            { key: "days", header: "Days", render: (r: any) => r.days },
            { key: "reason", header: "Reason", render: (r: any) => r.reason },
            { key: "status", header: "Status", render: (r: any) => r.status },
            {
              key: "action",
              header: "Action",
              render: (r: any) =>
                r.status === "pending" ? (
                  <Button size="sm" onClick={() => void handleApproveLeave(r.id)}>
                    Approve &amp; Clear Roster
                  </Button>
                ) : (
                  <span className="text-xs text-slate-500">{r.approved_by_name ?? "—"}</span>
                ),
            },
          ]}
          data={(leaveData.requests ?? []) as any[]}
          emptyTitle="No leave requests."
        />
      )}

      {/* 5. PAYROLL & FINANCE JOURNAL LINK */}
      {!loading && section === "hr:payroll" && payrollData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "run_no", header: "Run No", render: (r: any) => r.run_no },
              { key: "period_code", header: "Period", render: (r: any) => r.period_code },
              { key: "employee_count", header: "Staff", render: (r: any) => r.employee_count },
              { key: "total_gross_cents", header: "Gross", render: (r: any) => fmtMoney(r.total_gross_cents) },
              { key: "total_service_charge_cents", header: "Service Charge", render: (r: any) => fmtMoney(r.total_service_charge_cents) },
              { key: "total_net_cents", header: "Net Pay", render: (r: any) => fmtMoney(r.total_net_cents) },
              { key: "finance_journal_ref", header: "Finance GL Ref", render: (r: any) => r.finance_journal_ref ?? "Pending Approval" },
              { key: "status", header: "Status", render: (r: any) => r.status },
              {
                key: "action",
                header: "Action",
                render: (r: any) =>
                  r.status === "attendance_locked" || r.status === "draft" ? (
                    <Button size="sm" onClick={() => void handleApprovePayroll(r.id)}>
                      Approve &amp; Post to GL
                    </Button>
                  ) : (
                    <span className="text-xs font-semibold text-emerald-700">Locked &amp; Posted</span>
                  ),
              },
            ]}
            data={(payrollData.runs ?? []) as any[]}
            emptyTitle="No payroll runs."
          />

          <h3 className="text-sm font-semibold text-slate-900">Employee Payslips (Gross + SC + OT − AIT − PF)</h3>
          <DataTable
            columns={[
              { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
              { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
              { key: "department_name", header: "Dept", render: (r: any) => r.department_name },
              { key: "gross_cents", header: "Gross", render: (r: any) => fmtMoney(r.gross_cents) },
              { key: "service_charge_cents", header: "Service Charge", render: (r: any) => fmtMoney(r.service_charge_cents) },
              { key: "overtime_cents", header: "OT", render: (r: any) => fmtMoney(r.overtime_cents) },
              { key: "ait_tax_cents", header: "AIT Tax", render: (r: any) => fmtMoney(r.ait_tax_cents) },
              { key: "pf_deduction_cents", header: "PF", render: (r: any) => fmtMoney(r.pf_deduction_cents) },
              { key: "net_pay_cents", header: "Net Pay", render: (r: any) => fmtMoney(r.net_pay_cents) },
            ]}
            data={(payrollData.payslips ?? []) as any[]}
            emptyTitle="No payslips."
          />
        </div>
      )}

      {/* 6. RECRUITMENT */}
      {!loading && section === "hr:recruitment" && recruitData && (
        <DataTable
          searchPlaceholder="Search job title or department..."
          searchFilter={(r: any, q: string) =>
            `${r.title ?? ""} ${r.department_name ?? ""} ${r.status ?? ""}`.toLowerCase().includes(q)
          }
          columns={[
            {
              key: "title",
              header: "Job Title",
              sortable: true,
              sortValue: (r: any) => r.title ?? "",
              render: (r: any) => <span className="font-semibold text-slate-900">{r.title}</span>,
            },
            {
              key: "department_name",
              header: "Department",
              sortable: true,
              sortValue: (r: any) => r.department_name ?? "",
              render: (r: any) => r.department_name,
            },
            {
              key: "openings",
              header: "Openings",
              align: "center",
              sortable: true,
              sortValue: (r: any) => Number(r.openings ?? 0),
              render: (r: any) => <span className="font-mono font-semibold">{r.openings}</span>,
            },
            {
              key: "applicants_count",
              header: "Applicants",
              align: "center",
              sortable: true,
              sortValue: (r: any) => Number(r.applicants_count ?? 0),
              render: (r: any) => <span className="font-mono font-semibold">{r.applicants_count}</span>,
            },
            {
              key: "status",
              header: "Stage",
              align: "center",
              sortable: true,
              sortValue: (r: any) => r.status ?? "",
              render: (r: any) => <StatusPill value={r.status} />,
            },
          ]}
          data={(recruitData.jobs ?? []) as any[]}
          emptyTitle="No active job postings."
        />
      )}

      {/* 7. TRAINING & CERTIFICATIONS */}
      {!loading && section === "hr:training-compliance" && certData && (
        <DataTable
          searchPlaceholder="Search employee or certification..."
          searchFilter={(r: any, q: string) =>
            `${r.emp_code ?? ""} ${r.full_name ?? ""} ${r.cert_name ?? ""}`.toLowerCase().includes(q)
          }
          columns={[
            { key: "emp_code", header: "Emp ID", render: (r: any) => <span className="font-mono">{r.emp_code}</span> },
            { key: "full_name", header: "Employee", render: (r: any) => <span className="font-semibold text-slate-900">{r.full_name}</span> },
            { key: "cert_name", header: "Certification", render: (r: any) => r.cert_name },
            { key: "issued_date", header: "Issued", render: (r: any) => r.issued_date },
            { key: "expiry_date", header: "Expiry Date", render: (r: any) => r.expiry_date },
            { key: "status", header: "Status", align: "center", render: (r: any) => <StatusPill value={r.status} /> },
          ]}
          data={(certData.certifications ?? []) as any[]}
          emptyTitle="No certifications."
        />
      )}

      {/* 8. DISCIPLINE & WELFARE */}
      {!loading && section === "hr:discipline-welfare" && discData && (
        <DataTable
          searchPlaceholder="Search employee or case..."
          searchFilter={(r: any, q: string) =>
            `${r.emp_code ?? ""} ${r.full_name ?? ""} ${r.title ?? ""}`.toLowerCase().includes(q)
          }
          columns={[
            { key: "emp_code", header: "Emp ID", render: (r: any) => <span className="font-mono">{r.emp_code}</span> },
            { key: "full_name", header: "Employee", render: (r: any) => <span className="font-semibold text-slate-900">{r.full_name}</span> },
            { key: "case_type", header: "Case Type", render: (r: any) => <StatusPill value={r.case_type} /> },
            { key: "title", header: "Summary", render: (r: any) => r.title },
            { key: "status", header: "Status", align: "center", render: (r: any) => <StatusPill value={r.status} /> },
          ]}
          data={(discData.cases ?? []) as any[]}
          emptyTitle="No disciplinary cases."
        />
      )}

      {/* 9. HR AUDIT LOGS */}
      {!loading && section === "hr:audit" && auditData && (
        <DataTable
          columns={[
            { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
            { key: "actor_name", header: "Actor", render: (r: any) => r.actor_name },
            { key: "action", header: "Action", render: (r: any) => r.action },
            { key: "entity_ref", header: "Ref", render: (r: any) => r.entity_ref ?? "—" },
            { key: "summary", header: "Summary", render: (r: any) => r.summary },
          ]}
          data={(auditData.logs ?? []) as any[]}
          emptyTitle="No HR audit logs."
        />
      )}
    </div>
  );
}

