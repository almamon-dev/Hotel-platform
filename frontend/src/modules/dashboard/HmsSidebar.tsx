"use client";

import React, { useMemo, useState } from "react";
import {
  BedDouble,
  Blocks,
  Bot,
  Building2,
  CalendarCheck,
  ChevronDown,
  ChevronLeft,
  ClipboardList,
  CreditCard,
  KeyRound,
  Landmark,
  LayoutDashboard,
  LogOut,
  Server,
  Settings,
  ShieldCheck,
  Sparkles,
  Tag,
  TrendingUp,
  Users,
  UtensilsCrossed,
  X,
} from "lucide-react";
import { ModuleIcon } from "@/modules/saas-platform/ModuleIcon";
import type { SuperAdminSection } from "@/modules/super-admin/SuperAdminWorkspace";
import type { TenantOwnerSection } from "@/modules/tenant-owner/TenantOwnerWorkspace";
import type { GmExecutiveSection } from "@/modules/gm-executive/GmExecutiveWorkspace";
import type { FrontDeskSection } from "@/modules/front-desk/FrontDeskWorkspace";
import type { HousekeepingSection } from "@/modules/housekeeping/HousekeepingWorkspace";
import type { FbPosSection } from "@/modules/fb-pos/FbPosWorkspace";
import type { FinanceSection } from "@/modules/finance/FinanceWorkspace";
import type { InventorySection } from "@/modules/inventory/InventoryWorkspace";
import type { HrSection } from "@/modules/hr/HrWorkspace";
import type { RevenueSection } from "@/modules/revenue/RevenueWorkspace";
import type { LeisureSection } from "@/modules/leisure/LeisureWorkspace";
import type { SecuritySection } from "@/modules/security/SecurityWorkspace";
import type { BookingEngineSection } from "@/modules/booking-engine/BookingEngineWorkspace";
import { getRootHost } from "@/services/tenant.service";
import type { DashboardRole, PlatformModule, Tenant, User } from "@/types/hotel.types";

export type HmsNavTab =
  | "overview"
  | "rooms"
  | "bookings"
  | "housekeeping"
  | "modules"
  | "settings"
  | SuperAdminSection
  | TenantOwnerSection
  | GmExecutiveSection
  | FrontDeskSection
  | HousekeepingSection
  | FbPosSection
  | FinanceSection
  | InventorySection
  | HrSection
  | RevenueSection
  | LeisureSection
  | SecuritySection
  | BookingEngineSection
  | `module:${string}`;

interface NavSubItem {
  id: HmsNavTab;
  title: string;
  badge?: number | string;
}

interface NavItem {
  id: string;
  title: string;
  tab?: HmsNavTab;
  icon?: typeof LayoutDashboard;
  moduleIcon?: string;
  badge?: number | string;
  subItems?: NavSubItem[];
}

interface HmsSidebarProps {
  tenant: Tenant;
  user: User;
  modules: PlatformModule[];
  activeRoleMeta: DashboardRole | null;
  activeTab: HmsNavTab;
  onSelectTab: (tab: HmsNavTab) => void;
  onLogout: () => void;
  housekeepingCount: number;
  collapsed: boolean;
  onToggleCollapse: () => void;
  mobileOpen: boolean;
  onCloseMobile: () => void;
}

const CORE_HANDLED_KEYS = new Set(["pms", "housekeeping", "saas-platform"]);

