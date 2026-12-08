"use client";

import { DataTable, type DataTableColumn } from "@/components/common/DataTable";
import { PageHeader } from "@/components/common/PageHeader";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { TableActionButtons } from "@/components/common/TableActionButtons";
import { Button } from "@/components/ui/button";
import {
  BookingEngineWorkspace,
  type BookingEngineSection,
} from "@/modules/booking-engine/BookingEngineWorkspace";
import { HmsSidebar, type HmsNavTab } from "@/modules/dashboard/HmsSidebar";
import { HmsTopbar } from "@/modules/dashboard/HmsTopbar";
import {
  FbPosWorkspace,
  type FbPosSection,
} from "@/modules/fb-pos/FbPosWorkspace";
import {
  FinanceWorkspace,
  type FinanceSection,
} from "@/modules/finance/FinanceWorkspace";
import {
  FrontDeskWorkspace,
  type FrontDeskSection,
} from "@/modules/front-desk/FrontDeskWorkspace";
import {
  GmExecutiveWorkspace,
  type GmExecutiveSection,
} from "@/modules/gm-executive/GmExecutiveWorkspace";
import {
  HousekeepingWorkspace,
  type HousekeepingSection,
} from "@/modules/housekeeping/HousekeepingWorkspace";
import {
  HrWorkspace,
  type HrSection,
} from "@/modules/hr/HrWorkspace";
import {
  InventoryWorkspace,
  type InventorySection,
} from "@/modules/inventory/InventoryWorkspace";
import {
  LeisureWorkspace,
  type LeisureSection,
} from "@/modules/leisure/LeisureWorkspace";
import { AddRoomPanel } from "@/modules/pms/AddRoomPanel";
import { HmsRoomCard } from "@/modules/pms/HmsRoomCard";
import { NewBookingPanel } from "@/modules/pms/NewBookingPanel";
import {
  RevenueWorkspace,
  type RevenueSection,
} from "@/modules/revenue/RevenueWorkspace";
import { ModuleManagerView } from "@/modules/saas-platform/ModuleManagerView";
import { ModuleWorkspaceView } from "@/modules/saas-platform/ModuleWorkspaceView";
import {
  SecurityWorkspace,
  type SecuritySection,
} from "@/modules/security/SecurityWorkspace";
import {
  SuperAdminWorkspace,
  type SuperAdminSection,
} from "@/modules/super-admin/SuperAdminWorkspace";
import {
  TenantOwnerWorkspace,
  type TenantOwnerSection,
} from "@/modules/tenant-owner/TenantOwnerWorkspace";
import {
  apiRequest,
  clearAuthSession,
  consumeTokenFromHash,
  getAuthToken,
} from "@/services/auth.service";
import { formatMoney } from "@/services/pricing.service";
import { getRootHost } from "@/services/tenant.service";
import type {
  Booking,
  DashboardOverview,
  DashboardRole,
  ModulesResponse,
  PlatformModule,
  RolesResponse,
  Room,
  User,
} from "@/types/hotel.types";
import {
  BedDouble,
  CalendarCheck,
  CheckCircle2,
  DollarSign,
  KeyRound,
  Loader2,
  Plus,
  RefreshCw,
  Users,
  X,
} from "lucide-react";
import { useRouter } from "next/navigation";
import { useCallback, useEffect, useMemo, useState } from "react";

const BOOKING_STATUS_BADGE: Record<Booking["status"], string> = {
  confirmed: "bg-sky-50 text-sky-700 border-sky-200",
  checked_in: "bg-emerald-50 text-emerald-700 border-emerald-200",
  checked_out: "bg-slate-100 text-slate-600 border-slate-200",
  cancelled: "bg-rose-50 text-rose-700 border-rose-200",
};

