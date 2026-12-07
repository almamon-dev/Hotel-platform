"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  BedDouble,
  BellRing,
  CalendarDays,
  CheckCircle2,
  ClipboardCheck,
  Clock,
  CreditCard,
  Crown,
  KeyRound,
  LogIn,
  LogOut as LogOutIcon,
  Plus,
  Receipt,
  Search,
  ShieldAlert,
  UserPlus,
  Users,
  Wallet,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { apiRequest } from "@/services/auth.service";

export type FrontDeskSection =
  | "fd:overview"
  | "fd:calendar"
  | "fd:reservations"
  | "fd:folios"
  | "fd:guests"
  | "fd:operations"
  | "fd:cashier";

interface FrontDeskWorkspaceProps {
  section: FrontDeskSection;
  onNavigate: (tab: FrontDeskSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { maximumFractionDigits: 0 })}`;
}

export function FrontDeskWorkspace({
  section,
  onNavigate,
}: FrontDeskWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [tapeChart, setTapeChart] = useState<Record<string, any> | null>(null);
  const [tapeDays, setTapeDays] = useState<7 | 14 | 30>(14);
  const [resData, setResData] = useState<Record<string, any> | null>(null);
  const [foliosData, setFoliosData] = useState<Record<string, any> | null>(null);
  const [guestsData, setGuestsData] = useState<Record<string, any> | null>(null);
  const [opsData, setOpsData] = useState<Record<string, any> | null>(null);
  const [cashierData, setCashierData] = useState<Record<string, any> | null>(null);

  // Reservation sub-filter & action forms
  const [resFilter, setResFilter] = useState<"all" | "arrivals" | "in_house" | "departures">("all");
  const [showNewBooking, setShowNewBooking] = useState(false);
  const [isWalkInMode, setIsWalkInMode] = useState(false);
  const [bkName, setBkName] = useState("");
  const [bkPhone, setBkPhone] = useState("");
  const [bkEmail, setBkEmail] = useState("");
  const [bkRoomId, setBkRoomId] = useState("");
  const [bkCheckIn, setBkCheckIn] = useState(new Date().toISOString().slice(0, 10));
  const [bkCheckOut, setBkCheckOut] = useState(
    new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10),
  );
  const [bkDeposit, setBkDeposit] = useState("0");

  // Check-in / Check-out inline modal state
  const [checkInTarget, setCheckInTarget] = useState<any | null>(null);
  const [ciIdNumber, setCiIdNumber] = useState("");
  const [ciSignature, setCiSignature] = useState("");
  const [ciOverride, setCiOverride] = useState(false);
  const [ciOverrideReason, setCiOverrideReason] = useState("");

  const [checkOutTarget, setCheckOutTarget] = useState<any | null>(null);
  const [coCityLedger, setCoCityLedger] = useState(false);

  // Folio actions
  const [activeFolio, setActiveFolio] = useState<any | null>(null);
  const [folioActionMode, setFolioActionMode] = useState<"charge" | "payment" | "adjust" | null>(null);
  const [folioCat, setFolioCat] = useState("fb");
  const [folioDesc, setFolioDesc] = useState("");
  const [folioAmt, setFolioAmt] = useState("");
  const [folioMethod, setFolioMethod] = useState("cash");

  // Operations actions
  const [newKeyRoom, setNewKeyRoom] = useState("");
  const [newKeyType, setNewKeyType] = useState<"guest" | "duplicate" | "mobile">("guest");
  const [reqRoom, setReqRoom] = useState("");
  const [reqGuest, setReqGuest] = useState("");
  const [reqCat, setReqCat] = useState("housekeeping");
  const [reqDetails, setReqDetails] = useState("");

  // Cashier shift actions
  const [closeCount, setCloseCount] = useState("");
  const [handoverNote, setHandoverNote] = useState("");
  const [openShiftName, setOpenShiftName] = useState("Evening Shift (15:00 - 23:00)");
  const [openFloat, setOpenFloat] = useState("50000");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "fd:overview") {
        setOverview(await apiRequest("/api/v1/front-desk/overview"));
      } else if (section === "fd:calendar") {
        setTapeChart(await apiRequest(`/api/v1/front-desk/tape-chart?days=${tapeDays}`));
      } else if (section === "fd:reservations") {
        const d = await apiRequest<Record<string, any>>("/api/v1/front-desk/reservations");
        setResData(d);
        if (!bkRoomId && d.rooms?.length > 0) {
          setBkRoomId(String(d.rooms[0].id));
        }
      } else if (section === "fd:folios") {
        setFoliosData(await apiRequest("/api/v1/front-desk/folios"));
      } else if (section === "fd:guests") {
        setGuestsData(await apiRequest("/api/v1/front-desk/guests"));
      } else if (section === "fd:operations") {
        setOpsData(await apiRequest("/api/v1/front-desk/operations"));
      } else if (section === "fd:cashier") {
        setCashierData(await apiRequest("/api/v1/front-desk/cashier-shift"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load Front Desk data");
    } finally {
      setLoading(false);
    }
  }, [section, tapeDays, bkRoomId]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleCreateBooking(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    setNotice(null);
    try {
      const res = await apiRequest<{ confirmation_no: string; duplicate_guest_matched: boolean }>(
        "/api/v1/front-desk/reservations",
        {
          method: "POST",
          body: JSON.stringify({
            guest_name: bkName,
            guest_phone: bkPhone,
            guest_email: bkEmail || null,
            room_id: Number(bkRoomId),
            check_in_date: bkCheckIn,
            check_out_date: bkCheckOut,
            is_walk_in: isWalkInMode,
            source: isWalkInMode ? "Walk-In" : "Direct Web",
            deposit_paid_cents: Math.round(Number(bkDeposit || 0) * 100),
          }),
        },
      );
      setShowNewBooking(false);
      setBkName("");
      setBkPhone("");
      setBkEmail("");
      setNotice(
        `Reservation ${res.confirmation_no} created.${res.duplicate_guest_matched ? " (Linked to existing guest profile)" : ""}`,
      );
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Booking failed");
    }
  }

  async function handleCheckIn(e: React.FormEvent) {
    e.preventDefault();
    if (!checkInTarget) return;
    setError(null);
    setNotice(null);
    try {
      const res = await apiRequest<{ key_card_uid: string }>(
        `/api/v1/front-desk/reservations/${checkInTarget.id}/check-in`,
        {
          method: "POST",
          body: JSON.stringify({
            id_document_number: ciIdNumber,
            signature_name: ciSignature,
            supervisor_override: ciOverride,
            override_reason: ciOverrideReason || null,
          }),
        },
      );
      setNotice(`Checked in ${checkInTarget.guest_name}. RFID Key Card issued: ${res.key_card_uid}`);
      setCheckInTarget(null);
      setCiIdNumber("");
      setCiSignature("");
      setCiOverride(false);
      setCiOverrideReason("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Check-in blocked");
    }
  }

  async function handleCheckOut(e: React.FormEvent) {
    e.preventDefault();
    if (!checkOutTarget) return;
    setError(null);
    setNotice(null);
    try {
      await apiRequest(`/api/v1/front-desk/reservations/${checkOutTarget.id}/check-out`, {
        method: "POST",
        body: JSON.stringify({ transfer_to_city_ledger: coCityLedger }),
      });
      setNotice(
        `Checked out ${checkOutTarget.guest_name}. Key cards revoked & Room marked Vacant Dirty for Housekeeping.`,
      );
      setCheckOutTarget(null);
      setCoCityLedger(false);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Check-out blocked");
    }
  }

  async function handleFolioSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (!activeFolio || !folioActionMode) return;
    setError(null);
    setNotice(null);
    const cents = Math.round(Number(folioAmt) * 100);
    try {
      if (folioActionMode === "charge") {
        await apiRequest(`/api/v1/front-desk/folios/${activeFolio.id}/charges`, {
          method: "POST",
          body: JSON.stringify({ category: folioCat, description: folioDesc, amount_cents: cents }),
        });
        setNotice(`Posted immutable charge to ${activeFolio.folio_number}.`);
      } else if (folioActionMode === "payment") {
        await apiRequest(`/api/v1/front-desk/folios/${activeFolio.id}/payments`, {
          method: "POST",
          body: JSON.stringify({ method: folioMethod, amount_cents: cents }),
        });
        setNotice(`Collected ${folioMethod.toUpperCase()} payment on ${activeFolio.folio_number}.`);
      } else if (folioActionMode === "adjust") {
        await apiRequest(`/api/v1/front-desk/folios/${activeFolio.id}/adjustments`, {
          method: "POST",
          body: JSON.stringify({ adjustment_type: "reversal", amount_cents: cents, reason: folioDesc }),
        });
        setNotice(`Logged reversal/adjustment on ${activeFolio.folio_number} with audit reason.`);
      }
      setActiveFolio(null);
      setFolioActionMode(null);
      setFolioAmt("");
      setFolioDesc("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Folio action failed");
    }
  }

  async function handleIssueKey(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      const r = await apiRequest<{ card_uid: string }>("/api/v1/front-desk/key-cards", {
        method: "POST",
        body: JSON.stringify({ room_number: newKeyRoom, key_type: newKeyType }),
      });
      setNotice(`Key card encoded: ${r.card_uid} for Room ${newKeyRoom}`);
      setNewKeyRoom("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not issue key");
    }
  }

  async function handleRevokeKey(id: number) {
    await apiRequest(`/api/v1/front-desk/key-cards/${id}/revoke`, { method: "PATCH" });
    setNotice(`Key card #${id} revoked.`);
    await loadSection();
  }

  async function handleCreateRequest(e: React.FormEvent) {
    e.preventDefault();
    await apiRequest("/api/v1/front-desk/requests", {
      method: "POST",
      body: JSON.stringify({
        room_number: reqRoom,
        guest_name: reqGuest,
        category: reqCat,
        details: reqDetails,
      }),
    });
    setReqRoom("");
    setReqGuest("");
    setReqDetails("");
    setNotice("Guest request logged and routed to department.");
    await loadSection();
  }

  async function handleCloseShift(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      const r = await apiRequest<{ variance_cents: number }>("/api/v1/front-desk/cashier-shift/close", {
        method: "POST",
        body: JSON.stringify({
          closing_counted_cents: Math.round(Number(closeCount) * 100),
          handover_notes: handoverNote,
        }),
      });
      setNotice(`Shift closed. Drawer variance: ${fmtMoney(r.variance_cents)}`);
      setCloseCount("");
      setHandoverNote("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not close shift");
    }
  }

  async function handleOpenShift(e: React.FormEvent) {
    e.preventDefault();
    await apiRequest("/api/v1/front-desk/cashier-shift/open", {
      method: "POST",
      body: JSON.stringify({
        shift_name: openShiftName,
        opening_float_cents: Math.round(Number(openFloat) * 100),
      }),
    });
    setNotice("New cashier shift opened.");
    await loadSection();
  }

  const todayStr = new Date().toISOString().slice(0, 10);
  const filteredReservations = (resData?.reservations ?? []).filter((r: any) => {
    if (resFilter === "arrivals") return r.check_in_date === todayStr && r.status !== "cancelled";
    if (resFilter === "in_house") return r.status === "checked_in";
    if (resFilter === "departures") return r.check_out_date === todayStr;
    return true;
  });

  return (
    <div className="space-y-3.5">
      {/* Quick Action Bar (Widget 10) */}
      <div className="flex flex-wrap items-center justify-between gap-2 rounded-[3px] bg-white px-3.5 py-2.5 shadow-xs">
        <div className="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            onClick={() => {
              onNavigate("fd:reservations");
              setIsWalkInMode(false);
              setShowNewBooking(true);
            }}
            className="h-8 rounded-[3px] bg-[#006a4e] hover:bg-[#005740] px-3 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer"
          >
            <Plus className="h-3.5 w-3.5" />
            New Booking
          </button>
          <button
            type="button"
            onClick={() => {
              onNavigate("fd:reservations");
              setIsWalkInMode(true);
              setShowNewBooking(true);
            }}
            className="h-8 rounded-[3px] bg-[#0d223c] hover:bg-[#163458] px-3 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer"
          >
            <UserPlus className="h-3.5 w-3.5" />
            Walk-In
          </button>
          <button
            type="button"
            onClick={() => {
              setResFilter("arrivals");
              onNavigate("fd:reservations");
            }}
            className="h-8 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 px-2.5 text-xs font-semibold text-slate-800 inline-flex items-center gap-1.5 cursor-pointer"
          >
            <LogIn className="h-3.5 w-3.5 text-emerald-700" />
            Check-In
          </button>
          <button
            type="button"
            onClick={() => {
              setResFilter("departures");
              onNavigate("fd:reservations");
            }}
            className="h-8 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 px-2.5 text-xs font-semibold text-slate-800 inline-flex items-center gap-1.5 cursor-pointer"
          >
            <LogOutIcon className="h-3.5 w-3.5 text-blue-700" />
            Check-Out
          </button>
          <button
            type="button"
            onClick={() => onNavigate("fd:guests")}
            className="h-8 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 px-2.5 text-xs font-semibold text-slate-800 inline-flex items-center gap-1.5 cursor-pointer"
          >
            <Search className="h-3.5 w-3.5 text-slate-500" />
            Guest Lookup
          </button>
        </div>

        <button
          type="button"
          onClick={() => onNavigate("fd:calendar")}
          className="h-8 rounded-[3px] border border-slate-300 bg-[#F1F3F6] hover:bg-slate-200 px-2.5 text-xs font-semibold text-[#0d223c] inline-flex items-center gap-1.5 cursor-pointer"
        >
          <CalendarDays className="h-3.5 w-3.5" />
          Open Tape Chart
        </button>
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
          Loading Front Desk workspace...
        </div>
      ) : (
        <>
          {/* ===================== 1. FRONT DESK OVERVIEW (10 WIDGETS) ===================== */}
          {section === "fd:overview" && overview?.widgets && (
            <div className="space-y-3.5">
              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title="Today's Arrivals"
                  value={`${overview.widgets.arrivals.checked_in} / ${overview.widgets.arrivals.total}`}
                  subtitle={`${overview.widgets.arrivals.remaining} pending · ${overview.widgets.arrivals.vip} VIP · ${overview.widgets.arrivals.early_check_in} early`}
                  icon={LogIn}
                  iconColor="text-[#006a4e]"
                  valueColor="text-[#006a4e]"
                  onClick={() => {
                    setResFilter("arrivals");
                    onNavigate("fd:reservations");
                  }}
                />
                <SummaryCard
                  title="Today's Departures"
                  value={`${overview.widgets.departures.checked_out} / ${overview.widgets.departures.total}`}
                  subtitle={`${overview.widgets.departures.remaining} remaining · ${overview.widgets.departures.with_balance} unpaid folio`}
                  icon={LogOutIcon}
                  iconColor="text-blue-600"
                  onClick={() => {
                    setResFilter("departures");
                    onNavigate("fd:reservations");
                  }}
                />
                <SummaryCard
                  title="In-House Guests"
                  value={`${overview.widgets.in_house.guests} Guests`}
                  subtitle={`${overview.widgets.in_house.rooms} rooms · ${overview.widgets.in_house.vip} VIP · ${overview.widgets.in_house.celebrations} birthday`}
                  icon={Users}
                  iconColor="text-[#0d223c]"
                  onClick={() => {
                    setResFilter("in_house");
                    onNavigate("fd:reservations");
                  }}
                />
                <SummaryCard
                  title="Room Status Board"
                  value={`${overview.widgets.room_status.vacant_clean} Clean`}
                  subtitle={`${overview.widgets.room_status.occupied} Occ · ${overview.widgets.room_status.vacant_dirty} Dirty · ${overview.widgets.room_status.out_of_order} OOO`}
                  icon={BedDouble}
                  iconColor="text-amber-600"
                  onClick={() => onNavigate("fd:calendar")}
                />
              </SummaryCardGrid>

              {/* Row 2: Availability by Room Type, Alerts & No-Show Risk, Active Cashier Shift */}
              <div className="grid grid-cols-1 lg:grid-cols-3 gap-3">
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">
                    Availability by Room Type (Today)
                  </h3>
                  <div className="space-y-1.5">
                    {(overview.widgets.availability_by_type ?? []).map((rt: any) => (
                      <div
                        key={rt.room_type}
                        className="flex items-center justify-between rounded-[3px] bg-[#F1F3F6] px-2.5 py-1.5 text-xs"
                      >
                        <span className="font-semibold text-slate-800">{rt.room_type}</span>
                        <span className="tabular-nums">
                          <span className="font-bold text-[#006a4e]">{rt.available_today}</span>
                          <span className="text-slate-500"> / {rt.total} avail</span>
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">
                      Front Desk Alerts &amp; No-Show Risk
                    </h3>
                    <span className="text-[10.5px] font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded-[2px]">
                      {overview.widgets.pending_tasks.guest_requests} Requests
                    </span>
                  </div>
                  <div className="space-y-1.5">
                    {(overview.widgets.alerts ?? []).length === 0 ? (
                      <p className="text-xs text-slate-500">No active front-desk exceptions.</p>
                    ) : (
                      (overview.widgets.alerts ?? []).map((al: any, idx: number) => (
                        <div
                          key={idx}
                          className="rounded-[3px] border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-medium text-amber-900 flex items-center gap-1.5"
                        >
                          <AlertTriangle className="h-3.5 w-3.5 shrink-0 text-amber-600" />
                          <span>{al.title}</span>
                        </div>
                      ))
                    )}
                  </div>
                </div>

                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Active Shift &amp; Handover</h3>
                    <button
                      type="button"
                      onClick={() => onNavigate("fd:cashier")}
                      className="text-[10.5px] font-semibold text-[#00687f] hover:underline cursor-pointer"
                    >
                      Cash Drawer
                    </button>
                  </div>
                  {overview.widgets.shift ? (
                    <div className="space-y-1.5 text-xs">
                      <div className="font-semibold text-slate-900">
                        {overview.widgets.shift.shift_name} · {overview.widgets.shift.cashier_name}
                      </div>
                      <div className="grid grid-cols-2 gap-1.5 text-[11px]">
                        <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1">
                          Cash: <strong className="tabular-nums">{fmtMoney(overview.widgets.shift.cash_collected_cents)}</strong>
                        </div>
                        <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1">
                          Card/MFS: <strong className="tabular-nums">{fmtMoney(overview.widgets.shift.card_collected_cents + overview.widgets.shift.mobile_collected_cents)}</strong>
                        </div>
                      </div>
                      <p className="rounded-[3px] bg-blue-50 border border-blue-200 px-2.5 py-1.5 text-[11px] text-blue-900">
                        <strong>Handover:</strong> {overview.widgets.shift.handover_notes}
                      </p>
                    </div>
                  ) : (
                    <p className="text-xs text-slate-500">No open shift. Open a shift in Cashiering.</p>
                  )}
                </div>
              </div>
            </div>
          )}

          {/* ===================== 2. TAPE CHART (RESERVATION CALENDAR) ===================== */}
          {section === "fd:calendar" && tapeChart && (
            <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h3 className="text-xs font-bold text-slate-900">
                    Interactive Reservation Calendar (Tape Chart)
                  </h3>
                  <p className="text-[11px] text-slate-500">
                    Hover any reservation bar for guest, VIP &amp; nightly rate details.
                  </p>
                </div>
                <div className="flex items-center gap-2">
                  <div className="flex items-center gap-2 text-[10.5px]">
                    <span className="inline-flex items-center gap-1"><span className="h-2.5 w-2.5 rounded-[2px] bg-sky-600" />Confirmed</span>
                    <span className="inline-flex items-center gap-1"><span className="h-2.5 w-2.5 rounded-[2px] bg-[#006a4e]" />Checked-In</span>
                    <span className="inline-flex items-center gap-1"><span className="h-2.5 w-2.5 rounded-[2px] bg-slate-400" />Checked-Out</span>
                  </div>
                  <div className="flex rounded-[3px] border border-slate-200 p-0.5">
                    {([7, 14, 30] as const).map((d) => (
                      <button
                        key={d}
                        type="button"
                        onClick={() => setTapeDays(d)}
                        className={`rounded-[2px] px-2 py-0.5 text-[11px] font-semibold cursor-pointer ${
                          tapeDays === d ? "bg-[#0d223c] text-white" : "text-slate-600 hover:bg-slate-100"
                        }`}
                      >
                        {d}d
                      </button>
                    ))}
                  </div>
                </div>
              </div>

              <div className="overflow-x-auto border border-slate-200 rounded-[3px]">
                <table className="w-full text-xs border-collapse">
                  <thead>
                    <tr className="bg-slate-50 border-b border-slate-200">
                      <th className="sticky left-0 z-10 bg-slate-50 px-3 py-2 text-left font-bold text-slate-700 border-r border-slate-200 whitespace-nowrap">
                        Room / Type
                      </th>
                      {(tapeChart.dates ?? []).map((dt: any) => (
                        <th
                          key={dt.date}
                          className={`px-2 py-1.5 text-center border-r border-slate-200 whitespace-nowrap ${
                            dt.is_today ? "bg-emerald-50 text-emerald-800" : "text-slate-600"
                          }`}
                        >
                          <div className="text-[10px] font-normal">{dt.weekday}</div>
                          <div className="text-[11px] font-bold">{dt.label}</div>
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-200">
                    {(tapeChart.rooms ?? []).map((room: any) => {
                      const roomRes = (tapeChart.reservations ?? []).filter(
                        (r: any) => r.room_id === room.id,
                      );
                      return (
                        <tr key={room.id} className="hover:bg-slate-50/60">
                          <td className="sticky left-0 z-10 bg-white px-3 py-2 border-r border-slate-200 whitespace-nowrap">
                            <span className="font-bold text-slate-900">#{room.room_number}</span>{" "}
                            <span className="text-[11px] text-slate-500">{room.type}</span>
                          </td>
                          {(tapeChart.dates ?? []).map((dt: any) => {
                            const match = roomRes.find(
                              (r: any) => r.check_in_date <= dt.date && r.check_out_date > dt.date,
                            );
                            if (!match) {
                              return (
                                <td
                                  key={dt.date}
                                  className={`px-1 py-2 border-r border-slate-100 text-center text-[10px] text-slate-300 ${
                                    dt.is_today ? "bg-emerald-50/30" : ""
                                  }`}
                                >
                                  ·
                                </td>
                              );
                            }
                            const barColor =
                              match.status === "checked_in"
                                ? "bg-[#006a4e] text-white"
                                : match.status === "checked_out"
                                  ? "bg-slate-400 text-white"
                                  : "bg-sky-600 text-white";
                            const isStart = match.check_in_date === dt.date;
                            return (
                              <td
                                key={dt.date}
                                title={`${match.guest_name} (${match.confirmation_no}) · ${fmtMoney(match.nightly_rate_cents)}/night · ${match.status}`}
                                className="p-0.5 border-r border-slate-100"
                              >
                                <div
                                  className={`h-6 rounded-[2px] px-1.5 flex items-center text-[10px] font-semibold truncate ${barColor}`}
                                >
                                  {isStart ? match.guest_name.split(" ")[0] : ""}
                                </div>
                              </td>
                            );
                          })}
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* ===================== 3. RESERVATIONS, CHECK-IN & CHECK-OUT ===================== */}
          {section === "fd:reservations" && resData && (
            <div className="space-y-3.5">
              {/* New Booking / Walk-In Form */}
              {showNewBooking && (
                <form
                  onSubmit={(e) => void handleCreateBooking(e)}
                  className="rounded-[3px] bg-white p-4 shadow-xs space-y-3 border-l-4 border-[#006a4e]"
                >
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-900">
                      {isWalkInMode ? "Quick Walk-In Registration" : "New Reservation"}
                    </h3>
                    <button
                      type="button"
                      onClick={() => setShowNewBooking(false)}
                      className="text-xs text-slate-500 hover:text-slate-800 cursor-pointer"
                    >
                      Close
                    </button>
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Guest Name <span className="text-red-500">*</span></label>
                      <input required value={bkName} onChange={(e) => setBkName(e.target.value)} placeholder="Full name" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Phone <span className="text-red-500">*</span></label>
                      <input required value={bkPhone} onChange={(e) => setBkPhone(e.target.value)} placeholder="+8801..." className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Room <span className="text-red-500">*</span></label>
                      <select required value={bkRoomId} onChange={(e) => setBkRoomId(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                        {(resData.rooms ?? []).map((rm: any) => (
                          <option key={rm.id} value={rm.id}>
                            #{rm.room_number} — {rm.type} ({rm.status})
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Check-In <span className="text-red-500">*</span></label>
                      <input required type="date" value={bkCheckIn} onChange={(e) => setBkCheckIn(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Check-Out <span className="text-red-500">*</span></label>
                      <input required type="date" value={bkCheckOut} onChange={(e) => setBkCheckOut(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Deposit (BDT)</label>
                      <input type="number" min="0" value={bkDeposit} onChange={(e) => setBkDeposit(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                  </div>
                  <div className="flex justify-end">
                    <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-4 text-xs font-semibold text-white cursor-pointer">
                      Confirm Booking
                    </button>
                  </div>
                </form>
              )}

              {/* Check-In Verification Panel (Rules 5.3 & 5.4) */}
              {checkInTarget && (
                <form
                  onSubmit={(e) => void handleCheckIn(e)}
                  className="rounded-[3px] bg-white p-4 shadow-xs space-y-3 border-l-4 border-blue-600"
                >
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-900">
                      Check-In Verification — {checkInTarget.guest_name} (Room #{checkInTarget.room_number} · {checkInTarget.room_status})
                    </h3>
                    <button type="button" onClick={() => setCheckInTarget(null)} className="text-xs text-slate-500 cursor-pointer">
                      Cancel
                    </button>
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Passport / NID Number <span className="text-red-500">*</span></label>
                      <input required value={ciIdNumber} onChange={(e) => setCiIdNumber(e.target.value)} placeholder="e.g. A04481922" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700">Digital Reg Card Signature <span className="text-red-500">*</span></label>
                      <input required value={ciSignature} onChange={(e) => setCiSignature(e.target.value)} placeholder="Guest full name" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    </div>
                    <div className="flex flex-col gap-1">
                      <label className="text-[11px] font-semibold text-slate-700 inline-flex items-center gap-1.5">
                        <input type="checkbox" checked={ciOverride} onChange={(e) => setCiOverride(e.target.checked)} />
                        Supervisor Override (if room not clean)
                      </label>
                      <input disabled={!ciOverride} value={ciOverrideReason} onChange={(e) => setCiOverrideReason(e.target.value)} placeholder="Override reason (logged)" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0 disabled:opacity-40" />
                    </div>
                  </div>
                  <div className="flex justify-end">
                    <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-4 text-xs font-semibold text-white cursor-pointer">
                      Complete Check-In &amp; Encode Key Card
                    </button>
                  </div>
                </form>
              )}

              {/* Check-Out Panel (Rules 5.5 & 5.9) */}
              {checkOutTarget && (
                <form
                  onSubmit={(e) => void handleCheckOut(e)}
                  className="rounded-[3px] bg-white p-4 shadow-xs space-y-2.5 border-l-4 border-amber-500"
                >
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-900">
                      Check-Out — {checkOutTarget.guest_name} (Room #{checkOutTarget.room_number}) · Folio Balance:{" "}
                      <span className={checkOutTarget.balance_cents > 0 ? "text-rose-600" : "text-emerald-700"}>
                        {fmtMoney(checkOutTarget.balance_cents)}
                      </span>
                    </h3>
                    <button type="button" onClick={() => setCheckOutTarget(null)} className="text-xs text-slate-500 cursor-pointer">
                      Cancel
                    </button>
                  </div>
                  <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <label className="inline-flex items-center gap-1.5 text-slate-700">
                      <input type="checkbox" checked={coCityLedger} onChange={(e) => setCoCityLedger(e.target.checked)} />
                      Transfer remaining balance to Corporate City Ledger (if unpaid)
                    </label>
                    <button type="submit" className="h-8 rounded-[3px] bg-[#0d223c] px-4 text-xs font-semibold text-white cursor-pointer">
                      Confirm Check-Out (Revoke Keys + Mark Dirty)
                    </button>
                  </div>
                </form>
              )}

              <DataTable
                data={filteredReservations}
                rowKey={(r: any) => String(r.id)}
                searchPlaceholder="Search confirmation #, guest name, phone, or room..."
                searchFilter={(r: any, q) =>
                  r.confirmation_no.toLowerCase().includes(q) ||
                  r.guest_name.toLowerCase().includes(q) ||
                  (r.room_number ?? "").toLowerCase().includes(q)
                }
                toolbarFilters={
                  <div className="flex items-center gap-1.5">
                    {(["all", "arrivals", "in_house", "departures"] as const).map((tab) => (
                      <button
                        key={tab}
                        type="button"
                        onClick={() => setResFilter(tab)}
                        className={`h-8 rounded-[3px] px-2.5 text-xs font-semibold capitalize cursor-pointer ${
                          resFilter === tab
                            ? "bg-[#0d223c] text-white"
                            : "border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                        }`}
                      >
                        {tab.replace("_", " ")}
                      </button>
                    ))}
                  </div>
                }
                columns={[
                  { key: "cnf", header: "Conf #", render: (r: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{r.confirmation_no}</span> },
                  { key: "guest", header: "Guest", render: (r: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{r.guest_name}</span> },
                  { key: "room", header: "Room", render: (r: any) => <span className="whitespace-nowrap">#{r.room_number ?? "TBA"} ({r.room_type})</span> },
                  { key: "dates", header: "Stay Dates", render: (r: any) => <span className="tabular-nums whitespace-nowrap">{r.check_in_date} → {r.check_out_date}</span> },
                  { key: "bal", header: "Folio Bal", align: "right", render: (r: any) => <span className={`font-bold tabular-nums whitespace-nowrap ${(r.balance_cents ?? 0) > 0 ? "text-rose-600" : "text-emerald-700"}`}>{fmtMoney(r.balance_cents)}</span> },
                  {
                    key: "status",
                    header: "Status",
                    align: "center",
                    render: (r: any) => (
                      <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${r.status === "checked_in" ? "bg-emerald-50 text-emerald-700" : r.status === "confirmed" ? "bg-sky-50 text-sky-700" : "bg-slate-100 text-slate-600"}`}>
                        {r.status.replace("_", " ")}
                      </span>
                    ),
                  },
                  {
                    key: "act",
                    header: "Action",
                    align: "center",
                    render: (r: any) => (
                      <div className="inline-flex gap-1">
                        {r.status === "confirmed" && (
                          <button
                            type="button"
                            onClick={() => {
                              setCheckInTarget(r);
                              setCiIdNumber(r.id_number ?? "");
                              setCiSignature(r.guest_name);
                            }}
                            className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer whitespace-nowrap"
                          >
                            Check-In
                          </button>
                        )}
                        {r.status === "checked_in" && (
                          <button
                            type="button"
                            onClick={() => setCheckOutTarget(r)}
                            className="rounded-[2px] bg-[#0d223c] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer whitespace-nowrap"
                          >
                            Check-Out
                          </button>
                        )}
                      </div>
                    ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 4. GUEST FOLIOS & BILLING ===================== */}
          {section === "fd:folios" && foliosData && (
            <div className="space-y-3.5">
              {activeFolio && folioActionMode && (
                <form
                  onSubmit={(e) => void handleFolioSubmit(e)}
                  className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2 border-l-4 border-[#0d223c]"
                >
                  <div className="text-xs font-bold text-slate-900 mr-2">
                    {folioActionMode.toUpperCase()} on {activeFolio.folio_number} ({activeFolio.guest_name}):
                  </div>
                  {folioActionMode === "charge" && (
                    <select value={folioCat} onChange={(e) => setFolioCat(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="fb">F&amp;B / Dining</option>
                      <option value="spa">Spa &amp; Wellness</option>
                      <option value="minibar">Minibar</option>
                      <option value="laundry">Laundry</option>
                      <option value="transport">Airport Transfer</option>
                      <option value="late_checkout">Late Check-Out Fee</option>
                    </select>
                  )}
                  {folioActionMode === "payment" && (
                    <select value={folioMethod} onChange={(e) => setFolioMethod(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="cash">Cash</option>
                      <option value="card">Credit / Debit Card</option>
                      <option value="bkash">bKash</option>
                      <option value="nagad">Nagad</option>
                      <option value="sslcommerz">SSLCommerz</option>
                    </select>
                  )}
                  {folioActionMode !== "payment" && (
                    <input required value={folioDesc} onChange={(e) => setFolioDesc(e.target.value)} placeholder={folioActionMode === "adjust" ? "Mandatory reversal/discount reason *" : "Charge description *"} className="flex-1 min-w-[200px] h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  )}
                  <input required type="number" min="1" value={folioAmt} onChange={(e) => setFolioAmt(e.target.value)} placeholder="Amount (BDT) *" className="w-32 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">
                    Submit
                  </button>
                  <button type="button" onClick={() => { setActiveFolio(null); setFolioActionMode(null); }} className="h-8 rounded-[3px] border border-slate-300 px-2.5 text-xs text-slate-600 cursor-pointer">
                    Cancel
                  </button>
                </form>
              )}

              <DataTable
                data={foliosData.folios ?? []}
                rowKey={(f: any) => String(f.id)}
                searchPlaceholder="Search folio #, guest, or room..."
                searchFilter={(f: any, q) => f.folio_number.toLowerCase().includes(q) || f.guest_name.toLowerCase().includes(q)}
                columns={[
                  { key: "num", header: "Folio #", render: (f: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{f.folio_number}</span> },
                  { key: "guest", header: "Guest", render: (f: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{f.guest_name}</span> },
                  { key: "room", header: "Room", render: (f: any) => <span className="tabular-nums">#{f.room_number ?? "—"}</span> },
                  { key: "chg", header: "Total Charges", align: "right", render: (f: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(f.total_charges_cents, f.currency)}</span> },
                  { key: "pay", header: "Payments", align: "right", render: (f: any) => <span className="tabular-nums text-emerald-700 whitespace-nowrap">{fmtMoney(f.total_payments_cents, f.currency)}</span> },
                  { key: "bal", header: "Balance", align: "right", render: (f: any) => <span className={`font-bold tabular-nums whitespace-nowrap ${f.balance_cents > 0 ? "text-rose-600" : "text-emerald-700"}`}>{fmtMoney(f.balance_cents, f.currency)}</span> },
                  {
                    key: "act",
                    header: "Billing Actions",
                    align: "center",
                    render: (f: any) => (
                      <div className="inline-flex gap-1">
                        <button type="button" onClick={() => { setActiveFolio(f); setFolioActionMode("charge"); }} className="rounded-[2px] border border-slate-300 bg-white px-2 py-0.5 text-[10.5px] font-semibold text-slate-700 cursor-pointer">+Charge</button>
                        <button type="button" onClick={() => { setActiveFolio(f); setFolioActionMode("payment"); }} className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">Pay</button>
                        <button type="button" onClick={() => { setActiveFolio(f); setFolioActionMode("adjust"); }} className="rounded-[2px] bg-amber-600 px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">Adjust</button>
                      </div>
                    ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 5. GUEST PROFILES & CORPORATE ===================== */}
          {section === "fd:guests" && guestsData && (
            <div className="space-y-3.5">
              <DataTable
                data={guestsData.guests ?? []}
                rowKey={(g: any) => String(g.id)}
                searchPlaceholder="Search guest name, phone, email, or passport..."
                searchFilter={(g: any, q) =>
                  g.full_name.toLowerCase().includes(q) ||
                  (g.phone ?? "").toLowerCase().includes(q) ||
                  (g.email ?? "").toLowerCase().includes(q)
                }
                columns={[
                  { key: "name", header: "Guest Name", render: (g: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{g.full_name}</span> },
                  { key: "phone", header: "Phone", render: (g: any) => <span className="tabular-nums whitespace-nowrap">{g.phone ?? "—"}</span> },
                  { key: "id", header: "ID / Passport", render: (g: any) => <span className="font-mono text-slate-600 whitespace-nowrap">{g.id_number_display}</span> },
                  { key: "vip", header: "VIP Tier", align: "center", render: (g: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${g.vip_tier === "vvip" ? "bg-amber-100 text-amber-800" : g.vip_tier === "vip" ? "bg-blue-50 text-blue-700" : "bg-slate-100 text-slate-600"}`}>{g.vip_tier}</span> },
                  { key: "loyalty", header: "Loyalty", render: (g: any) => <span className="whitespace-nowrap">{g.loyalty_tier} ({g.loyalty_points} pts)</span> },
                  { key: "stays", header: "Stays", align: "right", render: (g: any) => <span className="tabular-nums">{g.total_stays}</span> },
                  { key: "spend", header: "Lifetime Spend", align: "right", render: (g: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(g.lifetime_spend_cents)}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 6. KEY CARDS, REQUESTS, WAKE-UP & LOST/FOUND ===================== */}
          {section === "fd:operations" && opsData && (
            <div className="space-y-3.5">
              {/* Key Cards */}
              <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <KeyRound className="h-3.5 w-3.5 text-[#0d223c]" />
                    <h3 className="text-xs font-bold text-slate-900">Key Card Encoder &amp; Active Keys</h3>
                  </div>
                  <form onSubmit={(e) => void handleIssueKey(e)} className="flex items-center gap-1.5">
                    <input required value={newKeyRoom} onChange={(e) => setNewKeyRoom(e.target.value)} placeholder="Room #" className="w-24 h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <select value={newKeyType} onChange={(e) => setNewKeyType(e.target.value as any)} className="h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="guest">Guest Key</option>
                      <option value="duplicate">Duplicate</option>
                      <option value="mobile">Mobile App Key</option>
                    </select>
                    <button type="submit" className="h-7 rounded-[3px] bg-[#006a4e] px-2.5 text-[11px] font-semibold text-white cursor-pointer">
                      Encode Key
                    </button>
                  </form>
                </div>

                <DataTable
                  data={opsData.key_cards ?? []}
                  rowKey={(k: any) => String(k.id)}
                  searchPlaceholder="Search room # or card UID..."
                  searchFilter={(k: any, q) => k.room_number.toLowerCase().includes(q) || k.card_uid.toLowerCase().includes(q)}
                  columns={[
                    { key: "uid", header: "Card UID", render: (k: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{k.card_uid}</span> },
                    { key: "room", header: "Room", render: (k: any) => <span className="font-semibold">#{k.room_number}</span> },
                    { key: "type", header: "Type", render: (k: any) => <span className="uppercase text-[10.5px] font-semibold">{k.key_type}</span> },
                    { key: "status", header: "Status", align: "center", render: (k: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${k.status === "active" ? "bg-emerald-50 text-emerald-700" : "bg-rose-50 text-rose-700"}`}>{k.status}</span> },
                    { key: "by", header: "Issued By", render: (k: any) => <span className="text-slate-600 whitespace-nowrap">{k.issued_by}</span> },
                    {
                      key: "act",
                      header: "Action",
                      align: "center",
                      render: (k: any) =>
                        k.status === "active" ? (
                          <button type="button" onClick={() => void handleRevokeKey(k.id)} className="rounded-[2px] bg-rose-600 px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                            Revoke
                          </button>
                        ) : (
                          <span className="text-[11px] text-slate-400">Revoked</span>
                        ),
                    },
                  ]}
                />
              </div>

              {/* Guest Requests & Concierge */}
              <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-1.5">
                    <BellRing className="h-3.5 w-3.5 text-amber-600" />
                    <h3 className="text-xs font-bold text-slate-900">Guest Requests &amp; Concierge Dispatch</h3>
                  </div>
                  <form onSubmit={(e) => void handleCreateRequest(e)} className="flex flex-wrap items-center gap-1.5">
                    <input required value={reqRoom} onChange={(e) => setReqRoom(e.target.value)} placeholder="Room #" className="w-20 h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <input required value={reqGuest} onChange={(e) => setReqGuest(e.target.value)} placeholder="Guest Name" className="w-32 h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <select value={reqCat} onChange={(e) => setReqCat(e.target.value)} className="h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                      <option value="housekeeping">Housekeeping</option>
                      <option value="transport">Airport / Taxi</option>
                      <option value="concierge">Concierge</option>
                      <option value="maintenance">Maintenance</option>
                    </select>
                    <input required value={reqDetails} onChange={(e) => setReqDetails(e.target.value)} placeholder="Request details..." className="w-48 h-7 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <button type="submit" className="h-7 rounded-[3px] bg-[#0d223c] px-2.5 text-[11px] font-semibold text-white cursor-pointer">
                      Dispatch
                    </button>
                  </form>
                </div>

                <DataTable
                  data={opsData.requests ?? []}
                  rowKey={(r: any) => String(r.id)}
                  searchPlaceholder="Search room, guest, or request..."
                  searchFilter={(r: any, q) => r.guest_name.toLowerCase().includes(q) || r.details.toLowerCase().includes(q)}
                  columns={[
                    { key: "room", header: "Room", render: (r: any) => <span className="font-bold">#{r.room_number}</span> },
                    { key: "guest", header: "Guest", render: (r: any) => <span className="font-semibold whitespace-nowrap">{r.guest_name}</span> },
                    { key: "dept", header: "Department", render: (r: any) => <span className="whitespace-nowrap">{r.assigned_department}</span> },
                    { key: "det", header: "Request Details", render: (r: any) => <span className="text-slate-700 whitespace-nowrap">{r.details}</span> },
                    { key: "sla", header: "SLA", align: "right", render: (r: any) => <span className="tabular-nums">{r.sla_minutes}m</span> },
                    { key: "status", header: "Status", align: "center", render: (r: any) => <span className="uppercase text-[10px] font-bold">{r.status}</span> },
                  ]}
                />
              </div>
            </div>
          )}

          {/* ===================== 7. CASHIERING & SHIFT ===================== */}
          {section === "fd:cashier" && cashierData && (
            <div className="space-y-3.5">
              {cashierData.active_shift ? (
                <div className="rounded-[3px] bg-white p-4 shadow-xs space-y-3">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                      <h3 className="text-xs font-bold text-slate-900">
                        Active Shift: {cashierData.active_shift.shift_name} ({cashierData.active_shift.cashier_name})
                      </h3>
                      <p className="text-[11px] text-slate-500">
                        Expected Cash in Drawer:{" "}
                        <strong>
                          {fmtMoney(
                            cashierData.active_shift.opening_float_cents +
                              cashierData.active_shift.cash_collected_cents,
                          )}
                        </strong>
                      </p>
                    </div>
                  </div>
                  <form onSubmit={(e) => void handleCloseShift(e)} className="grid grid-cols-1 sm:grid-cols-4 gap-2">
                    <input required type="number" min="0" value={closeCount} onChange={(e) => setCloseCount(e.target.value)} placeholder="Counted Cash (BDT) *" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <input required value={handoverNote} onChange={(e) => setHandoverNote(e.target.value)} placeholder="Handover notes for next shift *" className="sm:col-span-2 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <button type="submit" className="h-8 rounded-[3px] bg-rose-600 text-white text-xs font-semibold cursor-pointer">
                      Close Shift &amp; Log Variance
                    </button>
                  </form>
                </div>
              ) : (
                <form onSubmit={(e) => void handleOpenShift(e)} className="rounded-[3px] bg-white p-4 shadow-xs flex flex-wrap items-center gap-2">
                  <input required value={openShiftName} onChange={(e) => setOpenShiftName(e.target.value)} className="flex-1 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <input required type="number" min="0" value={openFloat} onChange={(e) => setOpenFloat(e.target.value)} placeholder="Opening Float (BDT)" className="w-40 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-4 text-xs font-semibold text-white cursor-pointer">
                    Open New Shift
                  </button>
                </form>
              )}

              <DataTable
                data={cashierData.shifts ?? []}
                rowKey={(s: any) => String(s.id)}
                searchPlaceholder="Search shift history..."
                searchFilter={(s: any, q) => s.shift_name.toLowerCase().includes(q) || s.cashier_name.toLowerCase().includes(q)}
                columns={[
                  { key: "shift", header: "Shift", render: (s: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{s.shift_name}</span> },
                  { key: "cashier", header: "Cashier", render: (s: any) => <span className="whitespace-nowrap">{s.cashier_name}</span> },
                  { key: "float", header: "Opening Float", align: "right", render: (s: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(s.opening_float_cents)}</span> },
                  { key: "cash", header: "Cash", align: "right", render: (s: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(s.cash_collected_cents)}</span> },
                  { key: "card", header: "Card / MFS", align: "right", render: (s: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(s.card_collected_cents + s.mobile_collected_cents)}</span> },
                  { key: "var", header: "Variance", align: "right", render: (s: any) => <span className={`font-bold tabular-nums whitespace-nowrap ${s.variance_cents === 0 ? "text-emerald-700" : "text-rose-600"}`}>{fmtMoney(s.variance_cents)}</span> },
                  { key: "status", header: "Status", align: "center", render: (s: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${s.status === "open" ? "bg-emerald-50 text-emerald-700" : "bg-slate-100 text-slate-600"}`}>{s.status}</span> },
                ]}
              />
            </div>
          )}
        </>
      )}
    </div>
  );
}

