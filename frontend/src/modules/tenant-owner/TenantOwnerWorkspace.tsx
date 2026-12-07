"use client";

import { useCallback, useEffect, useState, type FormEvent } from "react";
import {
  AlertTriangle,
  Building2,
  CheckCircle2,
  CreditCard,
  DollarSign,
  Gauge,
  Key,
  ListChecks,
  Loader2,
  Plug,
  Plus,
  ShieldAlert,
  Trash2,
  X,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { apiRequest } from "@/services/auth.service";
import { formatMoney } from "@/services/pricing.service";

export type TenantOwnerSection =
  | "owner:overview"
  | "owner:properties"
  | "owner:departments"
  | "owner:users"
  | "owner:finance"
  | "owner:integrations"
  | "owner:compliance";

interface TenantOwnerWorkspaceProps {
  section: TenantOwnerSection;
  onNavigate: (tab: TenantOwnerSection) => void;
}

export function TenantOwnerWorkspace({
  section,
  onNavigate,
}: TenantOwnerWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [propsData, setPropsData] = useState<{
    properties: Record<string, any>[];
    room_types: Record<string, any>[];
  } | null>(null);
  const [deptData, setDeptData] = useState<{
    departments: Record<string, any>[];
    outlets: Record<string, any>[];
  } | null>(null);
  const [usersData, setUsersData] = useState<{
    users: Record<string, any>[];
    roles: Record<string, any>[];
    approval_rules: Record<string, any>[];
  } | null>(null);
  const [financeData, setFinanceData] = useState<{
    invoices: Record<string, any>[];
    tax_rates: Record<string, any>[];
    currencies: Record<string, any>[];
    exchange_rates: Record<string, any>[];
    branding: Record<string, any> | null;
    settings: Record<string, any> | null;
  } | null>(null);
  const [intData, setIntData] = useState<{
    integrations: Record<string, any>[];
    api_keys: Record<string, any>[];
  } | null>(null);
  const [compData, setCompData] = useState<{
    onboarding_steps: Record<string, any>[];
    audit_logs: Record<string, any>[];
    backups: Record<string, any>[];
    tickets: Record<string, any>[];
  } | null>(null);

  // Forms
  const [showAddProp, setShowAddProp] = useState(false);
  const [propName, setPropName] = useState("");
  const [propCity, setPropCity] = useState("Cox's Bazar");
  const [propStars, setPropStars] = useState("5");

  const [showAddDept, setShowAddDept] = useState(false);
  const [deptName, setDeptName] = useState("");
  const [deptCode, setDeptCode] = useState("");

  const [showAddStaff, setShowAddStaff] = useState(false);
  const [staffName, setStaffName] = useState("");
  const [staffEmail, setStaffEmail] = useState("");
  const [staffRole, setStaffRole] = useState("front_desk");
  const [staffPassword, setStaffPassword] = useState("Password123!");

  const [newKeyName, setNewKeyName] = useState("");
  const [oneTimeKey, setOneTimeKey] = useState<string | null>(null);

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "owner:overview") {
        const res = await apiRequest<{ widgets: Record<string, any> }>(
          "/api/v1/owner/overview",
        );
        setOverview(res.widgets);
      } else if (section === "owner:properties") {
        setPropsData(await apiRequest("/api/v1/owner/properties"));
      } else if (section === "owner:departments") {
        setDeptData(await apiRequest("/api/v1/owner/departments"));
      } else if (section === "owner:users") {
        setUsersData(await apiRequest("/api/v1/owner/users-roles"));
      } else if (section === "owner:finance") {
        setFinanceData(await apiRequest("/api/v1/owner/finance-config"));
      } else if (section === "owner:integrations") {
        setIntData(await apiRequest("/api/v1/owner/integrations"));
      } else if (section === "owner:compliance") {
        setCompData(await apiRequest("/api/v1/owner/compliance"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load owner module");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleCreateProperty(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await apiRequest("/api/v1/owner/properties", {
        method: "POST",
        body: JSON.stringify({
          name: propName.trim(),
          city: propCity.trim(),
          star_rating: Number(propStars),
        }),
      });
      setPropName("");
      setShowAddProp(false);
      setNotice("Property added and recorded in tenant audit log.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to create property");
    }
  }

  async function handleToggleProperty(id: number) {
    try {
      await apiRequest(`/api/v1/owner/properties/${id}/toggle`, { method: "PATCH" });
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not toggle property");
    }
  }

  async function handleCreateDept(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await apiRequest("/api/v1/owner/departments", {
        method: "POST",
        body: JSON.stringify({
          name: deptName.trim(),
          cost_center_code: deptCode.trim() || undefined,
        }),
      });
      setDeptName("");
      setDeptCode("");
      setShowAddDept(false);
      setNotice("Department created.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to add department");
    }
  }

  async function handleInviteStaff(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      await apiRequest("/api/v1/owner/staff", {
        method: "POST",
        body: JSON.stringify({
          name: staffName.trim(),
          email: staffEmail.trim(),
          role: staffRole,
          password: staffPassword,
        }),
      });
      setStaffName("");
      setStaffEmail("");
      setShowAddStaff(false);
      setNotice("Staff user created and assigned role.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to invite staff");
    }
  }

  async function handleGenerateApiKey(e: FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      const res = await apiRequest<{ plain_text_key: string }>(
        "/api/v1/owner/api-keys",
        {
          method: "POST",
          body: JSON.stringify({ name: newKeyName.trim() }),
        },
      );
      setOneTimeKey(res.plain_text_key);
      setNewKeyName("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not create API key");
    }
  }

  async function handleRevokeKey(id: number) {
    try {
      await apiRequest(`/api/v1/owner/api-keys/${id}`, { method: "DELETE" });
      setNotice("API key revoked.");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not revoke key");
    }
  }

  async function handleToggleStep(id: number) {
    try {
      await apiRequest(`/api/v1/owner/onboarding/${id}/toggle`, { method: "PATCH" });
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not update onboarding step");
    }
  }

  if (loading) {
    return (
      <div className="py-12 flex items-center justify-center gap-2 text-xs text-slate-600">
        <Loader2 className="w-4 h-4 animate-spin text-[#006a4e]" />
        Loading Tenant Owner Dashboard...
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

      {/* SECTION 1: ALL 9 ENTERPRISE TENANT OWNER WIDGETS */}
      {section === "owner:overview" && overview && (
        <>
          <SummaryCardGrid columns={4}>
            <SummaryCard
              title="1. Property Summary"
              value={`${overview.property_summary.total_properties} Properties`}
              subtitle={`Open ${overview.property_summary.open_properties} · Occupancy ${overview.property_summary.occupancy_pct}%`}
              icon={Building2}
              iconColor="text-[#0c2e4b]"
              onClick={() => onNavigate("owner:properties")}
            />
            <SummaryCard
              title="2. Group KPI (ADR / RevPAR)"
              value={formatMoney(overview.group_kpi.adr_cents, overview.group_kpi.currency)}
              subtitle={`RevPAR ${formatMoney(overview.group_kpi.revpar_cents, overview.group_kpi.currency)} · Rev ${formatMoney(overview.group_kpi.total_revenue_cents, overview.group_kpi.currency)}`}
              icon={DollarSign}
              iconColor="text-[#006a4e]"
              valueColor="text-[#006a4e]"
              onClick={() => onNavigate("owner:finance")}
            />
            <SummaryCard
              title="3. Subscription & Plan"
              value={overview.subscription.plan_name}
              subtitle={`Renew: ${overview.subscription.renewal_date} · Due: ${formatMoney(overview.subscription.due_cents)}`}
              icon={CreditCard}
              iconColor="text-blue-600"
              onClick={() => onNavigate("owner:finance")}
            />
            <SummaryCard
              title="4. Plan Limit Usage"
              value={`${overview.limits.users_used}/${overview.limits.users_max} Users`}
              subtitle={`Props ${overview.limits.properties_used}/${overview.limits.properties_max} · Rooms ${overview.limits.rooms_used}/${overview.limits.rooms_max} · ${overview.limits.storage_used_gb}GB`}
              icon={Gauge}
              iconColor="text-amber-600"
              onClick={() => onNavigate("owner:users")}
            />
          </SummaryCardGrid>

          <SummaryCardGrid columns={4}>
            <SummaryCard
              title="5. Onboarding Progress"
              value={`${overview.onboarding.progress_pct}%`}
              subtitle={`${overview.onboarding.completed} of ${overview.onboarding.total} Go-Live steps done`}
              icon={ListChecks}
              iconColor="text-[#006a4e]"
              valueColor="text-[#006a4e]"
              onClick={() => onNavigate("owner:compliance")}
            />
            <SummaryCard
              title="6. Security & 2FA"
              value={`${overview.security.users_without_2fa} No-2FA`}
              subtitle={`Suspicious logins: ${overview.security.suspicious_logins}`}
              icon={ShieldAlert}
              iconColor="text-rose-600"
              onClick={() => onNavigate("owner:users")}
            />
            <SummaryCard
              title="7. Integration Health"
              value={`${overview.integrations.connected}/${overview.integrations.total} Active`}
              subtitle="OTA, bKash/SSLCommerz, SMS & Hardware"
              icon={Plug}
              iconColor="text-blue-600"
              onClick={() => onNavigate("owner:integrations")}
            />
            <SummaryCard
              title="8. Alerts"
              value={
                (overview.alerts.near_limit ? 1 : 0) +
                (overview.alerts.has_due ? 1 : 0) +
                overview.alerts.disconnected_integrations
              }
              subtitle={`Due: ${overview.alerts.has_due ? "Yes" : "No"} · Offline Sync: ${overview.alerts.disconnected_integrations}`}
              icon={AlertTriangle}
              iconColor="text-amber-600"
              onClick={() => onNavigate("owner:integrations")}
            />
          </SummaryCardGrid>

          {/* 9. Recent Activity (Audit Summary) */}
          <DataTable
            data={overview.recent_activity ?? []}
            rowKey={(a: Record<string, any>) => String(a.id)}
            emptyTitle="No recent owner activity yet"
            emptyDescription="Create a property, invite staff, or toggle onboarding steps to see immutable audit records."
            columns={[
              { key: "mod", header: "Module", render: (a) => <span className="uppercase text-[10px] font-bold text-[#006a4e]">{String(a.module)}</span> },
              { key: "act", header: "Action", render: (a) => <span className="font-mono font-semibold text-slate-900">{String(a.action)}</span> },
              { key: "by", header: "User", render: (a) => <span>{String(a.user_email ?? "system")}</span> },
              { key: "at", header: "Timestamp", render: (a) => <span className="tabular-nums text-slate-500">{String(a.created_at)}</span> },
            ]}
          />
        </>
      )}

      {/* SECTION 2.ক: PROPERTIES & ROOM TYPES */}
      {section === "owner:properties" && propsData && (
        <div className="space-y-3.5">
          {showAddProp && (
            <form
              onSubmit={handleCreateProperty}
              className="rounded-[3px] bg-white p-4 shadow-xs space-y-3"
            >
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-bold text-slate-900">Add New Property</h3>
                <button type="button" onClick={() => setShowAddProp(false)} className="cursor-pointer">
                  <X className="w-4 h-4 text-slate-400" />
                </button>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="flex flex-col gap-1.5">
                  <Label required>Property Name</Label>
                  <Input value={propName} onChange={(e) => setPropName(e.target.value)} placeholder="Aurelia Beach Resort" required />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>City</Label>
                  <Input value={propCity} onChange={(e) => setPropCity(e.target.value)} required />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Star Rating</Label>
                  <Input type="number" min={1} max={5} value={propStars} onChange={(e) => setPropStars(e.target.value)} required />
                </div>
              </div>
              <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" size="sm" onClick={() => setShowAddProp(false)} className="rounded-[3px]">Cancel</Button>
                <Button type="submit" size="sm" className="rounded-[3px] bg-[#006a4e] text-white">Save Property</Button>
              </div>
            </form>
          )}

          <DataTable
            data={propsData.properties}
            rowKey={(p) => String(p.id)}
            searchPlaceholder="Search properties..."
            searchFilter={(p, q) => String(p.name).toLowerCase().includes(q) || String(p.city).toLowerCase().includes(q)}
            headerActions={
              <button
                type="button"
                onClick={() => setShowAddProp((v) => !v)}
                className="h-8 px-3 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" />
                Add Property
              </button>
            }
            columns={[
              { key: "name", header: "Property Name", render: (p) => <span className="font-semibold text-slate-900">{String(p.name)}</span> },
              { key: "city", header: "City", render: (p) => <span>{String(p.city)}</span> },
              { key: "stars", header: "Rating", align: "center", render: (p) => <span className="font-bold text-amber-600">{String(p.star_rating)}★</span> },
              { key: "cio", header: "Check-In / Out", render: (p) => <span className="font-mono">{String(p.check_in_time)} / {String(p.check_out_time)}</span> },
              { key: "status", header: "Status", align: "center", render: (p) => <span className={`uppercase text-[10px] font-bold ${p.status === "open" ? "text-[#006a4e]" : "text-rose-600"}`}>{String(p.status)}</span> },
              {
                key: "act",
                header: "Action",
                align: "center",
                render: (p) => (
                  <button
                    type="button"
                    onClick={() => void handleToggleProperty(Number(p.id))}
                    className="h-6 px-2 rounded-[3px] bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold text-slate-700 cursor-pointer"
                  >
                    {p.status === "open" ? "Close Bookings" : "Re-Open"}
                  </button>
                ),
              },
            ]}
          />

          <DataTable
            data={propsData.room_types}
            rowKey={(rt) => String(rt.id)}
            columns={[
              { key: "name", header: "Room Type", render: (rt) => <span className="font-semibold text-slate-900">{String(rt.name)}</span> },
              { key: "occ", header: "Max Occupancy", align: "center", render: (rt) => <span>{String(rt.max_occupancy)} Guests</span> },
              { key: "rate", header: "Base Rate", align: "right", render: (rt) => <span className="font-bold">{formatMoney(Number(rt.base_rate_cents))}</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.খ: DEPARTMENTS & OUTLETS */}
      {section === "owner:departments" && deptData && (
        <div className="space-y-3.5">
          {showAddDept && (
            <form onSubmit={handleCreateDept} className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="flex flex-col gap-1.5">
                  <Label required>Department Name</Label>
                  <Input value={deptName} onChange={(e) => setDeptName(e.target.value)} placeholder="Spa & Recreation" required />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label>Cost Center Code</Label>
                  <Input value={deptCode} onChange={(e) => setDeptCode(e.target.value)} placeholder="CC-600" />
                </div>
              </div>
              <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" size="sm" onClick={() => setShowAddDept(false)} className="rounded-[3px]">Cancel</Button>
                <Button type="submit" size="sm" className="rounded-[3px] bg-[#006a4e] text-white">Save Department</Button>
              </div>
            </form>
          )}

          <DataTable
            data={deptData.departments}
            rowKey={(d) => String(d.id)}
            headerActions={
              <button
                type="button"
                onClick={() => setShowAddDept((v) => !v)}
                className="h-8 px-3 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" />
                Add Department
              </button>
            }
            columns={[
              { key: "name", header: "Department", render: (d) => <span className="font-semibold text-slate-900">{String(d.name)}</span> },
              { key: "cc", header: "Cost Center", render: (d) => <span className="font-mono text-[#006a4e]">{String(d.cost_center_code)}</span> },
              { key: "head", header: "Department Head", render: (d) => <span>{String(d.head_name)}</span> },
              { key: "st", header: "Status", align: "center", render: (d) => <span className="uppercase text-[10px] font-bold text-[#006a4e]">{String(d.status)}</span> },
            ]}
          />

          <DataTable
            data={deptData.outlets}
            rowKey={(o) => String(o.id)}
            columns={[
              { key: "name", header: "Outlet", render: (o) => <span className="font-semibold text-slate-900">{String(o.name)}</span> },
              { key: "type", header: "Type", render: (o) => <span className="uppercase text-[10px] font-bold">{String(o.type)}</span> },
              { key: "rc", header: "Revenue Center", render: (o) => <span className="font-mono">{String(o.revenue_center_code)}</span> },
              { key: "hrs", header: "Open Hours", render: (o) => <span>{String(o.open_hours)}</span> },
              { key: "tax", header: "SC / VAT", align: "right", render: (o) => <span>{String(o.service_charge_pct)}% / {String(o.tax_pct)}%</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.গ & ঘ: STAFF USERS, ROLES & APPROVAL RULES */}
      {section === "owner:users" && usersData && (
        <div className="space-y-3.5">
          {showAddStaff && (
            <form onSubmit={handleInviteStaff} className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
              <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div className="flex flex-col gap-1.5">
                  <Label required>Staff Name</Label>
                  <Input value={staffName} onChange={(e) => setStaffName(e.target.value)} placeholder="Rafiq Front Desk" required />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Work Email</Label>
                  <Input type="email" value={staffEmail} onChange={(e) => setStaffEmail(e.target.value)} placeholder="rafiq@hotel.com" required />
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Role</Label>
                  <select
                    value={staffRole}
                    onChange={(e) => setStaffRole(e.target.value)}
                    className="h-10 rounded-[3px] border border-[#dce0e8] bg-transparent px-3 text-xs outline-none"
                  >
                    <option value="gm">GM / Executive</option>
                    <option value="front_desk">Front Desk</option>
                    <option value="housekeeping">Housekeeping</option>
                    <option value="fb_pos">F&B / POS</option>
                    <option value="finance">Finance</option>
                    <option value="inventory">Inventory</option>
                    <option value="hr">HR</option>
                    <option value="revenue_manager">Revenue Manager</option>
                    <option value="leisure">Spa / Events / Gym</option>
                    <option value="security">Security</option>
                  </select>
                </div>
                <div className="flex flex-col gap-1.5">
                  <Label required>Initial Password</Label>
                  <Input type="password" value={staffPassword} onChange={(e) => setStaffPassword(e.target.value)} required />
                </div>
              </div>
              <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" size="sm" onClick={() => setShowAddStaff(false)} className="rounded-[3px]">Cancel</Button>
                <Button type="submit" size="sm" className="rounded-[3px] bg-[#006a4e] text-white">Create Staff Account</Button>
              </div>
            </form>
          )}

          <DataTable
            data={usersData.users}
            rowKey={(u) => String(u.id)}
            searchPlaceholder="Search hotel staff..."
            searchFilter={(u, q) => String(u.name).toLowerCase().includes(q) || String(u.email).toLowerCase().includes(q)}
            headerActions={
              <button
                type="button"
                onClick={() => setShowAddStaff((v) => !v)}
                className="h-8 px-3 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-3.5 h-3.5" />
                Invite Staff
              </button>
            }
            columns={[
              { key: "name", header: "Staff Name", render: (u) => <span className="font-semibold text-slate-900">{String(u.name)}</span> },
              { key: "email", header: "Email", render: (u) => <span>{String(u.email)}</span> },
              { key: "role", header: "Assigned Role", render: (u) => <span className="uppercase text-[10px] font-bold text-[#0c2e4b]">{String(u.role)}</span> },
            ]}
          />

          <DataTable
            data={usersData.approval_rules}
            rowKey={(r) => String(r.id)}
            columns={[
              { key: "type", header: "Approval Type", render: (r) => <span className="uppercase text-[10px] font-bold text-[#006a4e]">{String(r.rule_type)}</span> },
              { key: "cond", header: "Threshold / Condition", render: (r) => <span className="font-semibold text-slate-900">{String(r.condition_label)}</span> },
              { key: "app", header: "Approver Role", render: (r) => <span className="uppercase text-[10px] font-bold">{String(r.approver_role)}</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.ঙ, চ, জ: TAX, MUSHAK, CURRENCY, BRANDING & BILLING */}
      {section === "owner:finance" && financeData && (
        <div className="space-y-3.5">
          <DataTable
            data={financeData.tax_rates}
            rowKey={(t) => String(t.id)}
            columns={[
              { key: "name", header: "Tax / Charge", render: (t) => <span className="font-semibold text-slate-900">{String(t.name)}</span> },
              { key: "rate", header: "Rate %", align: "right", render: (t) => <span className="font-bold text-[#006a4e]">{String(t.rate_pct)}%</span> },
              { key: "app", header: "Applies To", align: "center", render: (t) => <span className="uppercase text-[10px] font-bold">{String(t.applies_to)}</span> },
            ]}
          />

          <DataTable
            data={financeData.invoices}
            rowKey={(i) => String(i.id)}
            emptyTitle="No SaaS billing invoices yet"
            columns={[
              { key: "inv", header: "Invoice #", render: (i) => <span className="font-mono font-bold">{String(i.invoice_number)}</span> },
              { key: "mushak", header: "Mushak #", render: (i) => <span className="font-mono text-[#006a4e]">{String(i.mushak_number ?? "—")}</span> },
              { key: "st", header: "Status", align: "center", render: (i) => <span className="uppercase text-[10px] font-bold">{String(i.status)}</span> },
              { key: "tot", header: "Total", align: "right", render: (i) => <span className="font-bold">{formatMoney(Number(i.total_cents), String(i.currency))}</span> },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.ঝ & ঞ: INTEGRATIONS & ONE-TIME API KEYS (Rule 5.8) */}
      {section === "owner:integrations" && intData && (
        <div className="space-y-3.5">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            {intData.integrations.map((intg) => (
              <div
                key={String(intg.id)}
                className="rounded-[3px] bg-white p-3.5 shadow-xs flex items-center justify-between"
              >
                <div>
                  <div className="text-xs font-bold text-slate-900">{String(intg.provider)}</div>
                  <div className="text-[10.5px] uppercase text-slate-500">{String(intg.category)}</div>
                </div>
                <span
                  className={`rounded-[3px] px-2 py-0.5 text-[10px] font-bold uppercase ${
                    intg.status === "connected"
                      ? "bg-emerald-50 text-emerald-700"
                      : "bg-slate-100 text-slate-500"
                  }`}
                >
                  {String(intg.status)}
                </span>
              </div>
            ))}
          </div>

          {/* One-Time API Key Generator */}
          <form onSubmit={handleGenerateApiKey} className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
            <div className="flex items-center gap-2">
              <Key className="w-4 h-4 text-[#0c2e4b]" />
              <h3 className="text-xs font-bold text-slate-900">
                Developer API Keys (Shown Once Only)
              </h3>
            </div>
            {oneTimeKey && (
              <div className="rounded-[3px] bg-amber-50 border border-amber-200 p-3 text-xs">
                <div className="font-bold text-amber-900">
                  Copy your API key now — it will never be shown again:
                </div>
                <code className="mt-1 block font-mono text-[11px] text-slate-900 break-all">
                  {oneTimeKey}
                </code>
              </div>
            )}
            <div className="flex gap-2">
              <Input
                value={newKeyName}
                onChange={(e) => setNewKeyName(e.target.value)}
                placeholder="e.g. Booking Engine Server Key"
                required
              />
              <Button type="submit" className="h-10 rounded-[3px] bg-[#006a4e] text-white shrink-0">
                Generate Key
              </Button>
            </div>
          </form>

          <DataTable
            data={intData.api_keys}
            rowKey={(k) => String(k.id)}
            emptyTitle="No API keys created yet"
            columns={[
              { key: "name", header: "Key Name", render: (k) => <span className="font-semibold">{String(k.name)}</span> },
              { key: "pref", header: "Prefix (Hidden Secret)", render: (k) => <span className="font-mono text-slate-600">{String(k.key_prefix)}</span> },
              { key: "st", header: "Status", align: "center", render: (k) => <span className="uppercase text-[10px] font-bold">{k.revoked_at ? "Revoked" : "Active"}</span> },
              {
                key: "rev",
                header: "Revoke",
                align: "center",
                render: (k) =>
                  !k.revoked_at ? (
                    <button
                      type="button"
                      onClick={() => void handleRevokeKey(Number(k.id))}
                      className="h-6 w-6 rounded-[3px] bg-[#dc2626] text-white inline-flex items-center justify-center cursor-pointer"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  ) : (
                    <span>—</span>
                  ),
              },
            ]}
          />
        </div>
      )}

      {/* SECTION 2.ঠ, ড, ঢ, ণ: ONBOARDING CHECKLIST, IMMUTABLE AUDIT LOGS & BACKUPS */}
      {section === "owner:compliance" && compData && (
        <div className="space-y-3.5">
          <div className="rounded-[3px] bg-white p-4 shadow-xs space-y-2.5">
            <h3 className="text-xs font-bold text-slate-900">
              Go-Live Onboarding Checklist ({compData.onboarding_steps.filter((s) => s.completed).length}/{compData.onboarding_steps.length})
            </h3>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
              {compData.onboarding_steps.map((step) => (
                <button
                  key={String(step.id)}
                  type="button"
                  onClick={() => void handleToggleStep(Number(step.id))}
                  className={`rounded-[3px] p-2.5 text-left text-xs flex items-center gap-2 cursor-pointer transition-colors ${
                    step.completed
                      ? "bg-emerald-50 text-emerald-800"
                      : "bg-[#F1F3F6] text-slate-700 hover:bg-slate-200/70"
                  }`}
                >
                  <CheckCircle2
                    className={`w-4 h-4 shrink-0 ${
                      step.completed ? "text-[#006a4e]" : "text-slate-400"
                    }`}
                  />
                  <span className="font-medium truncate">
                    {String(step.step_order)}. {String(step.title)}
                  </span>
                </button>
              ))}
            </div>
          </div>

          <DataTable
            data={compData.audit_logs}
            rowKey={(l) => String(l.id)}
            emptyTitle="No tenant audit logs yet"
            columns={[
              { key: "mod", header: "Module", render: (l) => <span className="uppercase text-[10px] font-bold text-[#006a4e]">{String(l.module)}</span> },
              { key: "act", header: "Action (Immutable)", render: (l) => <span className="font-mono font-semibold">{String(l.action)}</span> },
              { key: "usr", header: "Actor", render: (l) => <span>{String(l.user_email ?? "system")}</span> },
              { key: "at", header: "Timestamp", render: (l) => <span className="tabular-nums text-slate-500">{String(l.created_at)}</span> },
            ]}
          />
        </div>
      )}
    </div>
  );
}