export default function HmsDashboardPage() {
  const router = useRouter();
  const [activeTab, setActiveTab] = useState<HmsNavTab>("overview");
  const [data, setData] = useState<DashboardOverview | null>(null);
  const [modules, setModules] = useState<PlatformModule[]>([]);
  const [roles, setRoles] = useState<DashboardRole[]>([]);
  const [switchingRole, setSwitchingRole] = useState(false);
  const [togglingModuleKey, setTogglingModuleKey] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const [showAddRoom, setShowAddRoom] = useState(false);
  const [showAddBooking, setShowAddBooking] = useState(false);
  const [bookingStatusFilter, setBookingStatusFilter] = useState("all");
  const [roomFilter, setRoomFilter] = useState("all");
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [mobileSidebarOpen, setMobileSidebarOpen] = useState(false);

  const loadOverview = useCallback(
    async (isRefresh = false) => {
      consumeTokenFromHash();
      if (!getAuthToken()) {
        router.replace("/login");
        return;
      }

      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      setError(null);

      try {
        const [overview, modulesRes, rolesRes] = await Promise.all([
          apiRequest<DashboardOverview>("/api/v1/dashboard/overview"),
          apiRequest<ModulesResponse>("/api/v1/modules"),
          apiRequest<RolesResponse>("/api/v1/roles"),
        ]);
        setData(overview);
        setModules(modulesRes.modules);
        setRoles(rolesRes.roles);
        if (!isRefresh && overview.user.role === "super_admin") {
          setActiveTab("sa:overview");
        } else if (!isRefresh && overview.user.role === "owner") {
          setActiveTab("owner:overview");
        } else if (!isRefresh && overview.user.role === "gm") {
          setActiveTab("gm:overview");
        } else if (!isRefresh && overview.user.role === "front_desk") {
          setActiveTab("fd:overview");
        } else if (!isRefresh && overview.user.role === "housekeeping") {
          setActiveTab("hk:overview");
        } else if (!isRefresh && overview.user.role === "fb_pos") {
          setActiveTab("pos:overview");
        } else if (!isRefresh && overview.user.role === "finance") {
          setActiveTab("fin:overview");
        } else if (!isRefresh && overview.user.role === "inventory") {
          setActiveTab("inv:overview");
        } else if (!isRefresh && overview.user.role === "hr") {
          setActiveTab("hr:overview");
        } else if (!isRefresh && overview.user.role === "revenue_manager") {
          setActiveTab("rms:overview");
        } else if (!isRefresh && overview.user.role === "leisure") {
          setActiveTab("lei:overview");
        } else if (!isRefresh && overview.user.role === "security") {
          setActiveTab("sec:overview");
        } else if (!isRefresh && overview.user.role === "booking_engine") {
          setActiveTab("be:overview");
        }
      } catch (err) {
        const msg = err instanceof Error ? err.message : "Failed to load dashboard";
        if (msg.includes("401") || msg.toLowerCase().includes("unauthenticated")) {
          clearAuthSession();
          router.replace("/login");
          return;
        }
        setError(msg);
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [router],
  );

  useEffect(() => {
    void loadOverview(false);
  }, [loadOverview]);

  async function handleLogout() {
    try {
      await apiRequest("/api/v1/auth/logout", { method: "POST" });
    } catch {
      // ignore logout errors
    } finally {
      clearAuthSession();
      router.push("/login");
    }
  }

  async function handleStatusChange(roomId: number, status: Room["status"]) {
    try {
      await apiRequest(`/api/v1/rooms/${roomId}/status`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      });
      await loadOverview(true);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not update room status");
    }
  }

  async function handleToggleModule(moduleKey: string, enabled: boolean) {
    setTogglingModuleKey(moduleKey);
    setError(null);
    try {
      const res = await apiRequest<{ module: PlatformModule }>(
        `/api/v1/modules/${moduleKey}`,
        {
          method: "PATCH",
          body: JSON.stringify({ enabled }),
        },
      );
      setModules((prev) =>
        prev.map((m) => (m.key === moduleKey ? res.module : m)),
      );
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not toggle module");
    } finally {
      setTogglingModuleKey(null);
    }
  }

  async function handleSwitchRole(roleKey: string) {
    setSwitchingRole(true);
    setError(null);
    try {
      const res = await apiRequest<{ user: User; role: DashboardRole }>(
        "/api/v1/auth/role",
        {
          method: "PATCH",
          body: JSON.stringify({ role: roleKey }),
        },
      );
      setData((prev) => (prev ? { ...prev, user: res.user } : prev));
      if (res.role?.default_tab) {
        setActiveTab(res.role.default_tab as HmsNavTab);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not switch role");
    } finally {
      setSwitchingRole(false);
    }
  }

  const currency = data?.tenant.currency || "USD";

  const filteredRooms = useMemo(() => {
    if (!data) return [];
    if (roomFilter === "all") return data.rooms;
    return data.rooms.filter((r) => r.status === roomFilter);
  }, [data, roomFilter]);

  const filteredBookings = useMemo(() => {
    if (!data) return [];
    if (bookingStatusFilter === "all") return data.bookings;
    return data.bookings.filter((bk) => bk.status === bookingStatusFilter);
  }, [data, bookingStatusFilter]);

  const bookingColumns: DataTableColumn<Booking>[] = useMemo(
    () => [
      {
        key: "guest",
        header: "Guest Name",
        sortable: true,
        sortValue: (bk) => bk.guest_name,
        render: (bk) => (
          <span className="font-semibold text-slate-900 whitespace-nowrap">
            {bk.guest_name}
          </span>
        ),
      },
      {
        key: "email",
        header: "Email",
        sortable: true,
        sortValue: (bk) => bk.guest_email ?? "",
        render: (bk) => (
          <span className="text-slate-600 whitespace-nowrap">
            {bk.guest_email ?? "—"}
          </span>
        ),
      },
      {
        key: "room",
        header: "Room",
        sortable: true,
        sortValue: (bk) => bk.room?.room_number ?? String(bk.room_id),
        render: (bk) => (
          <span className="font-medium text-slate-800">
            {bk.room
              ? `Room ${bk.room.room_number} (${bk.room.type})`
              : `Room #${bk.room_id}`}
          </span>
        ),
      },
      {
        key: "check_in",
        header: "Check-In",
        sortable: true,
        sortValue: (bk) => bk.check_in,
        render: (bk) => <span className="tabular-nums">{bk.check_in}</span>,
      },
      {
        key: "check_out",
        header: "Check-Out",
        sortable: true,
        sortValue: (bk) => bk.check_out,
        render: (bk) => <span className="tabular-nums">{bk.check_out}</span>,
      },
      {
        key: "status",
        header: "Status",
        align: "center",
        sortable: true,
        sortValue: (bk) => bk.status,
        render: (bk) => (
          <span
            className={`inline-flex items-center rounded-[3px] border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider ${BOOKING_STATUS_BADGE[bk.status]}`}
          >
            {bk.status.replace("_", " ")}
          </span>
        ),
      },
      {
        key: "total",
        header: "Amount",
        align: "right",
        sortable: true,
        sortValue: (bk) => bk.total_cents,
        render: (bk) => (
          <span className="font-bold tabular-nums text-slate-900">
            {formatMoney(bk.total_cents, currency)}
          </span>
        ),
      },
      {
        key: "actions",
        header: "Actions",
        align: "center",
        render: () => (
          <TableActionButtons
            size="sm"
            onView={() => setActiveTab("bookings")}
            onEdit={() => setShowAddBooking(true)}
          />
        ),
      },
    ],
    [currency],
  );

  if (loading) {
    return (
      <div className="min-h-screen grid place-items-center bg-[#f4f6f9]">
        <div className="flex items-center gap-2.5 text-sm font-medium text-[#0d223c]">
          <Loader2 className="h-5 w-5 animate-spin" />
          Loading your Hotel HMS workspace...
        </div>
      </div>
    );
  }

  if (!data) {
    return (
      <div className="min-h-screen grid place-items-center bg-[#f4f6f9] p-6">
        <div className="max-w-md rounded-[3px] bg-white p-6 text-center shadow-xs space-y-4">
          <p className="text-sm text-red-600">{error ?? "Unable to load workspace."}</p>
          <Button
            onClick={() => router.push("/login")}
            className="rounded-[3px] bg-[#0d223c]"
          >
            Back to Sign In
          </Button>
        </div>
      </div>
    );
  }

  const { tenant, user, metrics, rooms, bookings } = data;
  const activeRoleMeta =
    roles.find((r) => r.key === user.role) ?? roles.find((r) => r.key === "owner") ?? null;
  const housekeepingRooms = rooms.filter(
    (r) => r.status === "cleaning" || r.status === "maintenance",
  );

  return (
    <div className="min-h-screen flex bg-[#f4f6f9] text-[#212529]">
      <HmsSidebar
        tenant={tenant}
        user={user}
        modules={modules}
        activeRoleMeta={activeRoleMeta}
        activeTab={activeTab}
        onSelectTab={setActiveTab}
        onLogout={() => void handleLogout()}
        housekeepingCount={housekeepingRooms.length}
        collapsed={sidebarCollapsed}
        onToggleCollapse={() => setSidebarCollapsed((p) => !p)}
        mobileOpen={mobileSidebarOpen}
        onCloseMobile={() => setMobileSidebarOpen(false)}
      />

      <div className="flex-1 flex flex-col min-w-0">
        <HmsTopbar
          tenant={tenant}
          user={user}
          modules={modules}
          roles={roles}
          activeRoleMeta={activeRoleMeta}
          switchingRole={switchingRole}
          onSwitchRole={handleSwitchRole}
          activeTab={activeTab}
          onSelectTab={setActiveTab}
          onToggleCollapse={() => setSidebarCollapsed((p) => !p)}
          onToggleMobileSidebar={() => setMobileSidebarOpen((p) => !p)}
          onLogout={() => void handleLogout()}
        />

        <main className="flex-1 p-4 sm:px-6 space-y-3.5 w-full">
          <PageHeader
            title={
              activeTab === "overview"
                ? "Hotel Operations Overview"
                : activeTab === "rooms"
                  ? "Rooms & Rate Inventory"
                  : activeTab === "bookings"
                    ? "Guest Reservations"
                    : activeTab === "housekeeping"
                      ? "Housekeeping Queue"
                      : activeTab === "modules"
                        ? "Module Manager (26 ERP Modules)"
                        : activeTab.startsWith("sa:")
                          ? activeTab === "sa:overview"
                            ? "Super Admin — Enterprise Overview"
                            : activeTab === "sa:tenants"
                              ? "Tenant Management"
                              : activeTab === "sa:plans"
                                ? "Plans & Features"
                                : activeTab === "sa:billing"
                                  ? "Subscriptions, Invoices & Payments"
                                  : activeTab === "sa:operations"
                                    ? "Support, Feature Flags & System"
                                    : "Security, Audit Logs & Admin Roles"
                          : activeTab.startsWith("owner:")
                            ? activeTab === "owner:overview"
                              ? "Tenant Owner — Group Overview"
                              : activeTab === "owner:properties"
                                ? "Properties & Room Types"
                                : activeTab === "owner:departments"
                                  ? "Departments & Outlets"
                                  : activeTab === "owner:users"
                                    ? "Users, Roles & Approval Rules"
                                    : activeTab === "owner:finance"
                                      ? "Billing, Tax & Branding"
                                      : activeTab === "owner:integrations"
                                        ? "Integrations & API Keys"
                                        : "Onboarding, Audit & Backups"
                            : activeTab.startsWith("gm:")
                              ? activeTab === "gm:overview"
                                ? "GM / Executive — Command Center"
                                : activeTab === "gm:revenue"
                                  ? "Revenue Analysis & Occupancy"
                                  : activeTab === "gm:forecast"
                                    ? "Forecast, Budget & Channels"
                                    : activeTab === "gm:departments"
                                      ? "Department Scorecards & GOP"
                                      : activeTab === "gm:guest"
                                        ? "Guest Satisfaction & Reviews"
                                        : activeTab === "gm:approvals"
                                          ? "Executive Approvals & Alerts"
                                          : "Reports, AI Assistant & Multi-Property"
                              : activeTab.startsWith("fd:")
                                ? activeTab === "fd:overview"
                                  ? "Front Desk — Operations Overview"
                                  : activeTab === "fd:calendar"
                                    ? "Reservation Calendar (Tape Chart)"
                                    : activeTab === "fd:reservations"
                                      ? "Reservations, Check-In & Check-Out"
                                      : activeTab === "fd:folios"
                                        ? "Guest Folios & Billing"
                                        : activeTab === "fd:guests"
                                          ? "Guest Profiles, VIP & Corporate"
                                          : activeTab === "fd:operations"
                                            ? "Key Cards, Requests & Concierge"
                                            : "Cashiering & Shift Handover"
                                : activeTab.startsWith("hk:")
                                  ? activeTab === "hk:overview"
                                    ? "Housekeeping & Maintenance — Overview"
                                    : activeTab === "hk:board"
                                      ? "Live Room Status Board"
                                      : activeTab === "hk:tasks"
                                        ? "Cleaning Tasks & Mobile Queue"
                                        : activeTab === "hk:inspections"
                                          ? "Room Inspections & Public Areas"
                                          : activeTab === "hk:minibar"
                                            ? "Minibar, Linen & Lost & Found"
                                            : activeTab === "hk:maintenance"
                                              ? "Maintenance Requests & Work Orders"
                                              : "Assets, PM & Utilities"
                                  : activeTab.startsWith("pos:")
                                    ? activeTab === "pos:overview"
                                      ? "F&B / POS — Operations Overview"
                                      : activeTab === "pos:terminal"
                                        ? "POS Order Terminal"
                                        : activeTab === "pos:tables"
                                          ? "Table Map & Bill Settlement"
                                          : activeTab === "pos:kds"
                                            ? "Kitchen Display System (KDS)"
                                            : activeTab === "pos:menu"
                                              ? "Menu Engineering, Recipes & 86"
                                              : activeTab === "pos:reservations"
                                                ? "Table Reservations & Bar Tabs"
                                                : "POS Cashier Shifts (X / Z Reports)"
                                    : activeTab.startsWith("hr:")
                                      ? activeTab === "hr:overview"
                                        ? "HR & Workforce — Overview"
                                        : activeTab === "hr:employees"
                                          ? "Staff Directory & Profiles"
                                          : activeTab === "hr:attendance-roster"
                                            ? "Attendance, Shifts & Roster"
                                            : activeTab === "hr:leave"
                                              ? "Leave Requests & Balances"
                                              : activeTab === "hr:payroll"
                                                ? "Monthly Payroll & Payslips"
                                                : activeTab === "hr:recruitment"
                                                  ? "Recruitment & Open Positions"
                                                  : activeTab === "hr:training-compliance"
                                                    ? "Training & Compliance Certificates"
                                                    : activeTab === "hr:discipline-welfare"
                                                      ? "Discipline & Staff Welfare"
                                                      : "HR Audit Logs"
                                      : activeTab.startsWith("module:")
                                        ? (modules.find((m) => `module:${m.key}` === activeTab)?.name ??
                                          "Module Workspace")
                                        : "Hotel Workspace Settings"
            }
            badge={
              <span className="inline-flex items-center rounded-[3px] border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                {tenant.subdomain}.{getRootHost()}
              </span>
            }
            breadcrumbs={(() => {
              const rootCrumb = { label: tenant.name, onClick: () => setActiveTab("overview") };
              if (activeTab.startsWith("module:")) {
                const modName = modules.find((m) => `module:${m.key}` === activeTab)?.name ?? "Module";
                return [rootCrumb, { label: modName }];
              }
              const groupMap: Record<string, { group: string; tab: HmsNavTab }> = {
                hr: { group: "HR & Workforce", tab: "hr:overview" },
                fd: { group: "Front Desk", tab: "fd:overview" },
                hk: { group: "Housekeeping", tab: "hk:overview" },
                pos: { group: "F&B / POS", tab: "pos:overview" },
                gm: { group: "Executive", tab: "gm:overview" },
                owner: { group: "Owner", tab: "owner:overview" },
                sa: { group: "Platform", tab: "sa:overview" },
              };
              const [prefix, sub] = activeTab.split(":");
              if (sub && groupMap[prefix]) {
                const subLabel = sub
                  .split("-")
                  .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
                  .join(" ");
                return [
                  rootCrumb,
                  {
                    label: groupMap[prefix].group,
                    onClick: activeTab === groupMap[prefix].tab ? undefined : () => setActiveTab(groupMap[prefix].tab),
                  },
                  ...(activeTab === groupMap[prefix].tab ? [] : [{ label: subLabel }]),
                ];
              }
              return [
                rootCrumb,
                { label: activeTab.charAt(0).toUpperCase() + activeTab.slice(1) },
              ];
            })()}
            actions={
              <>
                <button
                  type="button"
                  title="Refresh"
                  aria-label="Refresh"
                  onClick={() => void loadOverview(true)}
                  className="h-8 w-8 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center justify-center cursor-pointer transition-colors"
                >
                  <RefreshCw className={`w-3.5 h-3.5 ${refreshing ? "animate-spin" : ""}`} />
                </button>
                <button
                  type="button"
                  onClick={() => {
                    setShowAddRoom((prev) => !prev);
                    setShowAddBooking(false);
                  }}
                  className="h-8 px-2.5 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors"
                >
                  <Plus className="w-3.5 h-3.5" />
                  <span>Add Room</span>
                </button>
                <button
                  type="button"
                  onClick={() => {
                    setShowAddBooking((prev) => !prev);
                    setShowAddRoom(false);
                  }}
                  className="h-8 px-3 rounded-[3px] bg-[#006a4e] hover:bg-[#005740] text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors shadow-xs"
                >
                  <KeyRound className="w-3.5 h-3.5" />
                  <span>New Check-In</span>
                </button>
              </>
            }
          />

          {error && (
            <div className="flex items-center justify-between rounded-[3px] border border-red-200 bg-red-50 px-3.5 py-2 text-xs text-red-700">
              <span>{error}</span>
              <button type="button" onClick={() => setError(null)} className="cursor-pointer">
                <X className="h-3.5 w-3.5" />
              </button>
            </div>
          )}

          {showAddRoom && (
            <AddRoomPanel
              hotelName={tenant.name}
              currency={currency}
              onClose={() => setShowAddRoom(false)}
              onCreated={() => loadOverview(true)}
              onError={setError}
            />
          )}

          {showAddBooking && (
            <NewBookingPanel
              rooms={rooms}
              onClose={() => setShowAddBooking(false)}
              onCreated={() => loadOverview(true)}
              onError={setError}
            />
          )}

          {/* HMS Borderless White Summary Cards against #F1F3F6 */}
          {(activeTab === "overview" || activeTab === "rooms" || activeTab === "bookings") && (
            <SummaryCardGrid columns={4}>
              <SummaryCard
                title="Occupancy Rate"
                value={`${metrics.occupancy_rate}%`}
                subtitle={`${metrics.occupied_rooms} of ${metrics.total_rooms} rooms occupied`}
                icon={Users}
                iconColor="text-[#0d223c]"
                onClick={() => setActiveTab("rooms")}
              />
              <SummaryCard
                title="Available Rooms"
                value={metrics.available_rooms}
                subtitle={`${metrics.cleaning_rooms} cleaning · ${metrics.maintenance_rooms} maintenance`}
                icon={BedDouble}
                iconColor="text-[#006a4e]"
                valueColor="text-[#006a4e]"
                onClick={() => setActiveTab("rooms")}
              />
              <SummaryCard
                title="Active Reservations"
                value={metrics.active_bookings}
                subtitle="Confirmed & in-house guests"
                icon={CalendarCheck}
                iconColor="text-blue-600"
                onClick={() => setActiveTab("bookings")}
              />
              <SummaryCard
                title="Booked Revenue"
                value={formatMoney(metrics.revenue_cents, currency)}
                subtitle={`Total active folio (${currency})`}
                icon={DollarSign}
                iconColor="text-amber-600"
                onClick={() => setActiveTab("bookings")}
              />
            </SummaryCardGrid>
          )}

          {/* Room Status Rack — directly on #F1F3F6 canvas (no card-inside-card) */}
          {(activeTab === "overview" || activeTab === "rooms") && (
            <section className="space-y-2.5">
              <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <h2 className="text-xs font-bold text-slate-800">
                    Front Desk Room Board
                  </h2>
                  <p className="text-[10.5px] text-slate-500">
                    Real-time room status for {tenant.name}
                  </p>
                </div>

                <div className="flex flex-wrap gap-1.5">
                  {[
                    { value: "all", label: "All", count: rooms.length },
                    { value: "available", label: "Available", count: metrics.available_rooms },
                    { value: "occupied", label: "Occupied", count: metrics.occupied_rooms },
                    { value: "cleaning", label: "Cleaning", count: metrics.cleaning_rooms },
                  ].map((pill) => (
                    <button
                      key={pill.value}
                      type="button"
                      onClick={() => setRoomFilter(pill.value)}
                      className={`inline-flex items-center gap-1 rounded-[3px] px-2.5 py-1 text-[11px] font-semibold cursor-pointer transition-colors ${roomFilter === pill.value
                          ? "bg-[#006a4e] text-white"
                          : "bg-white text-slate-600 shadow-xs hover:bg-slate-50"
                        }`}
                    >
                      {pill.label}
                      <span className="text-[10px] opacity-80">({pill.count})</span>
                    </button>
                  ))}
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                {filteredRooms.map((room) => (
                  <HmsRoomCard
                    key={room.id}
                    room={room}
                    currency={currency}
                    onStatusChange={(id, status) => void handleStatusChange(id, status)}
                  />
                ))}
              </div>
            </section>
          )}

          {/* Exact HMS DataTable with SL, column borders, sorting, search & pagination */}
          {(activeTab === "overview" || activeTab === "bookings") && (
            <DataTable
              data={filteredBookings}
              columns={bookingColumns}
              rowKey={(bk) => String(bk.id)}
              searchPlaceholder="Search guest name, email, or room #..."
              searchFilter={(bk, q) =>
                bk.guest_name.toLowerCase().includes(q) ||
                (bk.guest_email ?? "").toLowerCase().includes(q) ||
                (bk.room?.room_number ?? "").toLowerCase().includes(q)
              }
              toolbarFilters={
                <div className="flex items-center gap-1.5">
                  {[
                    { label: "All", value: "all" },
                    { label: "Checked In", value: "checked_in" },
                    { label: "Confirmed", value: "confirmed" },
                  ].map((f) => (
                    <button
                      key={f.value}
                      type="button"
                      onClick={() => setBookingStatusFilter(f.value)}
                      className={`h-8 rounded-[3px] px-2.5 text-xs font-semibold cursor-pointer transition-colors ${bookingStatusFilter === f.value
                          ? "bg-[#0d223c] text-white"
                          : "border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                        }`}
                    >
                      {f.label}
                    </button>
                  ))}
                </div>
              }
              emptyTitle="No reservations found"
              emptyDescription="Try another search query or add a new check-in."
              defaultPageSize={8}
            />
          )}

          {/* Housekeeping Queue */}
          {activeTab === "housekeeping" && (
            <section className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
              <h2 className="text-xs font-bold text-slate-800">
                Housekeeping & Maintenance Queue ({housekeepingRooms.length})
              </h2>
              {housekeepingRooms.length === 0 ? (
                <p className="text-xs text-slate-500">
                  All rooms are clean and ready for check-in!
                </p>
              ) : (
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                  {housekeepingRooms.map((room) => (
                    <div
                      key={room.id}
                      className="rounded-[3px] border border-slate-200 p-3 flex items-center justify-between"
                    >
                      <div>
                        <div className="text-xs font-bold text-slate-900">
                          Room {room.room_number}
                        </div>
                        <div className="text-[11px] text-slate-500 capitalize">
                          {room.type} · {room.status}
                        </div>
                      </div>
                      <Button
                        size="sm"
                        onClick={() => void handleStatusChange(room.id, "available")}
                        className="h-7 rounded-[3px] bg-[#16a34a] text-white text-[11px] hover:bg-[#15803d]"
                      >
                        <CheckCircle2 className="h-3.5 w-3.5" />
                        Mark Ready
                      </Button>
                    </div>
                  ))}
                </div>
              )}
            </section>
          )}

          {/* Enterprise Spa / Events / Transport / Gym Views (lei:*) */}
          {activeTab.startsWith("lei:") && (
            <LeisureWorkspace
              section={activeTab as LeisureSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Security & Control Room Views (sec:*) */}
          {activeTab.startsWith("sec:") && (
            <SecurityWorkspace
              section={activeTab as SecuritySection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Booking Engine Admin Views (be:*) */}
          {activeTab.startsWith("be:") && (
            <BookingEngineWorkspace
              section={activeTab as BookingEngineSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Revenue Manager Views (rms:*) */}
          {activeTab.startsWith("rms:") && (
            <RevenueWorkspace
              section={activeTab as RevenueSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise HR & Workforce Views (hr:*) */}
          {activeTab.startsWith("hr:") && (
            <HrWorkspace
              section={activeTab as HrSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Inventory & Procurement Views (inv:*) */}
          {activeTab.startsWith("inv:") && (
            <InventoryWorkspace
              section={activeTab as InventorySection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Finance & Accounting Views (fin:*) */}
          {activeTab.startsWith("fin:") && (
            <FinanceWorkspace
              section={activeTab as FinanceSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise F&B / POS Views (pos:*) */}
          {activeTab.startsWith("pos:") && (
            <FbPosWorkspace
              section={activeTab as FbPosSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Housekeeping & Maintenance Views (hk:*) */}
          {activeTab.startsWith("hk:") && (
            <HousekeepingWorkspace
              section={activeTab as HousekeepingSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Front Desk Views (fd:*) */}
          {activeTab.startsWith("fd:") && (
            <FrontDeskWorkspace
              section={activeTab as FrontDeskSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise GM / Executive Views (gm:*) */}
          {activeTab.startsWith("gm:") && (
            <GmExecutiveWorkspace
              section={activeTab as GmExecutiveSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Tenant Owner / Admin Views (owner:*) */}
          {activeTab.startsWith("owner:") && (
            <TenantOwnerWorkspace
              section={activeTab as TenantOwnerSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* Enterprise Super Admin Views (sa:*) */}
          {activeTab.startsWith("sa:") && (
            <SuperAdminWorkspace
              section={activeTab as SuperAdminSection}
              onNavigate={(tab) => setActiveTab(tab)}
            />
          )}

          {/* 26-Module Marketplace / Manager */}
          {activeTab === "modules" && (
            <ModuleManagerView
              modules={modules}
              hotelPlan={tenant.plan}
              togglingKey={togglingModuleKey}
              onToggleModule={handleToggleModule}
              onOpenModule={(key) => {
                if (key === "pms") setActiveTab("rooms");
                else if (key === "housekeeping") setActiveTab("housekeeping");
                else if (key === "saas-platform") setActiveTab("settings");
                else setActiveTab(`module:${key}`);
              }}
            />
          )}

          {/* Dynamic Module Workspace for any of the 26 modules */}
          {activeTab.startsWith("module:") && (() => {
            const key = activeTab.slice("module:".length);
            const activeMod = modules.find((m) => m.key === key);
            if (!activeMod) return null;
            return (
              <ModuleWorkspaceView
                module={activeMod}
                hotelName={tenant.name}
                onManageModules={() => setActiveTab("modules")}
              />
            );
          })()}

          {/* Hotel Settings */}
          {activeTab === "settings" && (
            <section className="rounded-[3px] bg-white border border-[#dee2e6] p-5 max-w-4xl shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-4">
              <h2 className="text-xs font-bold text-slate-800">
                Hotel Tenant Workspace Details
              </h2>
              <dl className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div className="rounded-[3px] bg-[#f8f9fa] border border-[#dee2e6] p-3">
                  <dt className="text-[10.5px] font-bold text-slate-600">Hotel Name</dt>
                  <dd className="mt-1 font-semibold text-slate-900">{tenant.name}</dd>
                </div>
                <div className="rounded-[3px] bg-[#f8f9fa] border border-[#dee2e6] p-3">
                  <dt className="text-[10.5px] font-bold text-slate-600">Workspace Domain</dt>
                  <dd className="mt-1 font-mono font-semibold text-[#00687f]">
                    {tenant.subdomain}.{getRootHost()}
                  </dd>
                </div>
                <div className="rounded-[3px] bg-[#f8f9fa] border border-[#dee2e6] p-3">
                  <dt className="text-[10.5px] font-bold text-slate-600">Location</dt>
                  <dd className="mt-1 font-semibold text-slate-900">
                    {tenant.city}, {tenant.country}
                  </dd>
                </div>
                <div className="rounded-[3px] bg-[#f8f9fa] border border-[#dee2e6] p-3">
                  <dt className="text-[10.5px] font-bold text-slate-600">Owner Account</dt>
                  <dd className="mt-1 font-semibold text-slate-900">
                    {user.name} ({user.email})
                  </dd>
                </div>
              </dl>
            </section>
          )}
        </main>
      </div>
    </div>
  );
}
