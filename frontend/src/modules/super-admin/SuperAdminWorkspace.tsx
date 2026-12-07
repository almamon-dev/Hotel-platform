"use client";

import { useCallback, useEffect, useMemo, useState, type FormEvent } from "react";
import {
  Activity,
  AlertTriangle,
  Building2,
  CheckCircle2,
  CreditCard,
  DollarSign,
  Headphones,
  Loader2,
  Plus,
  Server,
  ShieldCheck,
  TrendingUp,
  UserCheck,
  X,
} from "lucide-react";
import { DataTable, type DataTableColumn } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { TableActionButtons } from "@/components/common/TableActionButtons";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { apiRequest } from "@/services/auth.service";
import { formatMoney } from "@/services/pricing.service";
import { getTenantUrl } from "@/services/tenant.service";

export type SuperAdminSection =
  | "sa:overview"
  | "sa:tenants"
  | "sa:plans"
  | "sa:billing"
  | "sa:operations"
  | "sa:security";

interface SuperAdminWorkspaceProps {
  section: SuperAdminSection;
  onNavigate: (tab: SuperAdminSection) => void;
}

interface OverviewPayload {
  widgets: {
    tenants: {
      total: number;
      active: number;
      trial: number;
      past_due: number;
      suspended: number;
      cancelled: number;
    };
    revenue: {
      mrr_cents: number;
      arr_cents: number;
      this_month_collection_cents: number;
      last_month_collection_cents: number;
      mom_growth_pct: number;
    };
    receivables: {
      total_due_cents: number;
      aging_7d_cents: number;
      aging_30d_cents: number;
      aging_60d_cents: number;
    };
    growth: {
      new_signups_30d: number;
      trial_to_paid_pct: number;
      churn_pct: number;
    };
    usage: {
      total_properties: number;
      total_rooms: number;
      total_users: number;
      api_calls_today: number;
      storage_gb: number;
    };
    system_health: {
      api: string;
      database: string;
      redis: string;
      rust_engine: string;
      queue: string;
      error_rate_pct: number;
      uptime_pct: number;
    };
    support: {
      open_tickets: number;
      sla_breached: number;
    };
    alerts: {
      failed_payments: number;
      suspicious_logins: number;
      near_limit_tenants: number;
      expiring_ssl: number;
    };
  };
}

interface TenantRow {
  id: number;
  name: string;
  subdomain: string;
  email: string;
  city: string;
  country: string;
  plan: string;
  region: string;
  status: string;
  health_score: number;
  rooms_count: number;
  users_count: number;
  mrr_cents: number;
  ssl_status: string;
  created_at: string;
}