export function HmsSidebar({
  tenant,
  user,
  modules,
  activeRoleMeta,
  activeTab,
  onSelectTab,
  onLogout,
  housekeepingCount,
  collapsed,
  onToggleCollapse,
  mobileOpen,
  onCloseMobile,
}: HmsSidebarProps) {
  const [openGroupId, setOpenGroupId] = useState<string | null>(null);

  const toggleGroup = (groupId: string) => {
    setOpenGroupId((prev) => (prev === groupId ? null : groupId));
  };

  const enabledCount = modules.filter((m) => m.enabled).length;

  const navItems: NavItem[] = useMemo(() => {
    // Enterprise Super Admin Sidebar (Sections ক–ড + Reports + 26-Module Registry)
    if (activeRoleMeta?.key === "super_admin") {
      return [
        {
          id: "sa-overview",
          title: "Executive Overview",
          tab: "sa:overview",
          icon: LayoutDashboard,
        },
        {
          id: "sa-tenants",
          title: "Tenant Management",
          tab: "sa:tenants",
          icon: Building2,
        },
        {
          id: "sa-plans",
          title: "Plans & Features",
          tab: "sa:plans",
          icon: Tag,
        },
        {
          id: "sa-billing",
          title: "Billing, Invoices & Pay",
          tab: "sa:billing",
          icon: CreditCard,
        },
        {
          id: "sa-operations",
          title: "Support, Flags & Health",
          tab: "sa:operations",
          icon: Server,
        },
        {
          id: "sa-security",
          title: "Security, Audit & Roles",
          tab: "sa:security",
          icon: ShieldCheck,
        },
        {
          id: "modules",
          title: "Module Manager",
          tab: "modules",
          icon: Blocks,
          badge: modules.length > 0 ? `${enabledCount}/${modules.length}` : "26",
        },
      ];
    }

    // Enterprise Tenant Owner / Admin Sidebar (Zero-scroll compact accordion)
    if (activeRoleMeta?.key === "owner") {
      return [
        {
          id: "owner-overview",
          title: "Owner Overview",
          tab: "owner:overview",
          icon: LayoutDashboard,
        },
        {
          id: "owner-org",
          title: "Properties & Staff",
          icon: Building2,
          subItems: [
            { id: "owner:properties", title: "Properties & Room Types" },
            { id: "owner:departments", title: "Departments & Outlets" },
            { id: "owner:users", title: "Users, Roles & Approvals" },
          ],
        },
        {
          id: "owner-pms",
          title: "Hotel Operations (PMS)",
          icon: BedDouble,
          badge: housekeepingCount > 0 ? housekeepingCount : undefined,
          subItems: [
            { id: "rooms", title: "Rooms & Rates" },
            { id: "bookings", title: "Reservations" },
            {
              id: "housekeeping",
              title: "Housekeeping Queue",
              badge: housekeepingCount > 0 ? housekeepingCount : undefined,
            },
          ],
        },
        {
          id: "owner-finance",
          title: "Billing, Tax & Branding",
          tab: "owner:finance",
          icon: CreditCard,
        },
        {
          id: "owner-integrations",
          title: "Integrations & API Keys",
          tab: "owner:integrations",
          icon: Server,
        },
        {
          id: "owner-compliance",
          title: "Onboarding, Audit & Backup",
          tab: "owner:compliance",
          icon: ShieldCheck,
        },
        {
          id: "modules",
          title: "Modules (26)",
          tab: "modules",
          icon: Blocks,
          badge: modules.length > 0 ? `${enabledCount}/${modules.length}` : "26",
        },
        {
          id: "settings",
          title: "Workspace Settings",
          tab: "settings",
          icon: Settings,
        },
      ];
    }

    // Enterprise GM / Executive Sidebar (Compact, Zero-Scroll Command Center)
    if (activeRoleMeta?.key === "gm") {
      return [
        {
          id: "gm-overview",
          title: "Command Center",
          tab: "gm:overview",
          icon: LayoutDashboard,
        },
        {
          id: "gm-revenue",
          title: "Revenue & Occupancy",
          tab: "gm:revenue",
          icon: TrendingUp,
        },
        {
          id: "gm-forecast",
          title: "Forecast, Budget & Channels",
          tab: "gm:forecast",
          icon: Landmark,
        },
        {
          id: "gm-departments",
          title: "Departments & GOP",
          tab: "gm:departments",
          icon: Building2,
        },
        {
          id: "gm-guest",
          title: "Guest Satisfaction",
          tab: "gm:guest",
          icon: Sparkles,
        },
        {
          id: "gm-approvals",
          title: "Approvals & Alerts",
          tab: "gm:approvals",
          icon: ShieldCheck,
        },
        {
          id: "gm-reports",
          title: "Reports, AI & Multi-Prop",
          tab: "gm:reports",
          icon: Bot,
        },
        {
          id: "gm-pms",
          title: "Live Rooms & Bookings",
          icon: BedDouble,
          subItems: [
            { id: "rooms", title: "Rooms & Rates" },
            { id: "bookings", title: "Reservations" },
          ],
        },
      ];
    }

    // Enterprise Front Desk Sidebar (Compact, Zero-Scroll PMS Core)
    if (activeRoleMeta?.key === "front_desk") {
      return [
        {
          id: "fd-overview",
          title: "Front Desk Overview",
          tab: "fd:overview",
          icon: LayoutDashboard,
        },
        {
          id: "fd-calendar",
          title: "Tape Chart Calendar",
          tab: "fd:calendar",
          icon: CalendarCheck,
        },
        {
          id: "fd-reservations",
          title: "Arrivals & Check-In/Out",
          tab: "fd:reservations",
          icon: BedDouble,
        },
        {
          id: "fd-folios",
          title: "Guest Folios & Billing",
          tab: "fd:folios",
          icon: CreditCard,
        },
        {
          id: "fd-guests",
          title: "Guest Profiles & VIP",
          tab: "fd:guests",
          icon: Sparkles,
        },
        {
          id: "fd-operations",
          title: "Key Cards & Requests",
          tab: "fd:operations",
          icon: ShieldCheck,
        },
        {
          id: "fd-cashier",
          title: "Cashiering & Shift",
          tab: "fd:cashier",
          icon: Landmark,
        },
        {
          id: "fd-rooms",
          title: "Room Board & HK",
          icon: Building2,
          badge: housekeepingCount > 0 ? housekeepingCount : undefined,
          subItems: [
            { id: "rooms", title: "Room Plan & Status" },
            {
              id: "housekeeping",
              title: "Housekeeping Sync",
              badge: housekeepingCount > 0 ? housekeepingCount : undefined,
            },
          ],
        },
      ];
    }

    // Enterprise Housekeeping & Maintenance Sidebar (Compact, Zero-Scroll)
    if (activeRoleMeta?.key === "housekeeping") {
      return [
        {
          id: "hk-overview",
          title: "HK & Maint. Overview",
          tab: "hk:overview",
          icon: LayoutDashboard,
        },
        {
          id: "hk-board",
          title: "Room Status Board",
          tab: "hk:board",
          icon: BedDouble,
          badge: housekeepingCount > 0 ? housekeepingCount : undefined,
        },
        {
          id: "hk-tasks",
          title: "Cleaning Tasks & Mobile",
          tab: "hk:tasks",
          icon: Sparkles,
        },
        {
          id: "hk-inspections",
          title: "Inspections & Zones",
          tab: "hk:inspections",
          icon: ShieldCheck,
        },
        {
          id: "hk-minibar",
          title: "Minibar, Linen & L&F",
          tab: "hk:minibar",
          icon: Tag,
        },
        {
          id: "hk-maintenance",
          title: "Maintenance & Work Orders",
          tab: "hk:maintenance",
          icon: Server,
        },
        {
          id: "hk-assets",
          title: "Assets, PM & Utilities",
          tab: "hk:assets",
          icon: Building2,
        },
      ];
    }

    // Enterprise Spa / Events / Transport / Gym Sidebar
    if (activeRoleMeta?.key === "leisure") {
      return [
        { id: "lei-overview", title: "All Services Overview", tab: "lei:overview", icon: LayoutDashboard },
        { id: "lei-spa", title: "Spa & Wellness", tab: "lei:spa", icon: Sparkles },
        { id: "lei-events", title: "Banquet & Events", tab: "lei:events", icon: Building2 },
        { id: "lei-transport", title: "Transport & Concierge", tab: "lei:transport", icon: CalendarCheck },
        { id: "lei-gym", title: "Gym, Pool & Cabanas", tab: "lei:gym", icon: ShieldCheck },
        { id: "lei-audit", title: "Services Audit Log", tab: "lei:audit", icon: Server },
      ];
    }

    // Enterprise Booking Engine Admin Sidebar
    if (activeRoleMeta?.key === "booking_engine") {
      return [
        { id: "be-overview", title: "Funnel & Direct KPIs", tab: "be:overview", icon: LayoutDashboard },
        { id: "be-config", title: "Branding, Domain & Widget", tab: "be:config", icon: Settings },
        { id: "be-offers", title: "Promo Codes & Offers", tab: "be:offers", icon: Tag },
        { id: "be-bookings", title: "Bookings & Payments", tab: "be:bookings", icon: CreditCard },
        { id: "be-audit", title: "Engine Audit Log", tab: "be:audit", icon: Server },
      ];
    }

    // Enterprise Security & Control Room Sidebar
    if (activeRoleMeta?.key === "security") {
      return [
        { id: "sec-overview", title: "Control Room & Live Alerts", tab: "sec:overview", icon: LayoutDashboard },
        { id: "sec-visitors", title: "Visitor & Blacklist", tab: "sec:visitors", icon: Users },
        { id: "sec-access-keys", title: "Access Control & Keys", tab: "sec:access-keys", icon: KeyRound },
        { id: "sec-incidents", title: "Incident Management", tab: "sec:incidents", icon: ShieldCheck },
        { id: "sec-guards-patrol", title: "Guards & Patrols", tab: "sec:guards-patrol", icon: CalendarCheck },
        { id: "sec-cctv-emergency", title: "CCTV & Fire Safety", tab: "sec:cctv-emergency", icon: Server },
        { id: "sec-property-audit", title: "Property, Parking & Audit", tab: "sec:property-audit", icon: ClipboardList },
      ];
    }

    // Enterprise Revenue Manager (RMS) Sidebar
    if (activeRoleMeta?.key === "revenue_manager") {
      return [
        { id: "rms-overview", title: "Revenue KPIs & Overview", tab: "rms:overview", icon: LayoutDashboard },
        { id: "rms-calendar", title: "Rate Calendar", tab: "rms:rate-calendar", icon: CalendarCheck },
        { id: "rms-plans", title: "Rate Plans & Packages", tab: "rms:rate-plans", icon: Tag },
        { id: "rms-restrict", title: "Restrictions & Stop-Sell", tab: "rms:restrictions", icon: ShieldCheck },
        { id: "rms-pace", title: "Forecast, Pickup & Pace", tab: "rms:forecast-pace", icon: TrendingUp },
        { id: "rms-comp", title: "Competitors & STR Parity", tab: "rms:competitors", icon: Building2 },
        { id: "rms-engine", title: "AI Dynamic Pricing", tab: "rms:pricing-engine", icon: Sparkles },
        { id: "rms-channels", title: "Channel Performance", tab: "rms:channels", icon: CreditCard },
        { id: "rms-groups", title: "Groups & Promotions", tab: "rms:groups-promos", icon: Blocks },
        { id: "rms-audit", title: "Revenue Audit Log", tab: "rms:audit", icon: Server },
      ];
    }

    // Enterprise HR & Workforce Sidebar
    if (activeRoleMeta?.key === "hr") {
      return [
        { id: "hr-overview", title: "HR Overview", tab: "hr:overview", icon: LayoutDashboard },
        { id: "hr-employees", title: "Employees & Org Chart", tab: "hr:employees", icon: Building2 },
        { id: "hr-attendance", title: "Attendance & Roster", tab: "hr:attendance-roster", icon: CalendarCheck },
        { id: "hr-leave", title: "Leave Management", tab: "hr:leave", icon: Tag },
        { id: "hr-payroll", title: "Payroll & Payslips", tab: "hr:payroll", icon: CreditCard },
        { id: "hr-recruitment", title: "Recruitment & Onboarding", tab: "hr:recruitment", icon: Blocks },
        { id: "hr-training", title: "Training & Compliance", tab: "hr:training-compliance", icon: ShieldCheck },
        { id: "hr-discipline", title: "Discipline & Welfare", tab: "hr:discipline-welfare", icon: Sparkles },
        { id: "hr-audit", title: "HR Audit Trail", tab: "hr:audit", icon: Server },
      ];
    }

    // Enterprise Inventory & Procurement Sidebar
    if (activeRoleMeta?.key === "inventory") {
      return [
        { id: "inv-overview", title: "Inventory Overview", tab: "inv:overview", icon: LayoutDashboard },
        { id: "inv-items", title: "Item Master & Units", tab: "inv:items", icon: Tag },
        { id: "inv-stock", title: "Stock, Batches & Ledger", tab: "inv:stock", icon: Blocks },
        { id: "inv-req", title: "Purchase Requisitions", tab: "inv:requisitions", icon: CalendarCheck },
        { id: "inv-po", title: "RFQ & Purchase Orders", tab: "inv:rfq-po", icon: CreditCard },
        { id: "inv-grn", title: "Goods Receiving (GRN)", tab: "inv:grn", icon: ShieldCheck },
        { id: "inv-issue", title: "FEFO Issue & Transfers", tab: "inv:issue-transfer", icon: TrendingUp },
        { id: "inv-counts", title: "Stock Counts & Wastage", tab: "inv:counts-wastage", icon: Server },
        { id: "inv-suppliers", title: "Suppliers", tab: "inv:suppliers", icon: Building2 },
        { id: "inv-analytics", title: "Valuation & Audit Log", tab: "inv:analytics", icon: Sparkles },
      ];
    }

    // Enterprise Finance & Accounts Sidebar (CFO / Controller / Night Audit)
    if (activeRoleMeta?.key === "finance") {
      return [
        { id: "fin-overview", title: "Finance Overview", tab: "fin:overview", icon: LayoutDashboard },
        { id: "fin-night-audit", title: "Night Audit", tab: "fin:night-audit", icon: CalendarCheck },
        { id: "fin-daily-rev", title: "Daily Revenue", tab: "fin:daily-revenue", icon: TrendingUp },
        { id: "fin-gl", title: "General Ledger & COA", tab: "fin:gl", icon: Landmark },
        { id: "fin-ar-ap", title: "AR & AP (3-Way Match)", tab: "fin:ar-ap", icon: CreditCard },
        { id: "fin-cash-bank", title: "Cash, Bank & MFS", tab: "fin:cash-bank", icon: Building2 },
        { id: "fin-vat", title: "Bangladesh VAT & Mushak", tab: "fin:vat-mushak", icon: Tag },
        { id: "fin-budget", title: "Budget & Fixed Assets", tab: "fin:budget-assets", icon: Blocks },
        { id: "fin-statements", title: "USALI Statements", tab: "fin:statements", icon: Sparkles },
        { id: "fin-approvals", title: "Approvals Queue", tab: "fin:approvals", icon: ShieldCheck },
        { id: "fin-audit", title: "Audit & Controls", tab: "fin:audit", icon: Server },
      ];
    }

    // Enterprise F&B / POS Sidebar (Compact, Zero-Scroll)
    if (activeRoleMeta?.key === "fb_pos") {
      return [
        {
          id: "pos-overview",
          title: "F&B / POS Overview",
          tab: "pos:overview",
          icon: LayoutDashboard,
        },
        {
          id: "pos-terminal",
          title: "POS Order Terminal",
          tab: "pos:terminal",
          icon: UtensilsCrossed,
        },
        {
          id: "pos-tables",
          title: "Table Map & Bills",
          tab: "pos:tables",
          icon: Building2,
        },
        {
          id: "pos-kds",
          title: "Kitchen Display (KDS)",
          tab: "pos:kds",
          icon: Sparkles,
        },
        {
          id: "pos-menu",
          title: "Menu, Recipes & 86",
          tab: "pos:menu",
          icon: Tag,
        },
        {
          id: "pos-reservations",
          title: "Table Bookings & Bar",
          tab: "pos:reservations",
          icon: CalendarCheck,
        },
        {
          id: "pos-shifts",
          title: "X/Z Reports & Shifts",
          tab: "pos:shifts",
          icon: CreditCard,
        },
      ];
    }

    const allowedTabs = new Set(
      activeRoleMeta?.tabs ?? [
        "overview",
        "rooms",
        "bookings",
        "housekeeping",
        "modules",
        "settings",
      ],
    );
    const roleModules = activeRoleMeta?.modules ?? "*";
    const isAllModules = roleModules === "*";

    // For specific department roles (Finance, HR, Security, F&B, Leisure, etc.),
    // show their focused modules directly without nesting inside deep groups!
    const visibleModules = isAllModules
      ? modules.filter((m) => m.enabled && !CORE_HANDLED_KEYS.has(m.key))
      : modules.filter(
          (m) =>
            Array.isArray(roleModules) &&
            roleModules.includes(m.key) &&
            !CORE_HANDLED_KEYS.has(m.key),
        );

    const items: NavItem[] = [];

    if (allowedTabs.has("overview")) {
      items.push({
        id: "overview",
        title:
          activeRoleMeta?.key === "super_admin"
            ? "Platform Overview"
            : activeRoleMeta?.key === "gm"
              ? "Executive Dashboard"
              : "Dashboard",
        tab: "overview",
        icon: LayoutDashboard,
      });
    }

    // PMS / Front Desk items
    const pmsSub: NavSubItem[] = [];
    if (allowedTabs.has("rooms")) pmsSub.push({ id: "rooms", title: "Rooms & Rates" });
    if (allowedTabs.has("bookings"))
      pmsSub.push({ id: "bookings", title: "Reservations" });
    if (allowedTabs.has("housekeeping")) {
      pmsSub.push({
        id: "housekeeping",
        title: "Housekeeping",
        badge: housekeepingCount > 0 ? housekeepingCount : undefined,
      });
    }

    if (isAllModules && pmsSub.length > 0) {
      items.push({
        id: "front-desk",
        title: "Front Desk (PMS)",
        icon: BedDouble,
        badge: housekeepingCount > 0 ? housekeepingCount : undefined,
        subItems: [
          ...pmsSub,
          ...visibleModules
            .filter((m) => m.category === "Core Operations")
            .map((m) => ({
              id: `module:${m.key}` as HmsNavTab,
              title: m.name,
            })),
        ],
      });
    } else if (pmsSub.length > 0) {
      // Focused role: show direct flat items for quick access
      if (allowedTabs.has("rooms")) {
        items.push({
          id: "rooms",
          title: "Rooms & Rates",
          tab: "rooms",
          icon: BedDouble,
        });
      }
      if (allowedTabs.has("bookings")) {
        items.push({
          id: "bookings",
          title: "Reservations",
          tab: "bookings",
          icon: CalendarCheck,
        });
      }
      if (allowedTabs.has("housekeeping")) {
        items.push({
          id: "housekeeping",
          title: "Housekeeping Queue",
          tab: "housekeeping",
          icon: Sparkles,
          badge: housekeepingCount > 0 ? housekeepingCount : undefined,
        });
      }
    }

    if (isAllModules) {
      // Owner/Admin sees compact collapsible category accordions
      const categoryGroups: {
        id: string;
        title: string;
        categories: string[];
        icon: typeof LayoutDashboard;
      }[] = [
        {
          id: "fb-leisure",
          title: "F&B & Leisure",
          categories: ["F&B & Leisure"],
          icon: UtensilsCrossed,
        },
        {
          id: "back-office",
          title: "Finance & Back Office",
          categories: ["Back Office"],
          icon: Landmark,
        },
        {
          id: "revenue-growth",
          title: "Revenue & Growth",
          categories: ["Revenue & Growth"],
          icon: TrendingUp,
        },
        {
          id: "smart-ai",
          title: "Smart, AI & Specialty",
          categories: ["Smart & AI", "Platform & Specialty"],
          icon: Bot,
        },
      ];

      for (const grp of categoryGroups) {
        const subMods = visibleModules.filter((m) =>
          grp.categories.includes(m.category),
        );
        if (subMods.length > 0) {
          items.push({
            id: grp.id,
            title: grp.title,
            icon: grp.icon,
            badge: subMods.length,
            subItems: subMods.map((m) => ({
              id: `module:${m.key}` as HmsNavTab,
              title: m.name,
            })),
          });
        }
      }
    } else {
      // Specific role (GM, Finance, HR, F&B, Inventory, RMS, Leisure, Security, Super Admin):
      // show their exact assigned modules cleanly at top level!
      for (const m of visibleModules) {
        items.push({
          id: `mod-${m.key}`,
          title: m.name,
          tab: `module:${m.key}` as HmsNavTab,
          moduleIcon: m.icon,
        });
      }
    }

    if (allowedTabs.has("modules")) {
      items.push({
        id: "modules",
        title: "Module Manager",
        tab: "modules",
        icon: Blocks,
        badge: modules.length > 0 ? `${enabledCount}/${modules.length}` : "26",
      });
    }

    if (allowedTabs.has("settings")) {
      items.push({
        id: "settings",
        title: "Hotel Settings",
        tab: "settings",
        icon: Settings,
      });
    }

    return items;
  }, [activeRoleMeta, modules, enabledCount, housekeepingCount]);

  const isCollapsedDesktop = collapsed && !mobileOpen;

  return (
    <>
      {mobileOpen && (
        <div
          onClick={onCloseMobile}
          className="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden transition-opacity"
        />
      )}

      <div
        className={`hidden lg:block shrink-0 transition-all duration-200 ${
          collapsed ? "w-[68px]" : "w-64"
        }`}
      />

      <aside
        className={`fixed top-0 bottom-0 left-0 z-50 bg-[#0c2e4b] text-[#9fb2c8] flex flex-col border-r border-[#082136] shadow-xl transition-all duration-200 ease-in-out ${
          collapsed ? "lg:w-[68px]" : "lg:w-64"
        } w-64 ${mobileOpen ? "translate-x-0" : "-translate-x-full lg:translate-x-0"}`}
      >
        {/* Brand Header */}
        <div
          className={`h-14 sm:h-[60px] bg-[#08233a] border-b border-[#133b5c] flex items-center shrink-0 ${
            isCollapsedDesktop
              ? "lg:justify-center lg:px-2 px-4 justify-between"
              : "px-4 justify-between"
          }`}
        >
          <button
            type="button"
            onClick={() => {
              onSelectTab("overview");
              if (mobileOpen) onCloseMobile();
            }}
            className="flex items-center gap-3 min-w-0 text-left cursor-pointer"
          >
            <span className="w-8 h-8 rounded-[3px] bg-[#0e4778] border border-[#1b5a8f] text-white flex items-center justify-center shrink-0">
              <Building2 className="w-4 h-4 text-[#3a9f00]" />
            </span>
            {!isCollapsedDesktop && (
              <div className="min-w-0">
                <div className="text-[13px] font-bold text-white truncate leading-tight">
                  {tenant.name}
                </div>
                <div className="text-[10px] font-mono text-[#7fa4c8] truncate">
                  {tenant.subdomain}.{getRootHost()}
                </div>
              </div>
            )}
          </button>

          <button
            type="button"
            onClick={onCloseMobile}
            aria-label="Close sidebar"
            className="lg:hidden p-1.5 rounded text-[#8fa3ba] hover:text-white hover:bg-[#133758] cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Dynamic Role Panel Status Bar */}
        {!isCollapsedDesktop && (
          <div className="px-4 py-2 border-b border-[#0f3556] bg-[#0a2742] flex items-center gap-2 text-xs shrink-0">
            <span className="w-2 h-2 rounded-full bg-[#3a9f00] ring-2 ring-[#3a9f00]/30 shrink-0" />
            <span className="text-slate-300 font-medium truncate">
              {activeRoleMeta?.panel ?? "Hotel HMS Panel"}
            </span>
            <span className="ml-auto text-[10.5px] text-[#3a9f00] font-semibold">
              Online
            </span>
          </div>
        )}

        {/* Role-Wise Dynamic Navigation (No Scrollbar) */}
        <nav className="flex-1 overflow-y-auto overflow-x-hidden py-2 text-[13.5px] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          <div className="space-y-0.5">
            {navItems.map((item) => {
              const Icon = item.icon;
              const hasSub = Boolean(item.subItems && item.subItems.length > 0);
              const hasActiveChild =
                item.subItems?.some((s) => s.id === activeTab) ?? false;
              const isSelfActive = Boolean(item.tab && activeTab === item.tab);
              const isExpanded = !isCollapsedDesktop && openGroupId === item.id;

              const iconClass = `w-4 h-4 shrink-0 transition-colors ${
                isSelfActive || hasActiveChild
                  ? "text-white"
                  : "text-[#8fa3ba] group-hover:text-white"
              }`;

              return (
                <div key={item.id}>
                  <button
                    type="button"
                    title={isCollapsedDesktop ? item.title : undefined}
                    onClick={() => {
                      if (hasSub) {
                        if (isCollapsedDesktop) {
                          onToggleCollapse();
                          setOpenGroupId(item.id);
                        } else {
                          toggleGroup(item.id);
                        }
                      } else if (item.tab) {
                        onSelectTab(item.tab);
                        if (mobileOpen) onCloseMobile();
                      }
                    }}
                    className={`w-full h-[42px] flex items-center transition-colors duration-150 cursor-pointer group ${
                      isCollapsedDesktop
                        ? "lg:justify-center lg:px-0 px-4 justify-between"
                        : "justify-between px-4"
                    } ${
                      isSelfActive
                        ? "bg-[#0e4778] text-white font-medium border-l-[3.5px] border-[#3a9f00] pl-[calc(1rem-3.5px)] shadow-xs"
                        : hasActiveChild
                          ? "text-white font-medium bg-[#0e4778]/80"
                          : "text-[#9fb2c8] hover:text-white hover:bg-[#0e4778]/60 font-normal"
                    }`}
                  >
                    <div className="flex items-center gap-3.5 min-w-0">
                      {Icon ? (
                        <Icon className={iconClass} />
                      ) : item.moduleIcon ? (
                        <ModuleIcon name={item.moduleIcon} className={iconClass} />
                      ) : null}
                      {!isCollapsedDesktop && (
                        <span className="truncate leading-tight text-[13px]">
                          {item.title}
                        </span>
                      )}
                    </div>

                    {!isCollapsedDesktop && (
                      <div className="flex items-center gap-1.5 shrink-0 ml-2">
                        {item.badge !== undefined && (
                          <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded-full bg-[#184570] text-cyan-200 shrink-0">
                            {item.badge}
                          </span>
                        )}
                        {hasSub && (
                          <span
                            className={
                              hasActiveChild
                                ? "text-white"
                                : "text-[#5e7c99] group-hover:text-slate-200 transition-colors"
                            }
                          >
                            {isExpanded ? (
                              <ChevronDown className="w-3.5 h-3.5" />
                            ) : (
                              <ChevronLeft className="w-3.5 h-3.5" />
                            )}
                          </span>
                        )}
                      </div>
                    )}
                  </button>

                  {hasSub && isExpanded && (
                    <div className="relative pl-6 ml-4 mt-0.5 mb-0.5 space-y-0.5 before:content-[''] before:absolute before:left-0 before:top-0 before:bottom-2 before:w-px before:bg-[#1b4166]">
                      {item.subItems?.map((sub) => {
                        const isSubActive = activeTab === sub.id;
                        return (
                          <button
                            key={sub.id}
                            type="button"
                            onClick={() => {
                              onSelectTab(sub.id);
                              if (mobileOpen) onCloseMobile();
                            }}
                            className={`relative w-full text-left pl-3 pr-2 h-8 rounded text-[12px] flex items-center gap-2 transition-colors cursor-pointer before:content-[''] before:absolute before:-left-6 before:top-1/2 before:w-4 before:h-px before:bg-[#1b4166] ${
                              isSubActive
                                ? "bg-[#0e4778] text-white font-medium border-l-2 border-[#3a9f00]"
                                : "text-[#8fa3ba] hover:text-white hover:bg-[#0e4778]/50 font-normal"
                            }`}
                          >
                            <span
                              className={`w-1.5 h-1.5 rounded-full shrink-0 ${
                                isSubActive ? "bg-[#3a9f00]" : "bg-[#5a7694]"
                              }`}
                            />
                            <span className="truncate">{sub.title}</span>
                            {sub.badge !== undefined && (
                              <span className="ml-auto text-[10px] px-1.5 py-0.5 rounded-full bg-[#184570] text-cyan-200 font-medium">
                                {sub.badge}
                              </span>
                            )}
                          </button>
                        );
                      })}
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        </nav>

        {/* Bottom Staff Footer */}
        <div className="p-3 border-t border-[#133b5c] bg-[#08233a] shrink-0">
          {isCollapsedDesktop ? (
            <button
              type="button"
              onClick={onLogout}
              title="Sign Out"
              className="w-full flex justify-center py-2 text-[#8fa3ba] hover:text-white hover:bg-[#0e4778] rounded cursor-pointer transition-colors"
            >
              <LogOut className="w-4 h-4" />
            </button>
          ) : (
            <div className="flex items-center justify-between gap-2">
              <div className="min-w-0">
                <div className="text-xs font-semibold text-white truncate">
                  {user.name}
                </div>
                <div className="text-[10px] text-[#7fa4c8] truncate">
                  {activeRoleMeta?.label ?? user.role}
                </div>
              </div>
              <button
                type="button"
                onClick={onLogout}
                title="Sign Out"
                className="p-1.5 rounded text-[#8fa3ba] hover:text-white hover:bg-[#0e4778] cursor-pointer transition-colors shrink-0"
              >
                <LogOut className="w-4 h-4" />
              </button>
            </div>
          )}
        </div>
      </aside>
    </>
  );
}
