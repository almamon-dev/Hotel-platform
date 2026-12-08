"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  ArrowRightLeft,
  BadgeCheck,
  Building2,
  Calculator,
  CheckCircle2,
  Clock,
  CreditCard,
  DollarSign,
  FileSpreadsheet,
  Landmark,
  Lock,
  Moon,
  Plus,
  Receipt,
  RefreshCw,
  RotateCcw,
  ShieldAlert,
  ShieldCheck,
  Wallet,
  XCircle,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { apiRequest } from "@/services/auth.service";

export type FinanceSection =
  | "fin:overview"
  | "fin:night-audit"
  | "fin:daily-revenue"
  | "fin:gl"
  | "fin:ar-ap"
  | "fin:cash-bank"
  | "fin:vat-mushak"
  | "fin:budget-assets"
  | "fin:statements"
  | "fin:approvals"
  | "fin:audit";

interface FinanceWorkspaceProps {
  section: FinanceSection;
  onNavigate: (tab: FinanceSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

export function FinanceWorkspace({ section, onNavigate }: FinanceWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [nightAudit, setNightAudit] = useState<Record<string, any> | null>(null);
  const [dailyRev, setDailyRev] = useState<Record<string, any> | null>(null);
  const [glData, setGlData] = useState<Record<string, any> | null>(null);
  const [arApData, setArApData] = useState<Record<string, any> | null>(null);
  const [cashBankData, setCashBankData] = useState<Record<string, any> | null>(null);
  const [vatData, setVatData] = useState<Record<string, any> | null>(null);
  const [budgetAssets, setBudgetAssets] = useState<Record<string, any> | null>(null);
  const [statements, setStatements] = useState<Record<string, any> | null>(null);
  const [approvalsData, setApprovalsData] = useState<Record<string, any> | null>(null);
  const [auditLogsData, setAuditLogsData] = useState<Record<string, any> | null>(null);

  // Manual Journal form state
  const [jeDesc, setJeDesc] = useState("");
  const [jeDrAcct, setJeDrAcct] = useState("");
  const [jeCrAcct, setJeCrAcct] = useState("");
  const [jeAmountBdt, setJeAmountBdt] = useState("10000");

  const showNotice = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3500);
  };

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "fin:overview") {
        setOverview(await apiRequest("/api/v1/finance/overview"));
      } else if (section === "fin:night-audit") {
        setNightAudit(await apiRequest("/api/v1/finance/night-audit"));
      } else if (section === "fin:daily-revenue") {
        setDailyRev(await apiRequest("/api/v1/finance/daily-revenue"));
      } else if (section === "fin:gl") {
        const res = await apiRequest<Record<string, any>>("/api/v1/finance/gl");
        setGlData(res);
        if (res.accounts?.length >= 2) {
          setJeDrAcct((prev) => prev || String(res.accounts[0].id));
          setJeCrAcct((prev) => prev || String(res.accounts[1].id));
        }
      } else if (section === "fin:ar-ap") {
        setArApData(await apiRequest("/api/v1/finance/ar-ap"));
      } else if (section === "fin:cash-bank") {
        setCashBankData(await apiRequest("/api/v1/finance/cash-bank"));
      } else if (section === "fin:vat-mushak") {
        setVatData(await apiRequest("/api/v1/finance/vat-mushak"));
      } else if (section === "fin:budget-assets") {
        setBudgetAssets(await apiRequest("/api/v1/finance/budget-assets"));
      } else if (section === "fin:statements") {
        setStatements(await apiRequest("/api/v1/finance/statements"));
      } else if (section === "fin:approvals") {
        setApprovalsData(await apiRequest("/api/v1/finance/approvals"));
      } else if (section === "fin:audit") {
        setAuditLogsData(await apiRequest("/api/v1/finance/audit-logs"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load finance data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleRunStep(stepId: number) {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        `/api/v1/finance/night-audit/steps/${stepId}/run`,
        { method: "POST" },
      );
      setNightAudit(res);
      showNotice("Night Audit step completed.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to run step");
    }
  }

  async function handleResolveException(excId: number) {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        `/api/v1/finance/night-audit/exceptions/${excId}/resolve`,
        { method: "PATCH" },
      );
      setNightAudit(res);
      showNotice("Exception resolved.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to resolve exception");
    }
  }

  async function handleRollbackAudit() {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        "/api/v1/finance/night-audit/rollback",
        {
          method: "POST",
          body: JSON.stringify({ reason: "Controller requested rollback for adjustment" }),
        },
      );
      setNightAudit(res);
      showNotice("Night Audit rolled back and day unlocked.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to rollback audit");
    }
  }

  async function handlePostJournal(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    const amountCents = Math.round(Number(jeAmountBdt) * 100);
    if (!jeDesc.trim() || amountCents <= 0 || !jeDrAcct || !jeCrAcct) {
      setError("Please enter description, valid positive amount, and debit/credit accounts.");
      return;
    }

    try {
      await apiRequest("/api/v1/finance/gl/journals", {
        method: "POST",
        body: JSON.stringify({
          business_date: new Date().toISOString().slice(0, 10),
          description: jeDesc.trim(),
          lines: [
            { account_id: Number(jeDrAcct), debit_cents: amountCents, credit_cents: 0, memo: jeDesc.trim() },
            { account_id: Number(jeCrAcct), debit_cents: 0, credit_cents: amountCents, memo: jeDesc.trim() },
          ],
        }),
      });
      setJeDesc("");
      showNotice("Balanced double-entry journal posted.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Journal posting rejected");
    }
  }

  async function handleReverseJournal(id: number) {
    setError(null);
    try {
      await apiRequest(`/api/v1/finance/gl/journals/${id}/reverse`, {
        method: "POST",
        body: JSON.stringify({ reason: "Reversed by Accountant" }),
      });
      showNotice("Journal reversed with mirror entry.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Reversal failed");
    }
  }

  async function handlePayApBill(id: number) {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        `/api/v1/finance/ap/bills/${id}/pay`,
        { method: "POST" },
      );
      setArApData(res);
      showNotice("3-way matched AP bill paid.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "AP payment failed");
    }
  }

  async function handleReconcileTxn(id: number) {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        `/api/v1/finance/cash-bank/transactions/${id}/reconcile`,
        { method: "POST" },
      );
      setCashBankData(res);
      showNotice("Bank transaction reconciled.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Reconciliation failed");
    }
  }

  async function handleDecideApproval(id: number, decision: "approved" | "rejected") {
    setError(null);
    try {
      const res = await apiRequest<Record<string, any>>(
        `/api/v1/finance/approvals/${id}/decide`,
        {
          method: "POST",
          body: JSON.stringify({ decision, note: `${decision} via Finance Dashboard` }),
        },
      );
      setApprovalsData(res);
      showNotice(`Request ${decision}.`);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Approval action failed");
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

      {/* 1. OVERVIEW (All 10 Enterprise Widgets) */}
      {!loading && section === "fin:overview" && overview && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard
              title="Today's Revenue (Net)"
              value={fmtMoney(overview.today_revenue?.net_cents)}
              subtitle={`Room ${fmtMoney(overview.today_revenue?.by_department?.Room)} • F&B ${fmtMoney(overview.today_revenue?.by_department?.["F&B"])}`}
              icon={DollarSign}
            />
            <SummaryCard
              title="Night Audit Status"
              value={String(overview.night_audit?.status ?? "pending").toUpperCase()}
              subtitle={`${overview.night_audit?.remaining_steps ?? 0} step(s) left • Last locked ${overview.night_audit?.last_audit_date}`}
              icon={Moon}
            />
            <SummaryCard
              title="Receivables (AR)"
              value={fmtMoney(overview.receivables?.total_cents)}
              subtitle={`90+ days: ${fmtMoney(overview.receivables?.aging?.["90_plus"])}`}
              icon={Receipt}
            />
            <SummaryCard
              title="Cash & Bank"
              value={fmtMoney((overview.cash_bank?.cash_in_hand_cents ?? 0) + (overview.cash_bank?.bank_balance_cents ?? 0))}
              subtitle={`${overview.cash_bank?.unreconciled_count ?? 0} unreconciled bank txns`}
              icon={Landmark}
            />
          </SummaryCardGrid>

          <div className="grid gap-4 lg:grid-cols-3">
            {/* Widget: Department Revenue */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Today&apos;s Revenue by Department
                </h3>
                <button
                  type="button"
                  onClick={() => onNavigate("fin:daily-revenue")}
                  className="text-xs font-semibold text-indigo-600 hover:underline"
                >
                  Drill-down &rarr;
                </button>
              </div>
              {Object.entries(overview.today_revenue?.by_department ?? {}).map(([dept, val]) => (
                <div key={dept} className="flex items-center justify-between text-xs">
                  <span className="font-medium text-slate-700">{dept}</span>
                  <span className="font-mono font-semibold text-slate-900">{fmtMoney(Number(val))}</span>
                </div>
              ))}
            </div>

            {/* Widget: Payment Summary */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Payment Summary
                </h3>
                <button
                  type="button"
                  onClick={() => onNavigate("fin:cash-bank")}
                  className="text-xs font-semibold text-indigo-600 hover:underline"
                >
                  Cash &amp; Bank &rarr;
                </button>
              </div>
              {[
                ["Cash", overview.payments?.cash],
                ["Card", overview.payments?.card],
                ["Mobile Banking (bKash/Nagad)", overview.payments?.mfs],
                ["Bank Transfer", overview.payments?.transfer],
                ["City Ledger", overview.payments?.city_ledger],
              ].map(([label, val]) => (
                <div key={String(label)} className="flex items-center justify-between text-xs">
                  <span className="text-slate-600">{label}</span>
                  <span className="font-mono font-semibold text-slate-900">{fmtMoney(Number(val))}</span>
                </div>
              ))}
            </div>

            {/* Widget: AR Aging */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Receivables Aging
                </h3>
                <button
                  type="button"
                  onClick={() => onNavigate("fin:ar-ap")}
                  className="text-xs font-semibold text-indigo-600 hover:underline"
                >
                  Manage AR/AP &rarr;
                </button>
              </div>
              {[
                ["0–30 Days", overview.receivables?.aging?.["0_30"]],
                ["31–60 Days", overview.receivables?.aging?.["31_60"]],
                ["61–90 Days", overview.receivables?.aging?.["61_90"]],
                ["90+ Days", overview.receivables?.aging?.["90_plus"]],
              ].map(([bucket, val]) => (
                <div key={String(bucket)} className="flex items-center justify-between text-xs">
                  <span className="text-slate-600">{bucket}</span>
                  <span className="font-mono font-semibold text-slate-900">{fmtMoney(Number(val))}</span>
                </div>
              ))}
            </div>

            {/* Widget: Payables */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Accounts Payable Schedule
              </h3>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Due in 7 Days</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.payables?.due_7d_cents)}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Due in 30 Days</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.payables?.due_30d_cents)}</span>
              </div>
              <div className="flex justify-between text-xs text-rose-600">
                <span className="font-semibold">Overdue Bills</span>
                <span className="font-mono font-bold">{fmtMoney(overview.payables?.overdue_cents)}</span>
              </div>
            </div>

            {/* Widget: VAT Summary (BD) */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Bangladesh VAT Summary
                </h3>
                <button
                  type="button"
                  onClick={() => onNavigate("fin:vat-mushak")}
                  className="text-xs font-semibold text-indigo-600 hover:underline"
                >
                  Mushak Forms &rarr;
                </button>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Output VAT (Mushak 6.3)</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.vat_summary?.output_vat_cents)}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Input VAT (Mushak 6.1)</span>
                <span className="font-mono font-semibold text-emerald-700">{fmtMoney(overview.vat_summary?.input_vat_cents)}</span>
              </div>
              <div className="flex justify-between border-t pt-2 text-xs font-bold text-slate-900">
                <span>Net VAT Payable (9.1)</span>
                <span className="font-mono">{fmtMoney(overview.vat_summary?.net_payable_cents)}</span>
              </div>
            </div>

            {/* Widget: Budget vs Actual */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Budget vs Actual
                </h3>
                <button
                  type="button"
                  onClick={() => onNavigate("fin:budget-assets")}
                  className="text-xs font-semibold text-indigo-600 hover:underline"
                >
                  Details &rarr;
                </button>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Total Allocated</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.budget?.allocated_cents)}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Actual Spend</span>
                <span className="font-mono font-semibold">{fmtMoney(overview.budget?.actual_cents)}</span>
              </div>
              <div className="flex justify-between text-xs text-amber-700">
                <span className="font-semibold">Overspent Cost Centers</span>
                <span className="font-mono font-bold">{overview.budget?.overspent_count ?? 0}</span>
              </div>
            </div>
          </div>

          {/* Widgets 9 & 10: Pending Approvals & Finance Alerts */}
          <div className="grid gap-4 lg:grid-cols-2">
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
              <div className="flex items-center justify-between">
                <h3 className="text-sm font-semibold text-slate-900">
                  Pending Approvals ({overview.pending_approvals?.count ?? 0})
                </h3>
                <Button size="sm" variant="outline" onClick={() => onNavigate("fin:approvals")}>
                  Review Queue
                </Button>
              </div>
              {(overview.pending_approvals?.items ?? []).map((item: any) => (
                <div key={item.id} className="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                  <div>
                    <p className="font-semibold text-slate-900">{item.title}</p>
                    <p className="text-slate-500">{item.reference_no} • Tier: {item.tier}</p>
                  </div>
                  <span className="font-mono font-bold text-slate-900">{fmtMoney(item.amount_cents)}</span>
                </div>
              ))}
            </div>

            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
              <div className="flex items-center justify-between">
                <h3 className="text-sm font-semibold text-slate-900">
                  Control &amp; Risk Alerts ({(overview.alerts ?? []).length})
                </h3>
                <Button size="sm" variant="outline" onClick={() => onNavigate("fin:night-audit")}>
                  Open Night Audit
                </Button>
              </div>
              {(overview.alerts ?? []).map((alert: any, idx: number) => (
                <div
                  key={idx}
                  className={`flex items-center gap-2.5 rounded-lg border px-3 py-2 text-xs ${
                    alert.severity === "critical"
                      ? "border-rose-200 bg-rose-50 text-rose-800"
                      : "border-amber-200 bg-amber-50 text-amber-800"
                  }`}
                >
                  <ShieldAlert className="h-4 w-4 shrink-0" />
                  <span>{alert.message}</span>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* 2. NIGHT AUDIT WIZARD */}
      {!loading && section === "fin:night-audit" && nightAudit && (
        <div className="space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-[3px] border border-slate-200 bg-white p-4">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Business Date: {nightAudit.audit?.business_date}
              </p>
              <h3 className="text-lg font-bold text-slate-900">
                Night Audit Wizard — Status: {String(nightAudit.audit?.status ?? "pending").toUpperCase()}
              </h3>
            </div>
            <Button variant="outline" size="sm" onClick={handleRollbackAudit}>
              <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
              Rollback Audit
            </Button>
          </div>

          <div className="space-y-2.5">
            {(nightAudit.steps ?? []).map((step: any) => (
              <div key={step.id} className="flex flex-wrap items-center justify-between gap-3 rounded-[3px] border border-slate-200 bg-white p-4">
                <div>
                  <p className="text-sm font-semibold text-slate-900">
                    Step {step.step_order}: {step.title}
                  </p>
                  <p className="text-xs text-slate-500">{step.details}</p>
                </div>
                <div className="flex items-center gap-2">
                  <span
                    className={`rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize ${
                      step.status === "completed" || step.status === "passed"
                        ? "bg-emerald-50 text-emerald-700"
                        : "bg-amber-50 text-amber-700"
                    }`}
                  >
                    {step.status}
                  </span>
                  {step.status === "pending" && (
                    <Button size="sm" onClick={() => void handleRunStep(step.id)}>
                      Run Step
                    </Button>
                  )}
                </div>
              </div>
            ))}
          </div>

          <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
            <h3 className="text-sm font-semibold text-slate-900">Pre-Audit Exceptions</h3>
            {(nightAudit.exceptions ?? []).map((exc: any) => (
              <div key={exc.id} className="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                <div>
                  <p className="font-semibold text-slate-900">{exc.title}</p>
                  <p className="text-slate-500">
                    {exc.module} • {exc.reference_code} • {fmtMoney(exc.amount_cents)}
                  </p>
                </div>
                {exc.status === "open" ? (
                  <Button size="sm" variant="outline" onClick={() => void handleResolveException(exc.id)}>
                    Mark Resolved
                  </Button>
                ) : (
                  <span className="font-semibold text-emerald-700">Resolved</span>
                )}
              </div>
            ))}
          </div>
        </div>
      )}

      {/* 3. DAILY REVENUE */}
      {!loading && section === "fin:daily-revenue" && dailyRev && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard title="Net Revenue" value={fmtMoney(dailyRev.today_net_cents)} icon={DollarSign} />
            <SummaryCard title="Service Charge (10%)" value={fmtMoney(dailyRev.today_sc_cents)} icon={Receipt} />
            <SummaryCard title="Output VAT (15%)" value={fmtMoney(dailyRev.today_vat_cents)} icon={Calculator} />
            <SummaryCard
              title="Gross Revenue vs Yesterday"
              value={fmtMoney(dailyRev.today_gross_cents)}
              subtitle={`Yesterday: ${fmtMoney(dailyRev.yesterday_gross_cents)}`}
              icon={BadgeCheck}
            />
          </SummaryCardGrid>

          <DataTable
            columns={[
              { key: "department", header: "Department", render: (r: any) => r.department ?? "—" },
              { key: "outlet_name", header: "Outlet", render: (r: any) => r.outlet_name ?? "—" },
              { key: "rate_type", header: "Rate Type", render: (r: any) => r.rate_type ?? "—" },
              { key: "payment_method", header: "Payment Method", render: (r: any) => r.payment_method ?? "—" },
              { key: "net_amount_cents", header: "Net", render: (r: any) => fmtMoney(r.net_amount_cents) },
              { key: "service_charge_cents", header: "SC (10%)", render: (r: any) => fmtMoney(r.service_charge_cents) },
              { key: "vat_cents", header: "VAT (15%)", render: (r: any) => fmtMoney(r.vat_cents) },
              { key: "gross_amount_cents", header: "Gross", render: (r: any) => fmtMoney(r.gross_amount_cents) },
            ]}
            data={(dailyRev.breakdown ?? []) as any[]}
            emptyTitle="No revenue snapshots found."
          />
        </div>
      )}

      {/* 4. GENERAL LEDGER & DOUBLE-ENTRY */}
      {!loading && section === "fin:gl" && glData && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard title="COA Accounts" value={String((glData.accounts ?? []).length)} icon={FileSpreadsheet} />
            <SummaryCard title="Trial Balance Debit" value={fmtMoney(glData.totals?.total_debit_cents)} icon={ArrowRightLeft} />
            <SummaryCard title="Trial Balance Credit" value={fmtMoney(glData.totals?.total_credit_cents)} icon={ArrowRightLeft} />
            <SummaryCard
              title="Balance Check"
              value={glData.totals?.total_debit_cents === glData.totals?.total_credit_cents ? "BALANCED" : "MISMATCH"}
              icon={ShieldCheck}
            />
          </SummaryCardGrid>

          {/* Post Double-Entry Journal Form */}
          <form onSubmit={handlePostJournal} className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
            <h3 className="text-sm font-semibold text-slate-900">Post Double-Entry Manual Journal (Debit = Credit)</h3>
            <div className="grid gap-3 sm:grid-cols-4">
              <input
                type="text"
                required
                placeholder="Reason / Description *"
                value={jeDesc}
                onChange={(e) => setJeDesc(e.target.value)}
                className="rounded-md border border-slate-300 px-3 py-2 text-xs sm:col-span-2"
              />
              <select
                value={jeDrAcct}
                onChange={(e) => setJeDrAcct(e.target.value)}
                className="rounded-md border border-slate-300 px-2.5 py-2 text-xs"
              >
                {(glData.accounts ?? []).map((a: any) => (
                  <option key={a.id} value={a.id}>
                    DR: {a.code} — {a.name}
                  </option>
                ))}
              </select>
              <select
                value={jeCrAcct}
                onChange={(e) => setJeCrAcct(e.target.value)}
                className="rounded-md border border-slate-300 px-2.5 py-2 text-xs"
              >
                {(glData.accounts ?? []).map((a: any) => (
                  <option key={a.id} value={a.id}>
                    CR: {a.code} — {a.name}
                  </option>
                ))}
              </select>
            </div>
            <div className="flex items-center gap-3">
              <input
                type="number"
                min="1"
                step="0.01"
                value={jeAmountBdt}
                onChange={(e) => setJeAmountBdt(e.target.value)}
                className="w-40 rounded-md border border-slate-300 px-3 py-2 text-xs font-mono"
              />
              <Button type="submit" size="sm">
                <Plus className="mr-1 h-3.5 w-3.5" />
                Post Balanced Journal
              </Button>
            </div>
          </form>

          {/* Journals List (Immutable — Reverse Only) */}
          <DataTable
            columns={[
              { key: "entry_no", header: "Entry No", render: (r: any) => r.entry_no ?? "—" },
              { key: "business_date", header: "Date", render: (r: any) => r.business_date ?? "—" },
              { key: "source_module", header: "Source", render: (r: any) => r.source_module ?? "—" },
              { key: "description", header: "Description", render: (r: any) => r.description ?? "—" },
              { key: "total_debit_cents", header: "Debit", render: (r: any) => fmtMoney(r.total_debit_cents) },
              { key: "total_credit_cents", header: "Credit", render: (r: any) => fmtMoney(r.total_credit_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status ?? "—" },
              {
                key: "actions",
                header: "Action",
                render: (r: any) =>
                  r.status === "posted" ? (
                    <Button size="sm" variant="outline" onClick={() => void handleReverseJournal(r.id)}>
                      Reverse
                    </Button>
                  ) : (
                    <span className="text-xs text-slate-400">Locked</span>
                  ),
              },
            ]}
            data={(glData.journals ?? []) as any[]}
            emptyTitle="No journals posted."
          />

          {/* Trial Balance */}
          <DataTable
            columns={[
              { key: "code", header: "Code", render: (r: any) => r.code ?? "—" },
              { key: "name", header: "Account", render: (r: any) => r.name ?? "—" },
              { key: "usali_category", header: "USALI", render: (r: any) => r.usali_category ?? "—" },
              { key: "debit_cents", header: "Total Debit", render: (r: any) => fmtMoney(r.debit_cents) },
              { key: "credit_cents", header: "Total Credit", render: (r: any) => fmtMoney(r.credit_cents) },
              { key: "net_cents", header: "Net Balance", render: (r: any) => fmtMoney(r.net_cents) },
            ]}
            data={(glData.trial_balance ?? []) as any[]}
            emptyTitle="No trial balance lines."
          />
        </div>
      )}

      {/* 5. AR & AP */}
      {!loading && section === "fin:ar-ap" && arApData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">City Ledger Accounts &amp; Credit Limits</h3>
          <DataTable
            columns={[
              { key: "account_code", header: "Code", render: (r: any) => r.account_code ?? "—" },
              { key: "company_name", header: "Company / OTA", render: (r: any) => r.company_name ?? "—" },
              { key: "category", header: "Type", render: (r: any) => r.category ?? "—" },
              { key: "credit_limit_cents", header: "Credit Limit", render: (r: any) => fmtMoney(r.credit_limit_cents) },
              {
                key: "current_balance_cents",
                header: "Balance",
                render: (r: any) => (
                  <span className={r.current_balance_cents > r.credit_limit_cents ? "font-bold text-rose-600" : ""}>
                    {fmtMoney(r.current_balance_cents)}
                  </span>
                ),
              },
            ]}
            data={(arApData.city_ledger ?? []) as any[]}
            emptyTitle="No city ledger accounts."
          />

          <h3 className="text-sm font-semibold text-slate-900">Supplier AP Bills (3-Way Match Enforced)</h3>
          <DataTable
            columns={[
              { key: "bill_no", header: "Bill No", render: (r: any) => r.bill_no ?? "—" },
              { key: "supplier_name", header: "Supplier", render: (r: any) => r.supplier_name ?? "—" },
              { key: "po_no", header: "PO", render: (r: any) => r.po_no ?? "—" },
              { key: "grn_no", header: "GRN", render: (r: any) => r.grn_no ?? "—" },
              {
                key: "three_way_matched",
                header: "3-Way Match",
                render: (r: any) => (r.three_way_matched ? "Matched" : "Pending GRN"),
              },
              { key: "total_cents", header: "Total", render: (r: any) => fmtMoney(r.total_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status ?? "—" },
              {
                key: "pay",
                header: "Action",
                render: (r: any) =>
                  r.status !== "paid" ? (
                    <Button size="sm" onClick={() => void handlePayApBill(r.id)}>
                      Pay Bill
                    </Button>
                  ) : (
                    <span className="text-xs font-semibold text-emerald-700">Paid</span>
                  ),
              },
            ]}
            data={(arApData.ap_bills ?? []) as any[]}
            emptyTitle="No AP bills."
          />
        </div>
      )}

      {/* 6. CASH & BANK */}
      {!loading && section === "fin:cash-bank" && cashBankData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "account_name", header: "Account", render: (r: any) => r.account_name ?? "—" },
              { key: "bank_name", header: "Bank", render: (r: any) => r.bank_name ?? "—" },
              { key: "account_no", header: "Account No", render: (r: any) => r.account_no ?? "—" },
              { key: "book_balance_cents", header: "Book Balance", render: (r: any) => fmtMoney(r.book_balance_cents) },
              { key: "bank_balance_cents", header: "Bank Statement", render: (r: any) => fmtMoney(r.bank_balance_cents) },
              { key: "unreconciled_count", header: "Unreconciled", render: (r: any) => r.unreconciled_count ?? "—" },
            ]}
            data={(cashBankData.bank_accounts ?? []) as any[]}
            emptyTitle="No bank accounts."
          />

          <DataTable
            columns={[
              { key: "txn_date", header: "Date", render: (r: any) => r.txn_date ?? "—" },
              { key: "reference", header: "Reference", render: (r: any) => r.reference ?? "—" },
              { key: "channel", header: "Channel", render: (r: any) => r.channel ?? "—" },
              { key: "description", header: "Description", render: (r: any) => r.description ?? "—" },
              { key: "amount_cents", header: "Amount", render: (r: any) => fmtMoney(r.amount_cents) },
              {
                key: "reconciled",
                header: "Status",
                render: (r: any) => (r.reconciled ? "Reconciled" : "Unreconciled"),
              },
              {
                key: "action",
                header: "Action",
                render: (r: any) =>
                  !r.reconciled ? (
                    <Button size="sm" variant="outline" onClick={() => void handleReconcileTxn(r.id)}>
                      Reconcile
                    </Button>
                  ) : null,
              },
            ]}
            data={(cashBankData.transactions ?? []) as any[]}
            emptyTitle="No bank transactions."
          />
        </div>
      )}

      {/* 7. VAT & MUSHAK (BANGLADESH) */}
      {!loading && section === "fin:vat-mushak" && vatData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "code", header: "Tax Code", render: (r: any) => r.code ?? "—" },
              { key: "name", header: "Description", render: (r: any) => r.name ?? "—" },
              { key: "tax_type", header: "Type", render: (r: any) => r.tax_type ?? "—" },
              { key: "rate_bps", header: "Rate", render: (r: any) => `${(r.rate_bps / 100).toFixed(2)}%` },
              { key: "effective_from", header: "Effective From", render: (r: any) => r.effective_from ?? "—" },
            ]}
            data={(vatData.tax_codes ?? []) as any[]}
            emptyTitle="No tax codes."
          />

          <DataTable
            columns={[
              { key: "form_code", header: "Mushak Form", render: (r: any) => r.form_code ?? "—" },
              { key: "title", header: "Title", render: (r: any) => r.title ?? "—" },
              { key: "period_code", header: "Period", render: (r: any) => r.period_code ?? "—" },
              { key: "taxable_amount_cents", header: "Taxable Value", render: (r: any) => fmtMoney(r.taxable_amount_cents) },
              { key: "vat_amount_cents", header: "VAT Amount", render: (r: any) => fmtMoney(r.vat_amount_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status ?? "—" },
            ]}
            data={(vatData.mushak_forms ?? []) as any[]}
            emptyTitle="No Mushak forms."
          />
        </div>
      )}

      {/* 8. BUDGETS & FIXED ASSETS */}
      {!loading && section === "fin:budget-assets" && budgetAssets && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "department", header: "Department", render: (r: any) => r.department ?? "—" },
              { key: "account_name", header: "Account", render: (r: any) => r.account_name ?? "—" },
              { key: "budget_type", header: "Type", render: (r: any) => r.budget_type ?? "—" },
              { key: "allocated_cents", header: "Budget", render: (r: any) => fmtMoney(r.allocated_cents) },
              { key: "actual_cents", header: "Actual", render: (r: any) => fmtMoney(r.actual_cents) },
              {
                key: "variance",
                header: "Variance",
                render: (r: any) => fmtMoney(r.allocated_cents - r.actual_cents),
              },
            ]}
            data={(budgetAssets.budgets ?? []) as any[]}
            emptyTitle="No budgets."
          />

          <DataTable
            columns={[
              { key: "asset_code", header: "Asset Code", render: (r: any) => r.asset_code ?? "—" },
              { key: "name", header: "Asset Name", render: (r: any) => r.name ?? "—" },
              { key: "department", header: "Department", render: (r: any) => r.department ?? "—" },
              { key: "method", header: "Depreciation", render: (r: any) => r.method ?? "—" },
              { key: "cost_cents", header: "Cost", render: (r: any) => fmtMoney(r.cost_cents) },
              { key: "accumulated_dep_cents", header: "Accum. Dep.", render: (r: any) => fmtMoney(r.accumulated_dep_cents) },
            ]}
            data={(budgetAssets.fixed_assets ?? []) as any[]}
            emptyTitle="No fixed assets."
          />
        </div>
      )}

      {/* 9. USALI FINANCIAL STATEMENTS */}
      {!loading && section === "fin:statements" && statements && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard title="USALI Total Revenue" value={fmtMoney(statements.usali_pnl?.total_revenue_cents)} icon={DollarSign} />
            <SummaryCard title="Operating Expenses" value={fmtMoney(statements.usali_pnl?.total_expense_cents)} icon={Wallet} />
            <SummaryCard
              title="Gross Operating Profit (GOP)"
              value={fmtMoney(statements.usali_pnl?.gop_cents)}
              subtitle={`GOP Margin: ${statements.usali_pnl?.gop_margin_pct ?? 0}%`}
              icon={Building2}
            />
            <SummaryCard title="Total Assets" value={fmtMoney(statements.balance_sheet?.total_assets_cents)} icon={Landmark} />
          </SummaryCardGrid>

          <DataTable
            columns={[
              { key: "code", header: "Code", render: (r: any) => r.code ?? "—" },
              { key: "name", header: "Account", render: (r: any) => r.name ?? "—" },
              { key: "account_type", header: "Type", render: (r: any) => r.account_type ?? "—" },
              { key: "usali_category", header: "USALI Category", render: (r: any) => r.usali_category ?? "—" },
              { key: "dr", header: "Debit", render: (r: any) => fmtMoney(r.dr) },
              { key: "cr", header: "Credit", render: (r: any) => fmtMoney(r.cr) },
            ]}
            data={(statements.lines ?? []) as any[]}
            emptyTitle="No statement lines."
          />
        </div>
      )}

      {/* 10. APPROVALS */}
      {!loading && section === "fin:approvals" && approvalsData && (
        <DataTable
          columns={[
            { key: "reference_no", header: "Ref", render: (r: any) => r.reference_no ?? "—" },
            { key: "request_type", header: "Type", render: (r: any) => r.request_type ?? "—" },
            { key: "title", header: "Title", render: (r: any) => r.title ?? "—" },
            { key: "requested_by_name", header: "Requested By", render: (r: any) => r.requested_by_name ?? "—" },
            { key: "tier", header: "Tier", render: (r: any) => r.tier ?? "—" },
            { key: "amount_cents", header: "Amount", render: (r: any) => fmtMoney(r.amount_cents) },
            { key: "status", header: "Status", render: (r: any) => r.status ?? "—" },
            {
              key: "actions",
              header: "Decision",
              render: (r: any) =>
                r.status === "pending" ? (
                  <div className="flex items-center gap-1.5">
                    <Button size="sm" onClick={() => void handleDecideApproval(r.id, "approved")}>
                      Approve
                    </Button>
                    <Button size="sm" variant="outline" onClick={() => void handleDecideApproval(r.id, "rejected")}>
                      Reject
                    </Button>
                  </div>
                ) : (
                  <span className="text-xs text-slate-500">{r.approved_by_name}</span>
                ),
            },
          ]}
          data={(approvalsData.approvals ?? []) as any[]}
          emptyTitle="No approval requests."
        />
      )}

      {/* 11. IMMUTABLE AUDIT LOGS */}
      {!loading && section === "fin:audit" && auditLogsData && (
        <DataTable
          columns={[
            { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at ?? "—" },
            { key: "actor_name", header: "Actor", render: (r: any) => r.actor_name ?? "—" },
            { key: "actor_role", header: "Role", render: (r: any) => r.actor_role ?? "—" },
            { key: "action", header: "Action", render: (r: any) => r.action ?? "—" },
            { key: "entity_ref", header: "Reference", render: (r: any) => r.entity_ref ?? "—" },
            { key: "summary", header: "Summary", render: (r: any) => r.summary ?? "—" },
          ]}
          data={(auditLogsData.logs ?? []) as any[]}
          emptyTitle="No audit logs."
        />
      )}
    </div>
  );
}