export function SuperAdminWorkspace({
  section,
  onNavigate,
}: SuperAdminWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<OverviewPayload["widgets"] | null>(null);
  const [tenants, setTenants] = useState<TenantRow[]>([]);
  const [plansData, setPlansData] = useState<{ plans: Record<string, unknown>[]; addons: Record<string, unknown>[] } | null>(null);
  const [billingData, setBillingData] = useState<{
    subscriptions: Record<string, unknown>[];
    invoices: Record<string, unknown>[];
    payments: Record<string, unknown>[];
    coupons: Record<string, unknown>[];
  } | null>(null);
  const [opsData, setOpsData] = useState<{
    tickets: Record<string, unknown>[];
    announcements: Record<string, unknown>[];
    feature_flags: Record<string, unknown>[];
  } | null>(null);
  const [secData, setSecData] = useState<{
    audit_logs: Record<string, unknown>[];
    impersonation_logs: Record<string, unknown>[];
    admin_roles: Record<string, unknown>[];
    admin_users: Record<string, unknown>[];
  } | null>(null);

  // Tenant filters & modals
  const [statusFilter, setStatusFilter] = useState("all");
  const [showCreateTenant, setShowCreateTenant] = useState(false);
  const [newName, setNewName] = useState("");
  const [newSubdomain, setNewSubdomain] = useState("");
  const [newEmail, setNewEmail] = useState("");
  const [newPlan, setNewPlan] = useState("professional");
  const [savingTenant, setSavingTenant] = useState(false);

  const [impersonateTarget, setImpersonateTarget] = useState<TenantRow | null>(null);
  const [impReason, setImpReason] = useState("");
  const [impMinutes, setImpMinutes] = useState("30");
  const [impNotify, setImpNotify] = useState(true);
  const [impersonating, setImpersonating] = useState(false);

  const [billingSubTab, setBillingSubTab] = useState<
    "subscriptions" | "invoices" | "payments" | "coupons"
  >("invoices");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "sa:overview") {
        const res = await apiRequest<OverviewPayload>("/api/v1/super-admin/overview");
        setOverview(res.widgets);
      } else if (section === "sa:tenants") {
        const res = await apiRequest<{ tenants: TenantRow[] }>(
          "/api/v1/super-admin/tenants",
        );
        setTenants(res.tenants);
      } else if (section === "sa:plans") {
        const res = await apiRequest<{
          plans: Record<string, unknown>[];
          addons: Record<string, unknown>[];
        }>("/api/v1/super-admin/plans");
        setPlansData(res);
      } else if (section === "sa:billing") {
        const res = await apiRequest<{
          subscriptions: Record<string, unknown>[];
          invoices: Record<string, unknown>[];
          payments: Record<string, unknown>[];
          coupons: Record<string, unknown>[];
        }>("/api/v1/super-admin/billing");
        setBillingData(res);
      } else if (section === "sa:operations") {
        const res = await apiRequest<{
          tickets: Record<string, unknown>[];
          announcements: Record<string, unknown>[];
          feature_flags: Record<string, unknown>[];
        }>("/api/v1/super-admin/operations");
        setOpsData(res);
      } else if (section === "sa:security") {
        const res = await apiRequest<{
          audit_logs: Record<string, unknown>[];
          impersonation_logs: Record<string, unknown>[];
          admin_roles: Record<string, unknown>[];
          admin_users: Record<string, unknown>[];
        }>("/api/v1/super-admin/security");
        setSecData(res);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load Super Admin data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleCreateTenant(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setSavingTenant(true);
    setError(null);
    try {
      await apiRequest("/api/v1/super-admin/tenants", {
        method: "POST",
        body: JSON.stringify({
          name: newName.trim(),
          subdomain: newSubdomain.trim().toLowerCase(),
          email: newEmail.trim(),
          plan: newPlan,
        }),
      });
      setNewName("");
      setNewSubdomain("");
      setNewEmail("");
      setShowCreateTenant(false);
      setNotice("Tenant created and recorded in immutable audit log.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not create tenant");
    } finally {
      setSavingTenant(false);
    }
  }

  async function handleTenantAction(tenantId: number, action: string) {
    setError(null);
    try {
      await apiRequest(`/api/v1/super-admin/tenants/${tenantId}/status`, {
        method: "PATCH",
        body: JSON.stringify({ action, reason: `Super Admin ${action}` }),
      });
      setNotice(`Tenant ${action} succeeded (audit logged).`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Tenant action failed");
    }
  }

  async function handleImpersonate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!impersonateTarget) return;
    setImpersonating(true);
    setError(null);
    try {
      const res = await apiRequest<{ token: string; tenant: { subdomain: string } }>(
        `/api/v1/super-admin/tenants/${impersonateTarget.id}/impersonate`,
        {
          method: "POST",
          body: JSON.stringify({
            reason: impReason.trim(),
            expires_minutes: Number(impMinutes),
            notify_tenant: impNotify,
          }),
        },
      );
      const url = getTenantUrl(
        res.tenant.subdomain,
        `/dashboard#token=${encodeURIComponent(res.token)}`,
      );
      window.open(url, "_blank", "noopener,noreferrer");
      setImpersonateTarget(null);
      setImpReason("");
      setNotice("Impersonation session opened in new tab and logged.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Impersonation failed");
    } finally {
      setImpersonating(false);
    }
  }

  async function handleToggleFlag(flagId: number, enabled: boolean) {
    try {
      await apiRequest(`/api/v1/super-admin/feature-flags/${flagId}`, {
        method: "PATCH",
        body: JSON.stringify({ enabled }),
      });
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to toggle feature flag");
    }
  }

  const filteredTenants = useMemo(() => {
    if (statusFilter === "all") return tenants;
    return tenants.filter((t) => t.status === statusFilter);
  }, [tenants, statusFilter]);

  const tenantColumns: DataTableColumn<TenantRow>[] = useMemo(
    () => [
      {
        key: "name",
        header: "Hotel Tenant",
        sortable: true,
        sortValue: (t) => t.name,
        render: (t) => <span className="font-semibold text-slate-900">{t.name}</span>,
      },
      {
        key: "subdomain",
        header: "Subdomain",
        render: (t) => (
          <span className="font-mono text-[11px] text-[#006a4e]">{t.subdomain}</span>
        ),
      },
      {
        key: "plan",
        header: "Plan",
        sortable: true,
        sortValue: (t) => t.plan,
        render: (t) => (
          <span className="uppercase text-[10px] font-bold text-slate-700">
            {t.plan}
          </span>
        ),
      },
      {
        key: "status",
        header: "Status",
        align: "center",
        sortable: true,
        sortValue: (t) => t.status,
        render: (t) => (
          <span
            className={`rounded-[3px] px-2 py-0.5 text-[10px] font-semibold uppercase ${
              t.status === "active"
                ? "bg-emerald-50 text-emerald-700"
                : t.status === "suspended"
                  ? "bg-amber-50 text-amber-700"
                  : "bg-rose-50 text-rose-700"
            }`}
          >
            {t.status}
          </span>
        ),
      },
      {
        key: "health",
        header: "Health",
        align: "center",
        sortable: true,
        sortValue: (t) => t.health_score,
        render: (t) => (
          <span className="font-bold tabular-nums text-[#006a4e]">
            {t.health_score}%
          </span>
        ),
      },
      {
        key: "usage",
        header: "Rooms / Users",
        align: "center",
        render: (t) => (
          <span className="tabular-nums text-slate-600">
            {t.rooms_count} / {t.users_count}
          </span>
        ),
      },
      {
        key: "mrr",
        header: "MRR",
        align: "right",
        sortable: true,
        sortValue: (t) => t.mrr_cents,
        render: (t) => (
          <span className="font-bold tabular-nums text-slate-900">
            {formatMoney(t.mrr_cents, "USD")}
          </span>
        ),
      },
      {
        key: "ssl",
        header: "SSL",
        align: "center",
        render: (t) => (
          <span
            className={`text-[10px] font-semibold uppercase ${
              t.ssl_status === "active" ? "text-emerald-700" : "text-amber-600"
            }`}
          >
            {t.ssl_status}
          </span>
        ),
      },
      {
        key: "actions",
        header: "Actions",
        align: "center",
        render: (t) => (
          <div className="inline-flex items-center gap-1.5">
            <button
              type="button"
              onClick={() => setImpersonateTarget(t)}
              title="Impersonate tenant (reason required)"
              className="h-6 px-2 rounded-[3px] bg-[#0c2e4b] hover:bg-[#0e4778] text-white text-[10px] font-semibold cursor-pointer"
            >
              Login As
            </button>
            <TableActionButtons
              size="sm"
              onEdit={() =>
                void handleTenantAction(
                  t.id,
                  t.status === "suspended" ? "activate" : "suspend",
                )
              }
              editTitle={t.status === "suspended" ? "Reactivate tenant" : "Suspend tenant"}
              onDelete={() =>
                void handleTenantAction(
                  t.id,
                  t.status === "deleted" ? "restore" : "soft_delete",
                )
              }
              deleteTitle={t.status === "deleted" ? "Restore tenant" : "Soft delete tenant"}
            />
          </div>
        ),
      },
    ],
    [],
  );

  if (loading) {
    return (
      <div className="py-12 flex items-center justify-center gap-2 text-xs text-slate-600">
        <Loader2 className="w-4 h-4 animate-spin text-[#006a4e]" />
        Loading Super Admin module...
      </div>
    );
  }

  return (
    <div className="space-y-3.5">
      {error && (
        <div className="flex items-center justify-between rounded-[3px] bg-red-50 border border-red-200 px-3.5 py-2 text-xs text-red-700">
          <span>{error}</span>
          <button type="button" onClick={() => setError(null)} className="cursor-pointer">
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}
      {notice && (
        <div className="flex items-center justify-between rounded-[3px] bg-emerald-50 border border-emerald-200 px-3.5 py-2 text-xs text-emerald-700">
          <span>{notice}</span>
          <button type="button" onClick={() => setNotice(null)} className="cursor-pointer">
            <X className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      {/* SECTION 1: ALL 8 ENTERPRISE OVERVIEW WIDGETS */}
      {section === "sa:overview" && overview && (
        <>
          <SummaryCardGrid columns={4}>
            <SummaryCard
              title="1. Tenant Summary"
              value={overview.tenants.total}
              subtitle={`Active ${overview.tenants.active} · Trial ${overview.tenants.trial} · Past Due ${overview.tenants.past_due} · Susp ${overview.tenants.suspended}`}
              icon={Building2}
              iconColor="text-[#0c2e4b]"
              onClick={() => onNavigate("sa:tenants")}
            />
            <SummaryCard
              title="2. Revenue (MRR / ARR)"
              value={formatMoney(overview.revenue.mrr_cents, "USD")}
              subtitle={`ARR ${formatMoney(overview.revenue.arr_cents, "USD")} · MoM +${overview.revenue.mom_growth_pct}%`}
              icon={DollarSign}
              iconColor="text-[#006a4e]"
              valueColor="text-[#006a4e]"
              onClick={() => onNavigate("sa:billing")}
            />
            <SummaryCard
              title="3. Receivables & Aging"
              value={formatMoney(overview.receivables.total_due_cents, "USD")}
              subtitle={`7d: ${formatMoney(overview.receivables.aging_7d_cents)} · 30d: ${formatMoney(overview.receivables.aging_30d_cents)} · 60d+: ${formatMoney(overview.receivables.aging_60d_cents)}`}
              icon={CreditCard}
              iconColor="text-amber-600"
              onClick={() => onNavigate("sa:billing")}
            />
            <SummaryCard
              title="4. Growth & Churn"
              value={`+${overview.growth.new_signups_30d} Hotels`}
              subtitle={`Trial→Paid ${overview.growth.trial_to_paid_pct}% · Churn ${overview.growth.churn_pct}%`}
              icon={TrendingUp}
              iconColor="text-blue-600"
              onClick={() => onNavigate("sa:tenants")}
            />
          </SummaryCardGrid>

          <SummaryCardGrid columns={4}>
            <SummaryCard
              title="5. Platform Usage"
              value={`${overview.usage.total_rooms} Rooms`}
              subtitle={`${overview.usage.total_properties} Props · ${overview.usage.total_users} Users · ${overview.usage.api_calls_today.toLocaleString()} API/d · ${overview.usage.storage_gb}GB`}
              icon={Activity}
              iconColor="text-[#0c2e4b]"
            />
            <SummaryCard
              title="6. System Health"
              value={`${overview.system_health.uptime_pct}% Uptime`}
              subtitle={`DB: ${overview.system_health.database} · Redis: ${overview.system_health.redis} · Rust: ${overview.system_health.rust_engine}`}
              icon={Server}
              iconColor="text-[#006a4e]"
              valueColor="text-[#006a4e]"
              onClick={() => onNavigate("sa:operations")}
            />
            <SummaryCard
              title="7. Support & SLA"
              value={`${overview.support.open_tickets} Open`}
              subtitle={`SLA Breached: ${overview.support.sla_breached}`}
              icon={Headphones}
              iconColor="text-blue-600"
              onClick={() => onNavigate("sa:operations")}
            />
            <SummaryCard
              title="8. Live Alerts"
              value={
                overview.alerts.failed_payments +
                overview.alerts.expiring_ssl +
                overview.alerts.suspicious_logins
              }
              subtitle={`Failed Pay: ${overview.alerts.failed_payments} · Expiring SSL: ${overview.alerts.expiring_ssl} · Login: ${overview.alerts.suspicious_logins}`}
              icon={AlertTriangle}
              iconColor="text-rose-600"
              valueColor="text-rose-600"
              onClick={() => onNavigate("sa:security")}
            />
          </SummaryCardGrid>

          {/* Live Infrastructure Health Strip */}
          <div className="grid grid-cols-1 md:grid-cols-5 gap-2.5">
            {(
              [
                ["Laravel API", overview.system_health.api],
                ["PostgreSQL 17", overview.system_health.database],
                ["Redis 7 Cache", overview.system_health.redis],
                ["Rust Pricing Engine", overview.system_health.rust_engine],
                ["Job Queue", overview.system_health.queue],
              ] as const
            ).map(([label, state]) => (
              <div
                key={label}
                className="rounded-[3px] bg-white p-3 shadow-xs flex items-center justify-between"
              >
                <span className="text-xs font-bold text-slate-800">{label}</span>
                <span
                  className={`inline-flex items-center gap-1 text-[10px] font-bold uppercase ${
                    state === "operational" ? "text-[#006a4e]" : "text-amber-600"
                  }`}
                >
                  <CheckCircle2 className="w-3.5 h-3.5" />
                  {state}
                </span>
              </div>
            ))}
          </div>
        </>
      )}

      {/* SECTION 2.ক: TENANT MANAGEMENT */}
      {section === "sa:tenants" && (
        <>
          {showCreateTenant && (
            <form
              onSubmit={handleCreateTenant}
              className="rounded-[3px] bg-white p-4 shadow-xs space-y-3"
            >
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-bold text-slate-900">
                  Manual Tenant Creation
                </h3>
                <button
                  type="button"
                  onClick={() => setShowCreateTenant(false)}
                  className="cursor-pointer text-slate-400"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div className="flex flex-col gap-1.5">
                  <Label required>Hotel Name</Label>
                  <Input
                    value={newName}
                    onChange={(e) => setNewName(e.target.value)}
                    placeholder="InterContinental Dhaka"
                    required
                  />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Subdomain</Label>
                  <Input
                    value={newSubdomain}
                    onChange={(e) => setNewSubdomain(e.target.value)}
                    placeholder="intercontinental-dhaka"
                    required
                  />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Owner Email</Label>
                  <Input
                    type="email"
                    value={newEmail}
                    onChange={(e) => setNewEmail(e.target.value)}
                    placeholder="owner@hotel.com"
                    required
                  />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Plan</Label>
                  <select
                    value={newPlan}
                    onChange={(e) => setNewPlan(e.target.value)}
                    className="h-10 rounded-[3px] border border-[#dce0e8] bg-transparent px-3 text-xs outline-none"
                  >
                    <option value="starter">Starter</option>
                    <option value="professional">Professional</option>
                    <option value="enterprise">Enterprise</option>
                    <option value="custom">Custom Contract</option>
                  </select>
                </div>
              </div>
              <div className="flex justify-end gap-2">
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  onClick={() => setShowCreateTenant(false)}
                  className="rounded-[3px]"
                >
                  Cancel
                </Button>
                <Button
                  type="submit"
                  size="sm"
                  disabled={savingTenant}
                  className="rounded-[3px] bg-[#006a4e] text-white hover:bg-[#005740]"
                >
                  {savingTenant && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
                  Create Tenant
                </Button>
              </div>
            </form>
          )}

          {/* Mandatory-Reason Impersonation Modal (Rule 5.2) */}
          {impersonateTarget && (
            <form
              onSubmit={handleImpersonate}
              className="rounded-[3px] bg-white p-4 shadow-sm border-l-4 border-[#0c2e4b] space-y-3"
            >
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <UserCheck className="w-4 h-4 text-[#0c2e4b]" />
                  <h3 className="text-xs font-bold text-slate-900">
                    Impersonate Tenant: {impersonateTarget.name} ({impersonateTarget.subdomain})
                  </h3>
                </div>
                <button
                  type="button"
                  onClick={() => setImpersonateTarget(null)}
                  className="cursor-pointer text-slate-400"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="sm:col-span-2 flex flex-col gap-1.5">
                  <Label required>Mandatory Reason (Audit Logged)</Label>
                  <Input
                    value={impReason}
                    onChange={(e) => setImpReason(e.target.value)}
                    placeholder="Ticket #SUP-0001: Verify Mushak VAT & room rate settings"
                    required
                  />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Session Time Limit (Minutes)</Label>
                  <Input
                    type="number"
                    min={5}
                    max={120}
                    value={impMinutes}
                    onChange={(e) => setImpMinutes(e.target.value)}
                    required
                  />
                </div>
              </div>
              <div className="flex items-center justify-between">
                <label className="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={impNotify}
                    onChange={(e) => setImpNotify(e.target.checked)}
                  />
                  Notify tenant owner about this support login
                </label>
                <Button
                  type="submit"
                  size="sm"
                  disabled={impersonating}
                  className="rounded-[3px] bg-[#0c2e4b] text-white"
                >
                  {impersonating && <Loader2 className="w-3.5 h-3.5 animate-spin" />}
                  Start Audited Impersonation
                </Button>
              </div>
            </form>
          )}

          <DataTable
            data={filteredTenants}
            columns={tenantColumns}
            rowKey={(t) => String(t.id)}
            searchPlaceholder="Search hotel name, subdomain, email..."
            searchFilter={(t, q) =>
              t.name.toLowerCase().includes(q) ||
              t.subdomain.toLowerCase().includes(q) ||
              (t.email ?? "").toLowerCase().includes(q)
            }
            toolbarFilters={
              <div className="flex items-center gap-1.5">
                {["all", "active", "trial", "suspended", "deleted"].map((st) => (
                  <button
                    key={st}
                    type="button"
                    onClick={() => setStatusFilter(st)}
                    className={`h-8 rounded-[3px] px-2.5 text-xs font-semibold capitalize cursor-pointer ${
                      statusFilter === st
                        ? "bg-[#006a4e] text-white"
                        : "border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                    }`}
                  >
                    {st}
                  </button>
                ))}
              </div>
            }
            headerActions={
              <button
                type="button"
                onClick={() => setShowCreateTenant((p) => !p)}
                className="h-8 px-3 rounded-[3px] bg-[#006a4e] hover:bg-[#005740] text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" />
                Add Tenant
              </button>
            }
          />
        </>
      )}

      {/* SECTION 2.গ: PLANS & ADDONS */}
      {section === "sa:plans" && plansData && (
        <div className="space-y-3.5">
          <SummaryCardGrid columns={4}>
            {plansData.plans.map((p) => (
              <SummaryCard
                key={String(p.id)}
                title={String(p.name)}
                value={formatMoney(Number(p.monthly_price_cents), String(p.currency))}
                subtitle={`Model: ${String(p.pricing_model)} · Max ${String(p.max_rooms)} rooms · ${String(p.max_users)} users`}
                icon={DollarSign}
                iconColor="text-[#006a4e]"
              />
            ))}
          </SummaryCardGrid>

          <DataTable
            data={plansData.addons}
            rowKey={(a) => String(a.id)}
            searchPlaceholder="Search add-ons..."
            searchFilter={(a, q) => String(a.name).toLowerCase().includes(q)}
            columns={[
              { key: "code", header: "Code", render: (a) => <span className="font-mono">{String(a.code)}</span> },
              { key: "name", header: "Add-on Name", render: (a) => <span className="font-semibold text-slate-900">{String(a.name)}</span> },
              { key: "cat", header: "Category", render: (a) => <span className="uppercase text-[10px] font-bold">{String(a.category)}</span> },
              { key: "price", header: "Price", align: "right", render: (a) => <span className="font-bold">{formatMoney(Number(a.price_cents), String(a.currency))}</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.ঘ-ছ: BILLING, SUBSCRIPTIONS, INVOICES (MUSHAK VAT), PAYMENTS (bKash/SSLCommerz), COUPONS */}
      {section === "sa:billing" && billingData && (
        <div className="space-y-3">
          <div className="flex flex-wrap gap-1.5">
            {(["invoices", "payments", "subscriptions", "coupons"] as const).map((tab) => (
              <button
                key={tab}
                type="button"
                onClick={() => setBillingSubTab(tab)}
                className={`rounded-[3px] px-3 py-1.5 text-xs font-semibold capitalize cursor-pointer ${
                  billingSubTab === tab
                    ? "bg-[#006a4e] text-white"
                    : "bg-white text-slate-700 shadow-xs hover:bg-slate-50"
                }`}
              >
                {tab}
              </button>
            ))}
          </div>

          {billingSubTab === "invoices" && (
            <DataTable
              data={billingData.invoices}
              rowKey={(i) => String(i.id)}
              searchPlaceholder="Search invoice # or hotel..."
              searchFilter={(i, q) =>
                String(i.invoice_number).toLowerCase().includes(q) ||
                String(i.tenant_name).toLowerCase().includes(q)
              }
              columns={[
                { key: "inv", header: "Invoice #", render: (i) => <span className="font-mono font-semibold text-slate-900">{String(i.invoice_number)}</span> },
                { key: "tenant", header: "Hotel Tenant", render: (i) => <span className="font-semibold">{String(i.tenant_name)}</span> },
                { key: "mushak", header: "Mushak VAT #", render: (i) => <span className="font-mono text-[#006a4e]">{String(i.mushak_number ?? "—")}</span> },
                { key: "due", header: "Due Date", render: (i) => <span>{String(i.due_date ?? "—")}</span> },
                { key: "status", header: "Status", align: "center", render: (i) => <span className="uppercase text-[10px] font-bold">{String(i.status)}</span> },
                { key: "total", header: "Total (incl. VAT)", align: "right", render: (i) => <span className="font-bold">{formatMoney(Number(i.total_cents), String(i.currency))}</span> },
              ]}
            />
          )}

          {billingSubTab === "payments" && (
            <DataTable
              data={billingData.payments}
              rowKey={(p) => String(p.id)}
              searchPlaceholder="Search gateway or ref..."
              searchFilter={(p, q) =>
                String(p.gateway).toLowerCase().includes(q) ||
                String(p.tenant_name).toLowerCase().includes(q)
              }
              columns={[
                { key: "ref", header: "Transaction Ref", render: (p) => <span className="font-mono">{String(p.transaction_ref)}</span> },
                { key: "tenant", header: "Hotel", render: (p) => <span className="font-semibold">{String(p.tenant_name)}</span> },
                { key: "gw", header: "Gateway", render: (p) => <span className="uppercase font-bold text-[#006a4e]">{String(p.gateway)}</span> },
                { key: "status", header: "Status", align: "center", render: (p) => <span className="uppercase text-[10px] font-bold">{String(p.status)}</span> },
                { key: "amt", header: "Amount", align: "right", render: (p) => <span className="font-bold">{formatMoney(Number(p.amount_cents), String(p.currency))}</span> },
              ]}
            />
          )}

          {billingSubTab === "subscriptions" && (
            <DataTable
              data={billingData.subscriptions}
              rowKey={(s) => String(s.id)}
              searchPlaceholder="Search hotel subscription..."
              searchFilter={(s, q) => String(s.tenant_name).toLowerCase().includes(q)}
              columns={[
                { key: "tenant", header: "Hotel Tenant", render: (s) => <span className="font-semibold">{String(s.tenant_name)}</span> },
                { key: "plan", header: "Plan", render: (s) => <span>{String(s.plan_name ?? "Starter")}</span> },
                { key: "cycle", header: "Cycle", render: (s) => <span className="capitalize">{String(s.billing_cycle)}</span> },
                { key: "status", header: "Status", align: "center", render: (s) => <span className="uppercase text-[10px] font-bold">{String(s.status)}</span> },
                { key: "mrr", header: "MRR", align: "right", render: (s) => <span className="font-bold">{formatMoney(Number(s.mrr_cents), "USD")}</span> },
              ]}
            />
          )}

          {billingSubTab === "coupons" && (
            <DataTable
              data={billingData.coupons}
              rowKey={(c) => String(c.id)}
              columns={[
                { key: "code", header: "Coupon Code", render: (c) => <span className="font-mono font-bold text-[#006a4e]">{String(c.code)}</span> },
                { key: "type", header: "Type", render: (c) => <span className="capitalize">{String(c.discount_type)}</span> },
                { key: "val", header: "Value", render: (c) => <span className="font-bold">{String(c.discount_type) === "percent" ? `${String(c.discount_value)}%` : formatMoney(Number(c.discount_value))}</span> },
                { key: "used", header: "Redemptions", align: "center", render: (c) => <span>{String(c.redeemed_count)} / {String(c.max_redemptions ?? "∞")}</span> },
              ]}
            />
          )}
        </div>
      )}

      {/* SECTION 2.ঝ, ঞ: SUPPORT TICKETS, ANNOUNCEMENTS & LIVE FEATURE FLAGS */}
      {section === "sa:operations" && opsData && (
        <div className="space-y-3.5">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            {opsData.feature_flags.map((flag) => {
              const enabled = Boolean(flag.enabled);
              return (
                <div
                  key={String(flag.id)}
                  className="rounded-[3px] bg-white p-3.5 shadow-xs flex items-center justify-between gap-3"
                >
                  <div className="min-w-0">
                    <div className="text-xs font-bold text-slate-900">
                      {String(flag.name)}
                    </div>
                    <div className="text-[11px] text-slate-500 truncate">
                      {String(flag.description ?? flag.key)} · Rollout {String(flag.rollout_percentage)}%
                    </div>
                  </div>
                  <button
                    type="button"
                    onClick={() => void handleToggleFlag(Number(flag.id), !enabled)}
                    className={`h-7 px-3 rounded-[3px] text-[11px] font-semibold cursor-pointer shrink-0 ${
                      enabled
                        ? "bg-[#006a4e] text-white"
                        : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                    }`}
                  >
                    {enabled ? "Enabled" : "Disabled"}
                  </button>
                </div>
              );
            })}
          </div>

          <DataTable
            data={opsData.tickets}
            rowKey={(t) => String(t.id)}
            searchPlaceholder="Search support tickets..."
            searchFilter={(t, q) =>
              String(t.subject).toLowerCase().includes(q) ||
              String(t.tenant_name).toLowerCase().includes(q)
            }
            columns={[
              { key: "num", header: "Ticket #", render: (t) => <span className="font-mono font-bold">{String(t.ticket_number)}</span> },
              { key: "tenant", header: "Hotel", render: (t) => <span className="font-semibold">{String(t.tenant_name)}</span> },
              { key: "sub", header: "Subject", render: (t) => <span>{String(t.subject)}</span> },
              { key: "prio", header: "Priority", align: "center", render: (t) => <span className="uppercase text-[10px] font-bold text-amber-700">{String(t.priority)}</span> },
              { key: "status", header: "Status", align: "center", render: (t) => <span className="uppercase text-[10px] font-bold">{String(t.status)}</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.ট, ড & 4: IMMUTABLE AUDIT LOGS, IMPERSONATION LOGS & 6 SUPER ADMIN ROLES */}
      {section === "sa:security" && secData && (
        <div className="space-y-3.5">
          <SummaryCardGrid columns={3}>
            {secData.admin_roles.map((role) => (
              <SummaryCard
                key={String(role.id)}
                title={`Super Admin Role: ${String(role.name)}`}
                value={String(role.key).toUpperCase()}
                subtitle={String(role.permissions_summary)}
                icon={ShieldCheck}
                iconColor="text-[#0c2e4b]"
              />
            ))}
          </SummaryCardGrid>

          <DataTable
            data={secData.audit_logs}
            rowKey={(l) => String(l.id)}
            searchPlaceholder="Search immutable platform audit logs..."
            searchFilter={(l, q) =>
              String(l.action).toLowerCase().includes(q) ||
              String(l.actor_email ?? "").toLowerCase().includes(q)
            }
            columns={[
              { key: "action", header: "Action (Immutable)", render: (l) => <span className="font-mono font-bold text-[#0c2e4b]">{String(l.action)}</span> },
              { key: "actor", header: "Actor", render: (l) => <span>{String(l.actor_email ?? "system")}</span> },
              { key: "tenant", header: "Tenant", render: (l) => <span>{String(l.tenant_name ?? "Platform")}</span> },
              { key: "ip", header: "IP", render: (l) => <span className="font-mono text-slate-500">{String(l.ip_address ?? "—")}</span> },
              { key: "at", header: "Timestamp", render: (l) => <span className="tabular-nums text-slate-500">{String(l.created_at)}</span> },
            ]}
          />
        </div>
      )}
    </div>
  );
}

