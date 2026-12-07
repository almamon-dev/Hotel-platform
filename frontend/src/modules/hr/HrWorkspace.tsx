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

  async function handleApproveLeave(id: number) {
    setError(null);
    try {
      setLeaveData(await apiRequest(`/api/v1/hr/leave/${id}/approve`, { method: "POST" }));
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
            <div key={i} className="h-24 animate-pulse rounded-xl border border-slate-200 bg-white" />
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
            <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-2.5">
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

            <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-2.5">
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

            <div className="rounded-xl border border-slate-200 bg-white p-4 space-y-2.5">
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
          columns={[
            { key: "title", header: "Job Title", render: (r: any) => r.title },
            { key: "department_name", header: "Department", render: (r: any) => r.department_name },
            { key: "openings", header: "Openings", render: (r: any) => r.openings },
            { key: "applicants_count", header: "Applicants", render: (r: any) => r.applicants_count },
            { key: "status", header: "Stage", render: (r: any) => r.status },
          ]}
          data={(recruitData.jobs ?? []) as any[]}
          emptyTitle="No active job postings."
        />
      )}

      {/* 7. TRAINING & CERTIFICATIONS */}
      {!loading && section === "hr:training-compliance" && certData && (
        <DataTable
          columns={[
            { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
            { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
            { key: "cert_name", header: "Certification", render: (r: any) => r.cert_name },
            { key: "issued_date", header: "Issued", render: (r: any) => r.issued_date },
            { key: "expiry_date", header: "Expiry Date", render: (r: any) => r.expiry_date },
            { key: "status", header: "Status", render: (r: any) => r.status },
          ]}
          data={(certData.certifications ?? []) as any[]}
          emptyTitle="No certifications."
        />
      )}

      {/* 8. DISCIPLINE & WELFARE */}
      {!loading && section === "hr:discipline-welfare" && discData && (
        <DataTable
          columns={[
            { key: "emp_code", header: "Emp ID", render: (r: any) => r.emp_code },
            { key: "full_name", header: "Employee", render: (r: any) => r.full_name },
            { key: "case_type", header: "Case Type", render: (r: any) => r.case_type },
            { key: "title", header: "Summary", render: (r: any) => r.title },
            { key: "status", header: "Status", render: (r: any) => r.status },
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

