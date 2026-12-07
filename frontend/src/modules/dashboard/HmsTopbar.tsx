"use client";

import React, { useEffect, useMemo, useRef, useState } from "react";
import {
  ArrowLeftRight,
  Bell,
  Check,
  ChevronDown,
  Loader2,
  LogOut,
  Menu,
  MessageSquare,
  Search,
  UserCog,
} from "lucide-react";
import type { DashboardRole, PlatformModule, Tenant, User } from "@/types/hotel.types";
import type { HmsNavTab } from "./HmsSidebar";

interface HmsTopbarProps {
  tenant: Tenant;
  user: User;
  modules: PlatformModule[];
  roles: DashboardRole[];
  activeRoleMeta: DashboardRole | null;
  switchingRole: boolean;
  onSwitchRole: (roleKey: string) => Promise<void>;
  activeTab: HmsNavTab;
  onSelectTab: (tab: HmsNavTab) => void;
  onToggleCollapse: () => void;
  onToggleMobileSidebar: () => void;
  onLogout: () => void;
}

const STATIC_META: Record<string, { title: string; description: string }> = {
  overview: {
    title: "Dashboard",
    description: "Today's occupancy, front-desk rooms, and active reservations.",
  },
  rooms: {
    title: "Rooms & Rates",
    description: "Manage room inventory, nightly rates, and live status.",
  },
  bookings: {
    title: "Reservations",
    description: "Review guest bookings, walk-in check-ins, and stay totals.",
  },
  housekeeping: {
    title: "Housekeeping Queue",
    description: "Track rooms in cleaning or maintenance and mark them ready.",
  },
  modules: {
    title: "Module Manager (26 ERP Modules)",
    description: "Enable or disable hospitality modules for your hotel workspace.",
  },
  "sa:overview": {
    title: "Super Admin — Executive Overview",
    description: "MRR/ARR, Tenant health, Receivables aging, System uptime & Live alerts.",
  },
  "sa:tenants": {
    title: "Tenant Management",
    description: "Manage hotel tenants, soft delete, SSL domains & audited impersonation.",
  },
  "sa:plans": {
    title: "Plans, Versions & Add-ons",
    description: "Starter, Professional, Enterprise & Custom contract pricing and limits.",
  },
  "sa:billing": {
    title: "Subscriptions, Invoices & Payments",
    description: "Mushak VAT invoices, bKash/Nagad/SSLCommerz gateways, coupons & dunning.",
  },
  "sa:operations": {
    title: "Support, Announcements & Feature Flags",
    description: "SLA ticket queue, broadcast notices & live feature flag rollouts.",
  },
  "sa:security": {
    title: "Security, Audit Logs & Admin Roles",
    description: "Immutable platform audit trail, impersonation history & 6 Super Admin roles.",
  },
  "owner:overview": {
    title: "Tenant Owner — Group Overview",
    description: "Properties, ADR/RevPAR KPIs, plan limits, onboarding & recent audit activity.",
  },
  "owner:properties": {
    title: "Properties, Buildings & Room Types",
    description: "Manage hotel properties, star ratings, check-in policies & room categories.",
  },
  "owner:departments": {
    title: "Departments & Outlets",
    description: "Configure cost centers, restaurants, bars, banquet halls & service charges.",
  },
  "owner:users": {
    title: "Users, Roles & Approval Rules",
    description: "Invite hotel staff within plan limits, manage roles & discount approval rules.",
  },
  "owner:finance": {
    title: "Subscription, Tax (Mushak) & Branding",
    description: "VAT rates, exchange rates, Mushak BIN, invoices & hotel branding.",
  },
  "owner:integrations": {
    title: "Integrations, API Keys & Webhooks",
    description: "OTA channels, bKash/SSLCommerz, SMS & one-time developer API keys.",
  },
  "owner:compliance": {
    title: "Onboarding, Audit Logs & Backups",
    description: "9-step go-live checklist, immutable tenant audit trail & snapshot backups.",
  },
  "gm:overview": {
    title: "GM / Executive — Command Center",
    description: "Real-time KPIs (Occ, ADR, RevPAR, GOPPAR), VIPs, forecast, approvals & alerts.",
  },
  "gm:revenue": {
    title: "Revenue Analysis & Occupancy",
    description: "Department & outlet revenue, room type performance, ALOS & OOO lost revenue.",
  },
  "gm:forecast": {
    title: "Forecast, Budget & Channels",
    description: "30/90-day AI scenarios, versioned budget variance & OTA commission net margin.",
  },
  "gm:departments": {
    title: "Department Scorecards & GOP",
    description: "Front Office, F&B, Spa, Banquet, HK & Engineering KPIs plus Cost & GOP P&L.",
  },
  "gm:guest": {
    title: "Guest Satisfaction & Reviews",
    description: "NPS trend, TripAdvisor/Google/Booking sentiment & complaint SLA tracker.",
  },
  "gm:approvals": {
    title: "Executive Approvals & Alerts",
    description: "Audited 1-click approvals, OOF delegations, anomaly alerts & threshold rules.",
  },
  "gm:reports": {
    title: "Reports, AI Assistant & Multi-Property",
    description: "Scheduled Flash/Board packs, STR Comp Set benchmarks, AI Q&A & property ranking.",
  },
  "fd:overview": {
    title: "Front Desk — Operations Overview",
    description: "Today's arrivals, departures, in-house guests, room status & active cashier shift.",
  },
  "fd:calendar": {
    title: "Reservation Calendar (Tape Chart)",
    description: "7/14/30-day room allocation grid with live status bars and conflict prevention.",
  },
  "fd:reservations": {
    title: "Reservations, Check-In & Check-Out",
    description: "New bookings, walk-ins, ID & digital reg card check-in, and zero-balance check-out.",
  },
  "fd:folios": {
    title: "Guest Folios & Billing",
    description: "Post room/F&B/spa charges, collect Cash/Card/bKash/Nagad & audited adjustments.",
  },
  "fd:guests": {
    title: "Guest Profiles, VIP & Corporate",
    description: "Search guest history, VIP/VVIP tiers, masked passport records & loyalty points.",
  },
  "fd:operations": {
    title: "Key Cards, Requests & Concierge",
    description: "RFID/mobile key encoder, guest requests, wake-up calls, lost & found & waitlist.",
  },
  "fd:cashier": {
    title: "Cashiering, Cash Drawer & Shift Handover",
    description: "Open/close cashier shifts, count cash drawer variance & record handover notes.",
  },
  "hk:overview": {
    title: "Housekeeping & Maintenance — Overview",
    description: "Real-time room status sync, VIP priority tasks, inspections, SLA & linen alerts.",
  },
  "hk:board": {
    title: "Live Room Status Board",
    description: "Vacant dirty/clean/inspected/OOO room grid synced in real time with Front Desk.",
  },
  "hk:tasks": {
    title: "Cleaning Tasks & Mobile Attendant Queue",
    description: "Assign departure/stay-over/turndown tasks, track start/finish & auto-queue inspection.",
  },
  "hk:inspections": {
    title: "Room Inspections & Public Area Zones",
    description: "Pass inspections to release rooms to Front Desk or fail to re-queue dirty.",
  },
  "hk:minibar": {
    title: "Minibar, Linen & Lost & Found",
    description: "Post minibar directly to checked-in guest folio, track linen par & laundry batches.",
  },
  "hk:maintenance": {
    title: "Maintenance Requests & Work Orders",
    description: "Log repairs (urgent auto-OOO), monitor SLA escalation & close work orders with costs.",
  },
  "hk:assets": {
    title: "Assets, Preventive Maintenance & Utilities",
    description: "PM schedules, equipment lifecycle (retire only), utility meter readings & spare parts.",
  },
  "pos:overview": {
    title: "F&B / POS — Operations Overview",
    description: "Outlet sales, covers, avg check, KDS kitchen speed, room charges & void alerts.",
  },
  "pos:terminal": {
    title: "POS Order Terminal (Offline-Ready)",
    description: "Fast dine-in, room service & bar tab ordering with auto-stock deduction & KOT.",
  },
  "pos:tables": {
    title: "Table Floor Plan & Bill Settlement",
    description: "Live table statuses, sequential billing & direct Room Charge to Guest Folio.",
  },
  "pos:kds": {
    title: "Kitchen Display System (KDS)",
    description: "Station-routed tickets (Grill, Cold, Pastry, Bar) with live prep timers.",
  },
  "pos:menu": {
    title: "Menu Engineering, Recipes & Wastage",
    description: "Food cost %, Star/Plowhorse matrix, instant 86 stock control & wastage log.",
  },
  "pos:reservations": {
    title: "Table Reservations & Bar Tabs",
    description: "Outlet table bookings, in-house VIP markers & age-verified bar tabs.",
  },
  "pos:shifts": {
    title: "POS Cashier Shifts (X / Z Reports)",
    description: "Payment breakdown (Cash/Card/MFS/Room Charge), sequential bills & drawer variance.",
  },
  settings: {
    title: "Hotel Settings",
    description: "Manage your hotel workspace details and domain settings.",
  },
};

export function HmsTopbar({
  tenant,
  user,
  modules,
  roles,
  activeRoleMeta,
  switchingRole,
  onSwitchRole,
  activeTab,
  onSelectTab,
  onToggleCollapse,
  onToggleMobileSidebar,
  onLogout,
}: HmsTopbarProps) {
  const [searchQuery, setSearchQuery] = useState("");
  const [showProfileMenu, setShowProfileMenu] = useState(false);
  const [showRoleMenu, setShowRoleMenu] = useState(false);
  const searchInputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        searchInputRef.current?.focus();
      }
    };
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, []);

  const meta = useMemo(() => {
    if (activeTab.startsWith("module:")) {
      const key = activeTab.slice("module:".length);
      const found = modules.find((m) => m.key === key);
      if (found) {
        return {
          title: found.name,
          description: `${found.category} · ${found.features.join(", ")}`,
        };
      }
    }
    return STATIC_META[activeTab] ?? STATIC_META.overview;
  }, [activeTab, modules]);

  const searchMatches = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    if (!q) return [];
    const base: { id: HmsNavTab; title: string; parent: string }[] = [
      { id: "overview", title: "Dashboard Overview", parent: "Main" },
      { id: "modules", title: "Module Manager (26)", parent: "Platform" },
      { id: "rooms", title: "Rooms & Rates", parent: "PMS" },
      { id: "bookings", title: "Reservations", parent: "PMS" },
      { id: "housekeeping", title: "Housekeeping Queue", parent: "PMS" },
      { id: "settings", title: "Hotel Settings", parent: "Admin" },
      ...modules
        .filter((m) => m.enabled)
        .map((m) => ({
          id: `module:${m.key}` as HmsNavTab,
          title: m.name,
          parent: m.category,
        })),
    ];
    return base
      .filter((entry) => entry.title.toLowerCase().includes(q))
      .slice(0, 7);
  }, [searchQuery, modules]);

  return (
    <header className="h-14 sm:h-[60px] bg-white border-b border-slate-200/80 sticky top-0 z-30 flex items-center justify-between px-4 sm:px-5 gap-4">
      <div className="flex items-center gap-3.5 min-w-0 flex-1">
        <button
          type="button"
          onClick={onToggleCollapse}
          aria-label="Toggle sidebar"
          className="hidden lg:flex p-1.5 rounded-md text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors cursor-pointer"
        >
          <Menu className="w-4 h-4" />
        </button>

        <button
          type="button"
          onClick={onToggleMobileSidebar}
          aria-label="Open menu"
          className="lg:hidden p-1.5 rounded-md text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors cursor-pointer"
        >
          <Menu className="w-4 h-4" />
        </button>

        <div className="min-w-0">
          <h1 className="text-sm font-semibold text-slate-800 truncate">
            {meta.title}
          </h1>
          <p className="truncate text-[11px] text-slate-500">{meta.description}</p>
        </div>

        <div className="hidden md:block relative w-full max-w-[260px] ml-2">
          <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            ref={searchInputRef}
            type="text"
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="Search 26 modules..."
            className="w-full h-9 bg-slate-50/90 border border-slate-200 rounded-full pl-8 pr-11 text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#0094b6]"
          />
          <kbd className="absolute right-2.5 top-1/2 -translate-y-1/2 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 bg-white border border-slate-200 rounded">
            ⌘K
          </kbd>

          {searchMatches.length > 0 && (
            <div className="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-md shadow-lg py-1 z-50">
              {searchMatches.map((match) => (
                <button
                  key={`${match.id}-${match.title}`}
                  type="button"
                  onClick={() => {
                    onSelectTab(match.id);
                    setSearchQuery("");
                  }}
                  className="w-full px-3 py-2 text-left hover:bg-[#edf6f2] flex items-center justify-between text-xs cursor-pointer"
                >
                  <span className="font-semibold text-slate-800 truncate">
                    {match.title}
                  </span>
                  <span className="text-[10px] text-slate-400 shrink-0 ml-2">
                    {match.parent}
                  </span>
                </button>
              ))}
            </div>
          )}
        </div>
      </div>

      <div className="flex items-center gap-2 shrink-0">
        {/* 12-Dashboard Role Switcher Pill */}
        <div className="relative">
          <button
            type="button"
            onClick={() => {
              setShowRoleMenu((prev) => !prev);
              setShowProfileMenu(false);
            }}
            className="h-9 px-3 rounded-full border border-slate-200 bg-slate-50/80 hover:bg-slate-100 text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5 cursor-pointer transition-colors"
          >
            {switchingRole ? (
              <Loader2 className="w-3.5 h-3.5 animate-spin text-[#006a4e]" />
            ) : (
              <ArrowLeftRight className="w-3.5 h-3.5 text-[#006a4e]" />
            )}
            <span className="hidden sm:inline max-w-[140px] truncate">
              {activeRoleMeta?.label ?? user.role}
            </span>
            <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
          </button>

          {showRoleMenu && (
            <div className="absolute right-0 mt-2 w-72 bg-white border border-slate-200 rounded-lg shadow-xl py-1.5 z-50">
              <div className="px-3 py-2 border-b border-slate-100">
                <div className="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                  Switch Dashboard Role (12)
                </div>
              </div>
              <div className="max-h-80 overflow-y-auto py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                {roles.map((r) => {
                  const isCurrent = r.key === (activeRoleMeta?.key ?? user.role);
                  return (
                    <button
                      key={r.key}
                      type="button"
                      onClick={() => {
                        setShowRoleMenu(false);
                        if (!isCurrent) void onSwitchRole(r.key);
                      }}
                      className={`w-full px-3 py-2 text-left flex items-center justify-between gap-2 text-xs cursor-pointer transition-colors ${
                        isCurrent
                          ? "bg-[#edf6f2] text-[#006a4e] font-semibold"
                          : "text-slate-700 hover:bg-slate-50"
                      }`}
                    >
                      <div className="min-w-0">
                        <div className="truncate">{r.label}</div>
                        <div className="text-[10px] text-slate-400 truncate">
                          {r.panel}
                        </div>
                      </div>
                      {isCurrent && <Check className="w-3.5 h-3.5 shrink-0" />}
                    </button>
                  );
                })}
              </div>
            </div>
          )}
        </div>

        <button
          type="button"
          onClick={() => onSelectTab("housekeeping")}
          aria-label="Notifications"
          className="relative w-9 h-9 rounded-full border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 flex items-center justify-center transition-colors cursor-pointer"
        >
          <Bell className="w-4 h-4" />
          <span className="absolute top-2 right-2.5 w-1.5 h-1.5 rounded-full bg-[#006a4e]" />
        </button>

        <button
          type="button"
          onClick={() => onSelectTab("modules")}
          aria-label="Modules"
          className="hidden sm:flex w-9 h-9 rounded-full border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 items-center justify-center transition-colors cursor-pointer"
        >
          <MessageSquare className="w-4 h-4" />
        </button>

        <div className="relative">
          <button
            type="button"
            onClick={() => {
              setShowProfileMenu((prev) => !prev);
              setShowRoleMenu(false);
            }}
            className="flex items-center gap-2 p-1 pl-1.5 pr-2.5 rounded-full border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition-colors cursor-pointer"
          >
            <span
              aria-hidden="true"
              className="grid size-7 place-items-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-800"
            >
              {user.name.charAt(0).toUpperCase()}
            </span>
            <div className="hidden sm:block text-left">
              <div className="text-xs font-semibold text-slate-800 leading-tight">
                {user.name}
              </div>
              <div className="text-[10px] text-slate-400 leading-tight truncate max-w-[90px]">
                {activeRoleMeta?.label ?? user.role}
              </div>
            </div>
            <ChevronDown className="w-3.5 h-3.5 text-slate-400" />
          </button>

          {showProfileMenu && (
            <div className="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-lg shadow-lg py-1.5 z-50">
              <div className="px-3 py-2 border-b border-slate-100">
                <div className="text-xs font-bold text-slate-900 truncate">
                  {user.name}
                </div>
                <div className="text-[11px] text-slate-500 truncate">
                  {tenant.name}
                </div>
              </div>

              <button
                type="button"
                onClick={() => {
                  onSelectTab("settings");
                  setShowProfileMenu(false);
                }}
                className="w-full flex items-center gap-2 px-3 py-2 text-xs text-slate-700 hover:bg-[#edf6f2] hover:text-[#006a4e] transition-colors cursor-pointer"
              >
                <UserCog className="w-3.5 h-3.5" />
                <span>Hotel Settings</span>
              </button>

              <div className="border-t border-slate-100 my-1" />

              <button
                type="button"
                onClick={() => {
                  setShowProfileMenu(false);
                  onLogout();
                }}
                className="w-full flex items-center gap-2 px-3 py-2 text-xs text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
              >
                <LogOut className="w-3.5 h-3.5" />
                <span>Sign Out</span>
              </button>
            </div>
          )}
        </div>
      </div>
    </header>
  );
}
