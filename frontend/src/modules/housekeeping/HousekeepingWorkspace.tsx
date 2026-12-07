"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  BedDouble,
  CheckCircle2,
  ClipboardCheck,
  Cog,
  Flame,
  Package,
  Play,
  Plus,
  RefreshCw,
  ShieldAlert,
  Sparkles,
  Users,
  Wrench,
  XCircle,
  Zap,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { apiRequest } from "@/services/auth.service";

export type HousekeepingSection =
  | "hk:overview"
  | "hk:board"
  | "hk:tasks"
  | "hk:inspections"
  | "hk:minibar"
  | "hk:maintenance"
  | "hk:assets";

interface HousekeepingWorkspaceProps {
  section: HousekeepingSection;
  onNavigate: (tab: HousekeepingSection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { maximumFractionDigits: 0 })}`;
}

export function HousekeepingWorkspace({
  section,
  onNavigate,
}: HousekeepingWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [boardData, setBoardData] = useState<Record<string, any> | null>(null);
  const [tasksData, setTasksData] = useState<Record<string, any> | null>(null);
  const [inspData, setInspData] = useState<Record<string, any> | null>(null);
  const [minibarData, setMinibarData] = useState<Record<string, any> | null>(null);
  const [maintData, setMaintData] = useState<Record<string, any> | null>(null);
  const [assetsData, setAssetsData] = useState<Record<string, any> | null>(null);

  // OOO Modal state (mandatory reason + return date)
  const [oooRoom, setOooRoom] = useState<any | null>(null);
  const [oooReason, setOooReason] = useState("");
  const [oooReturnDate, setOooReturnDate] = useState(
    new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10),
  );

  // Minibar posting form
  const [mbRoom, setMbRoom] = useState("301");
  const [mbItemId, setMbItemId] = useState("");
  const [mbQty, setMbQty] = useState("1");

  // New maintenance request form
  const [showMaintForm, setShowMaintForm] = useState(false);
  const [mrRoomId, setMrRoomId] = useState("");
  const [mrLocation, setMrLocation] = useState("");
  const [mrCat, setMrCat] = useState("hvac");
  const [mrPriority, setMrPriority] = useState("high");
  const [mrTitle, setMrTitle] = useState("");

  // Work order close inline form
  const [closingWo, setClosingWo] = useState<any | null>(null);
  const [woMinutes, setWoMinutes] = useState("45");
  const [woPartsBdt, setWoPartsBdt] = useState("0");
  const [woNotes, setWoNotes] = useState("");

  // Meter reading form
  const [meterType, setMeterType] = useState("electricity");
  const [meterName, setMeterName] = useState("Main DESCO HT Meter");
  const [meterVal, setMeterVal] = useState("");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "hk:overview") {
        setOverview(await apiRequest("/api/v1/hk/overview"));
      } else if (section === "hk:board") {
        setBoardData(await apiRequest("/api/v1/hk/room-board"));
      } else if (section === "hk:tasks") {
        setTasksData(await apiRequest("/api/v1/hk/tasks"));
      } else if (section === "hk:inspections") {
        setInspData(await apiRequest("/api/v1/hk/inspections"));
      } else if (section === "hk:minibar") {
        const d = await apiRequest<Record<string, any>>("/api/v1/hk/minibar-linen");
        setMinibarData(d);
        if (!mbItemId && d.minibar_items?.length > 0) {
          setMbItemId(String(d.minibar_items[0].id));
        }
      } else if (section === "hk:maintenance") {
        setMaintData(await apiRequest("/api/v1/hk/maintenance"));
      } else if (section === "hk:assets") {
        setAssetsData(await apiRequest("/api/v1/hk/assets-pm"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load Housekeeping data");
    } finally {
      setLoading(false);
    }
  }, [section, mbItemId]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleRoomStatus(roomId: number, status: "available" | "cleaning") {
    setError(null);
    try {
      await apiRequest(`/api/v1/hk/rooms/${roomId}/status`, {
        method: "POST",
        body: JSON.stringify({ status }),
      });
      setNotice(`Room synced to '${status}' with Front Desk.`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to update room status");
    }
  }

  async function handlePlaceOoo(e: React.FormEvent) {
    e.preventDefault();
    if (!oooRoom) return;
    setError(null);
    try {
      await apiRequest(`/api/v1/hk/rooms/${oooRoom.id}/status`, {
        method: "POST",
        body: JSON.stringify({
          status: "maintenance",
          reason: oooReason,
          expected_return_date: oooReturnDate,
        }),
      });
      setNotice(`Room #${oooRoom.room_number} placed Out of Order until ${oooReturnDate}.`);
      setOooRoom(null);
      setOooReason("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not set OOO");
    }
  }

  async function handleTaskTransition(taskId: number, status: "started" | "paused" | "done") {
    setError(null);
    try {
      await apiRequest(`/api/v1/hk/tasks/${taskId}/status`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      });
      setNotice(
        status === "done"
          ? `Task #${taskId} completed — automatically queued for Supervisor Inspection.`
          : `Task #${taskId} updated to ${status}.`,
      );
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Task update failed");
    }
  }

  async function handleEvaluateInspection(id: number, result: "passed" | "failed") {
    setError(null);
    try {
      await apiRequest(`/api/v1/hk/inspections/${id}/evaluate`, {
        method: "POST",
        body: JSON.stringify({
          result,
          score_pct: result === "passed" ? 96 : 62,
          notes: result === "passed" ? "Inspected & released to Front Desk" : "Failed bathroom mirror & linen check — returned to cleaning queue",
        }),
      });
      setNotice(
        result === "passed"
          ? `Inspection #${id} PASSED — Room marked Vacant Clean & released to Front Desk!`
          : `Inspection #${id} FAILED — Room re-queued as Vacant Dirty with rework task!`,
      );
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Evaluation failed");
    }
  }

  async function handlePostMinibar(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    setNotice(null);
    try {
      const r = await apiRequest<{ folio_number: string; posted_cents: number }>(
        "/api/v1/hk/minibar/post",
        {
          method: "POST",
          body: JSON.stringify({
            room_number: mbRoom,
            minibar_item_id: Number(mbItemId),
            quantity: Number(mbQty),
          }),
        },
      );
      setNotice(`Posted ${fmtMoney(r.posted_cents)} directly to Guest Folio ${r.folio_number}!`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Minibar post failed");
    }
  }

  async function handleCreateMaint(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      const r = await apiRequest<{ id: number; auto_ooo: boolean }>("/api/v1/hk/maintenance/requests", {
        method: "POST",
        body: JSON.stringify({
          room_id: mrRoomId ? Number(mrRoomId) : null,
          location_label: mrLocation || "Public Area",
          category: mrCat,
          priority: mrPriority,
          title: mrTitle,
        }),
      });
      setShowMaintForm(false);
      setMrTitle("");
      setNotice(
        r.auto_ooo
          ? `Urgent Request #${r.id} logged — Room AUTOMATICALLY placed Out of Order & Front Desk alerted!`
          : `Maintenance Request #${r.id} & Work Order created.`,
      );
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not create request");
    }
  }

  async function handleCloseWorkOrder(e: React.FormEvent) {
    e.preventDefault();
    if (!closingWo) return;
    setError(null);
    try {
      await apiRequest(`/api/v1/hk/work-orders/${closingWo.id}/close`, {
        method: "POST",
        body: JSON.stringify({
          labor_minutes: Number(woMinutes),
          parts_cost_cents: Math.round(Number(woPartsBdt || 0) * 100),
          completion_notes: woNotes,
        }),
      });
      setNotice(`Work Order ${closingWo.wo_number} closed with labor & parts cost logged.`);
      setClosingWo(null);
      setWoNotes("");
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Could not close work order");
    }
  }

  async function handleRetireAsset(id: number) {
    await apiRequest(`/api/v1/hk/assets/${id}/retire`, { method: "PATCH" });
    setNotice(`Asset #${id} marked RETIRED (service history permanently preserved).`);
    await loadSection();
  }

  async function handleRecordMeter(e: React.FormEvent) {
    e.preventDefault();
    await apiRequest("/api/v1/hk/meter-readings", {
      method: "POST",
      body: JSON.stringify({
        utility_type: meterType,
        meter_name: meterName,
        reading_value: Number(meterVal),
        unit: meterType === "electricity" ? "kWh" : meterType === "water" ? "m3" : "L",
      }),
    });
    setMeterVal("");
    setNotice("Utility meter reading recorded.");
    await loadSection();
  }

  return (
    <div className="space-y-3.5">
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
          Loading Housekeeping &amp; Maintenance workspace...
        </div>
      ) : (
        <>
          {/* ===================== 1. OVERVIEW (9 WIDGETS) ===================== */}
          {section === "hk:overview" && overview?.widgets && (
            <div className="space-y-3.5">
              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title="Room Status Sync"
                  value={`${overview.widgets.room_status.vacant_dirty} Dirty`}
                  subtitle={`${overview.widgets.room_status.vacant_clean} Clean · ${overview.widgets.room_status.occupied} Occ · ${overview.widgets.room_status.out_of_order} OOO`}
                  icon={BedDouble}
                  iconColor="text-[#0d223c]"
                  onClick={() => onNavigate("hk:board")}
                />
                <SummaryCard
                  title="Today's Cleaning Tasks"
                  value={`${overview.widgets.today_tasks.done} / ${overview.widgets.today_tasks.total}`}
                  subtitle={`${overview.widgets.today_tasks.in_progress} in progress · ${overview.widgets.today_tasks.remaining} remaining`}
                  icon={Sparkles}
                  iconColor="text-[#006a4e]"
                  valueColor="text-[#006a4e]"
                  onClick={() => onNavigate("hk:tasks")}
                />
                <SummaryCard
                  title="Inspections Queue"
                  value={`${overview.widgets.inspections.pending} Pending`}
                  subtitle={`${overview.widgets.inspections.passed} passed · ${overview.widgets.inspections.failed} failed`}
                  icon={ClipboardCheck}
                  iconColor="text-blue-600"
                  onClick={() => onNavigate("hk:inspections")}
                />
                <SummaryCard
                  title="Maintenance & SLA"
                  value={`${overview.widgets.maintenance.open} Open`}
                  subtitle={`${overview.widgets.maintenance.urgent} urgent · ${overview.widgets.maintenance.sla_breached} SLA breached`}
                  icon={Wrench}
                  iconColor="text-rose-600"
                  valueColor={overview.widgets.maintenance.sla_breached > 0 ? "text-rose-700" : undefined}
                  onClick={() => onNavigate("hk:maintenance")}
                />
              </SummaryCardGrid>

              <div className="grid grid-cols-1 lg:grid-cols-3 gap-3">
                {/* Priority Rooms (VIP / Early Check-in) */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Priority Rooms (VIP / Early)</h3>
                    <button type="button" onClick={() => onNavigate("hk:tasks")} className="text-[10.5px] font-semibold text-[#00687f] hover:underline cursor-pointer">
                      All Tasks
                    </button>
                  </div>
                  <div className="space-y-1.5">
                    {(overview.widgets.priority_rooms ?? []).map((pr: any) => (
                      <div key={pr.id} className="rounded-[3px] bg-[#F1F3F6] px-2.5 py-1.5 text-xs flex items-center justify-between">
                        <div>
                          <span className="font-bold text-slate-900">Room #{pr.room_number}</span>
                          <span className="ml-1.5 rounded-[2px] bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-amber-800">
                            {pr.priority}
                          </span>
                          <div className="text-[10.5px] text-slate-600">{pr.assigned_staff} · {pr.status}</div>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Staff On Duty */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">
                      Staff On Duty ({overview.widgets.staff.on_duty})
                    </h3>
                    <span className="text-[10.5px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded-[2px]">
                      Avg {overview.widgets.staff.rooms_per_hour} rooms/hr
                    </span>
                  </div>
                  <div className="space-y-1.5">
                    {(overview.widgets.staff.active_list ?? []).slice(0, 4).map((st: any) => (
                      <div key={st.id} className="rounded-[3px] bg-[#F1F3F6] px-2.5 py-1.5 text-xs flex items-center justify-between">
                        <span className="font-semibold text-slate-800">{st.staff_name} ({st.role})</span>
                        <span className="text-[11px] font-bold text-[#0d223c] tabular-nums">
                          {st.credits_completed}/{st.credit_quota} cr
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Alerts, Linen & OOO */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">Alerts, Linen &amp; Out of Order</h3>
                  <div className="grid grid-cols-2 gap-1.5 text-[11px]">
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5">
                      OOO Rooms: <strong className="text-rose-700">{overview.widgets.ooo.count}</strong>
                    </div>
                    <div className="rounded-[3px] bg-[#F1F3F6] px-2 py-1.5">
                      In Laundry: <strong>{overview.widgets.linen.pieces_in_laundry} pcs</strong>
                    </div>
                  </div>
                  <div className="space-y-1.5">
                    {(overview.widgets.alerts ?? []).map((a: any, idx: number) => (
                      <div key={idx} className="rounded-[3px] border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-medium text-rose-800 flex items-center gap-1.5">
                        <AlertTriangle className="h-3.5 w-3.5 shrink-0" />
                        <span>{a.title}</span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ===================== 2. LIVE ROOM STATUS BOARD ===================== */}
          {section === "hk:board" && boardData && (
            <div className="space-y-3.5">
              {oooRoom && (
                <form onSubmit={(e) => void handlePlaceOoo(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs border-l-4 border-rose-600 flex flex-wrap items-end gap-2">
                  <div className="text-xs font-bold text-rose-800 mr-2">
                    Place Room #{oooRoom.room_number} Out of Order (Mandatory Reason &amp; Return Date):
                  </div>
                  <input required value={oooReason} onChange={(e) => setOooReason(e.target.value)} placeholder="Maintenance reason *" className="flex-1 min-w-[200px] h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <input required type="date" value={oooReturnDate} onChange={(e) => setOooReturnDate(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <button type="submit" className="h-8 rounded-[3px] bg-rose-600 px-3 text-xs font-semibold text-white cursor-pointer">
                    Confirm OOO
                  </button>
                  <button type="button" onClick={() => setOooRoom(null)} className="h-8 rounded-[3px] border border-slate-300 px-2.5 text-xs text-slate-600 cursor-pointer">
                    Cancel
                  </button>
                </form>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                {(boardData.rooms ?? []).map((rm: any) => (
                  <div key={rm.id} className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2">
                    <div className="flex items-center justify-between">
                      <div>
                        <span className="text-sm font-bold text-slate-900">Room #{rm.room_number}</span>
                        <span className="ml-1.5 text-[11px] text-slate-500">{rm.type}</span>
                      </div>
                      <span
                        className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${
                          rm.status === "available"
                            ? "bg-emerald-50 text-emerald-700 border border-emerald-200"
                            : rm.status === "cleaning"
                              ? "bg-amber-50 text-amber-800 border border-amber-200"
                              : rm.status === "maintenance"
                                ? "bg-rose-50 text-rose-700 border border-rose-200"
                                : "bg-sky-50 text-sky-700 border border-sky-200"
                        }`}
                      >
                        {rm.status === "available" ? "Vacant Clean" : rm.status === "cleaning" ? "Vacant Dirty" : rm.status === "maintenance" ? "Out of Order" : "Occupied"}
                      </span>
                    </div>

                    {rm.guest_name && (
                      <div className="text-[11px] text-slate-700">
                        Guest: <strong>{rm.guest_name}</strong>
                        {rm.allergies && <span className="ml-1 text-rose-600">· Allergy: {rm.allergies}</span>}
                      </div>
                    )}
                    {rm.ooo_reason && (
                      <div className="text-[11px] text-rose-700 bg-rose-50 px-2 py-1 rounded-[2px]">
                        OOO: {rm.ooo_reason} (Return: {rm.ooo_return_date})
                      </div>
                    )}

                    <div className="flex flex-wrap gap-1.5 pt-1">
                      {rm.status !== "available" && rm.status !== "occupied" && (
                        <button type="button" onClick={() => void handleRoomStatus(rm.id, "available")} className="h-7 rounded-[3px] bg-[#006a4e] px-2.5 text-[11px] font-semibold text-white cursor-pointer">
                          Mark Clean &amp; Ready
                        </button>
                      )}
                      {rm.status === "available" && (
                        <button type="button" onClick={() => void handleRoomStatus(rm.id, "cleaning")} className="h-7 rounded-[3px] border border-slate-300 bg-white px-2.5 text-[11px] font-semibold text-slate-700 cursor-pointer">
                          Mark Dirty
                        </button>
                      )}
                      {rm.status !== "maintenance" && rm.status !== "occupied" && (
                        <button type="button" onClick={() => setOooRoom(rm)} className="h-7 rounded-[3px] border border-rose-300 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-700 cursor-pointer">
                          Place OOO
                        </button>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* ===================== 3. CLEANING TASKS & MOBILE ATTENDANT QUEUE ===================== */}
          {section === "hk:tasks" && tasksData && (
            <div className="space-y-3.5">
              <DataTable
                data={tasksData.tasks ?? []}
                rowKey={(t: any) => String(t.id)}
                searchPlaceholder="Search room #, attendant, or task type..."
                searchFilter={(t: any, q) =>
                  t.room_number.toLowerCase().includes(q) ||
                  (t.assigned_staff ?? "").toLowerCase().includes(q) ||
                  t.task_type.toLowerCase().includes(q)
                }
                columns={[
                  { key: "room", header: "Room", render: (t: any) => <span className="font-bold text-slate-900">#{t.room_number}</span> },
                  { key: "type", header: "Task Type", render: (t: any) => <span className="capitalize whitespace-nowrap">{t.task_type.replace("_", " ")}</span> },
                  { key: "prio", header: "Priority", align: "center", render: (t: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${t.priority === "vip" || t.priority === "early_checkin" ? "bg-amber-100 text-amber-800" : "bg-slate-100 text-slate-600"}`}>{t.priority}</span> },
                  { key: "staff", header: "Attendant", render: (t: any) => <span className="whitespace-nowrap">{t.assigned_staff ?? "Unassigned"}</span> },
                  { key: "notes", header: "Guest / Green Notes", render: (t: any) => <span className="text-slate-600 whitespace-nowrap">{t.guest_notes ?? "—"}</span> },
                  { key: "status", header: "Status", align: "center", render: (t: any) => <span className="uppercase text-[10px] font-bold">{t.status}</span> },
                  {
                    key: "act",
                    header: "Mobile Tap Actions",
                    align: "center",
                    render: (t: any) => (
                      <div className="inline-flex gap-1">
                        {(t.status === "assigned" || t.status === "paused") && (
                          <button type="button" onClick={() => void handleTaskTransition(t.id, "started")} className="rounded-[2px] bg-[#0d223c] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                            Start
                          </button>
                        )}
                        {t.status === "started" && (
                          <button type="button" onClick={() => void handleTaskTransition(t.id, "done")} className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                            Finish → Inspect
                          </button>
                        )}
                      </div>
                    ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 4. INSPECTIONS & PUBLIC AREA ZONES ===================== */}
          {section === "hk:inspections" && inspData && (
            <div className="space-y-3.5">
              <DataTable
                data={inspData.inspections ?? []}
                rowKey={(i: any) => String(i.id)}
                searchPlaceholder="Search room # or inspector..."
                searchFilter={(i: any, q) => i.room_number.toLowerCase().includes(q) || (i.attendant_name ?? "").toLowerCase().includes(q)}
                columns={[
                  { key: "room", header: "Room", render: (i: any) => <span className="font-bold text-slate-900">#{i.room_number}</span> },
                  { key: "att", header: "Attendant", render: (i: any) => <span className="whitespace-nowrap">{i.attendant_name ?? "—"}</span> },
                  { key: "insp", header: "Inspector", render: (i: any) => <span className="whitespace-nowrap">{i.inspector_name}</span> },
                  { key: "score", header: "Score", align: "right", render: (i: any) => <span className="font-bold tabular-nums">{i.score_pct > 0 ? `${i.score_pct}%` : "—"}</span> },
                  { key: "notes", header: "Checklist Notes", render: (i: any) => <span className="text-slate-600 whitespace-nowrap">{i.notes ?? "—"}</span> },
                  { key: "status", header: "Status", align: "center", render: (i: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${i.status === "passed" ? "bg-emerald-50 text-emerald-700" : i.status === "failed" ? "bg-rose-50 text-rose-700" : "bg-amber-50 text-amber-800"}`}>{i.status}</span> },
                  {
                    key: "act",
                    header: "Evaluate",
                    align: "center",
                    render: (i: any) =>
                      i.status === "pending" ? (
                        <div className="inline-flex gap-1">
                          <button type="button" onClick={() => void handleEvaluateInspection(i.id, "passed")} className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                            Pass (Release)
                          </button>
                          <button type="button" onClick={() => void handleEvaluateInspection(i.id, "failed")} className="rounded-[2px] bg-rose-600 px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                            Fail (Re-Clean)
                          </button>
                        </div>
                      ) : (
                        <span className="text-[11px] text-slate-400">Evaluated</span>
                      ),
                  },
                ]}
              />

              <DataTable
                data={inspData.cleaning_zones ?? []}
                rowKey={(z: any) => String(z.id)}
                searchPlaceholder="Search public area zone..."
                searchFilter={(z: any, q) => z.zone_name.toLowerCase().includes(q)}
                columns={[
                  { key: "zone", header: "Public Area Zone", render: (z: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{z.zone_name}</span> },
                  { key: "freq", header: "Frequency", render: (z: any) => <span className="whitespace-nowrap">{z.frequency}</span> },
                  { key: "staff", header: "Assigned Staff", render: (z: any) => <span className="whitespace-nowrap">{z.assigned_staff}</span> },
                  { key: "status", header: "Status", align: "center", render: (z: any) => <span className="uppercase text-[10px] font-bold">{z.status}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 5. MINIBAR, LINEN & LOST/FOUND ===================== */}
          {section === "hk:minibar" && minibarData && (
            <div className="space-y-3.5">
              {/* Post Minibar Directly to Checked-In Guest Folio */}
              <form onSubmit={(e) => void handlePostMinibar(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2">
                <div className="text-xs font-bold text-slate-900 mr-2">
                  Post Minibar Consumption to Active Guest Folio:
                </div>
                <input required value={mbRoom} onChange={(e) => setMbRoom(e.target.value)} placeholder="Room # (e.g. 301)" className="w-28 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <select required value={mbItemId} onChange={(e) => setMbItemId(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                  {(minibarData.minibar_items ?? []).map((it: any) => (
                    <option key={it.id} value={it.id}>
                      {it.name} ({fmtMoney(it.price_cents)})
                    </option>
                  ))}
                </select>
                <input required type="number" min="1" max="20" value={mbQty} onChange={(e) => setMbQty(e.target.value)} className="w-16 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">
                  Post to Folio
                </button>
              </form>

              <DataTable
                data={minibarData.linen_stock ?? []}
                rowKey={(l: any) => String(l.id)}
                searchPlaceholder="Search linen inventory..."
                searchFilter={(l: any, q) => l.name.toLowerCase().includes(q)}
                columns={[
                  { key: "code", header: "Code", render: (l: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{l.code}</span> },
                  { key: "name", header: "Linen Item", render: (l: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{l.name}</span> },
                  { key: "par", header: "Par Level", align: "right", render: (l: any) => <span className="tabular-nums">{l.par_level}</span> },
                  { key: "store", header: "Clean Store", align: "right", render: (l: any) => <span className="font-bold text-[#006a4e] tabular-nums">{l.clean_in_store}</span> },
                  { key: "rooms", header: "In Rooms", align: "right", render: (l: any) => <span className="tabular-nums">{l.in_rooms}</span> },
                  { key: "laundry", header: "In Laundry", align: "right", render: (l: any) => <span className="tabular-nums text-blue-700">{l.in_laundry}</span> },
                  { key: "dmg", header: "Damaged", align: "right", render: (l: any) => <span className="tabular-nums text-rose-600">{l.damaged_count}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 6. MAINTENANCE REQUESTS & WORK ORDERS ===================== */}
          {section === "hk:maintenance" && maintData && (
            <div className="space-y-3.5">
              <div className="flex justify-end">
                <button type="button" onClick={() => setShowMaintForm((p) => !p)} className="h-8 rounded-[3px] bg-[#0d223c] px-3 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer">
                  <Plus className="h-3.5 w-3.5" />
                  New Maintenance Request
                </button>
              </div>

              {showMaintForm && (
                <form onSubmit={(e) => void handleCreateMaint(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs grid grid-cols-1 sm:grid-cols-6 gap-2 border-l-4 border-rose-600">
                  <select value={mrRoomId} onChange={(e) => { setMrRoomId(e.target.value); const rm = (maintData.rooms ?? []).find((x: any) => String(x.id) === e.target.value); if (rm) setMrLocation(`Room ${rm.room_number}`); }} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                    <option value="">Public Area / Plant</option>
                    {(maintData.rooms ?? []).map((rm: any) => (
                      <option key={rm.id} value={rm.id}>Room #{rm.room_number}</option>
                    ))}
                  </select>
                  <input required value={mrLocation} onChange={(e) => setMrLocation(e.target.value)} placeholder="Location *" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <select value={mrCat} onChange={(e) => setMrCat(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                    <option value="hvac">HVAC</option>
                    <option value="electrical">Electrical</option>
                    <option value="plumbing">Plumbing</option>
                    <option value="furniture">Furniture</option>
                    <option value="it">IT / Wi-Fi</option>
                  </select>
                  <select value={mrPriority} onChange={(e) => setMrPriority(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                    <option value="urgent">Urgent (Auto-OOO!)</option>
                    <option value="high">High (60m SLA)</option>
                    <option value="normal">Normal</option>
                  </select>
                  <input required value={mrTitle} onChange={(e) => setMrTitle(e.target.value)} placeholder="Issue summary *" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] text-white text-xs font-semibold cursor-pointer">
                    Create Request
                  </button>
                </form>
              )}

              {closingWo && (
                <form onSubmit={(e) => void handleCloseWorkOrder(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2 border-l-4 border-[#006a4e]">
                  <span className="text-xs font-bold text-slate-900">Close {closingWo.wo_number}:</span>
                  <input required type="number" min="5" value={woMinutes} onChange={(e) => setWoMinutes(e.target.value)} placeholder="Labor mins *" className="w-28 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <input required type="number" min="0" value={woPartsBdt} onChange={(e) => setWoPartsBdt(e.target.value)} placeholder="Parts cost (BDT)" className="w-32 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <input required value={woNotes} onChange={(e) => setWoNotes(e.target.value)} placeholder="Completion notes *" className="flex-1 min-w-[200px] h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">Confirm Close</button>
                  <button type="button" onClick={() => setClosingWo(null)} className="h-8 rounded-[3px] border border-slate-300 px-2.5 text-xs text-slate-600 cursor-pointer">Cancel</button>
                </form>
              )}

              <DataTable
                data={maintData.requests ?? []}
                rowKey={(r: any) => String(r.id)}
                searchPlaceholder="Search maintenance request, room, or category..."
                searchFilter={(r: any, q) => r.title.toLowerCase().includes(q) || r.location_label.toLowerCase().includes(q)}
                columns={[
                  { key: "loc", header: "Location", render: (r: any) => <span className="font-bold text-slate-900 whitespace-nowrap">{r.location_label}</span> },
                  { key: "cat", header: "Category", render: (r: any) => <span className="uppercase text-[10.5px] font-semibold">{r.category}</span> },
                  { key: "title", header: "Issue", render: (r: any) => <span className="text-slate-800 whitespace-nowrap">{r.title}</span> },
                  { key: "prio", header: "Priority", align: "center", render: (r: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${r.priority === "urgent" ? "bg-rose-100 text-rose-800" : "bg-amber-50 text-amber-800"}`}>{r.priority}</span> },
                  { key: "sla", header: "SLA", align: "center", render: (r: any) => <span className={`text-[10.5px] font-bold ${r.sla_breached ? "text-rose-600" : "text-emerald-700"}`}>{r.sla_breached ? "BREACHED" : `${r.sla_minutes}m`}</span> },
                  { key: "tech", header: "Technician", render: (r: any) => <span className="whitespace-nowrap">{r.assigned_technician ?? "Unassigned"}</span> },
                  { key: "status", header: "Status", align: "center", render: (r: any) => <span className="uppercase text-[10px] font-bold">{r.status}</span> },
                ]}
              />

              <DataTable
                data={maintData.work_orders ?? []}
                rowKey={(w: any) => String(w.id)}
                searchPlaceholder="Search work orders..."
                searchFilter={(w: any, q) => w.wo_number.toLowerCase().includes(q) || w.title.toLowerCase().includes(q)}
                columns={[
                  { key: "wo", header: "WO #", render: (w: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{w.wo_number}</span> },
                  { key: "title", header: "Work Order", render: (w: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{w.title}</span> },
                  { key: "tech", header: "Technician", render: (w: any) => <span className="whitespace-nowrap">{w.technician_name}</span> },
                  { key: "cost", header: "Parts + Labor", align: "right", render: (w: any) => <span className="tabular-nums font-bold whitespace-nowrap">{fmtMoney(w.parts_cost_cents + w.labor_cost_cents)}</span> },
                  { key: "status", header: "Status", align: "center", render: (w: any) => <span className="uppercase text-[10px] font-bold">{w.status}</span> },
                  {
                    key: "act",
                    header: "Action",
                    align: "center",
                    render: (w: any) =>
                      w.status !== "closed" ? (
                        <button type="button" onClick={() => setClosingWo(w)} className="rounded-[2px] bg-[#006a4e] px-2 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                          Close WO
                        </button>
                      ) : (
                        <span className="text-[11px] text-slate-400">Closed</span>
                      ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 7. ASSETS, PM, UTILITIES & SPARE PARTS ===================== */}
          {section === "hk:assets" && assetsData && (
            <div className="space-y-3.5">
              <DataTable
                data={assetsData.pm_schedules ?? []}
                rowKey={(p: any) => String(p.id)}
                searchPlaceholder="Search Preventive Maintenance schedule..."
                searchFilter={(p: any, q) => p.title.toLowerCase().includes(q)}
                columns={[
                  { key: "title", header: "PM Schedule", render: (p: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{p.title}</span> },
                  { key: "freq", header: "Frequency", render: (p: any) => <span className="capitalize">{p.frequency}</span> },
                  { key: "due", header: "Next Due", render: (p: any) => <span className="tabular-nums whitespace-nowrap">{p.next_due_date}</span> },
                  { key: "who", header: "Assigned To", render: (p: any) => <span className="whitespace-nowrap">{p.assigned_to}</span> },
                  { key: "status", header: "Status", align: "center", render: (p: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${p.status === "overdue" ? "bg-rose-100 text-rose-800" : "bg-emerald-50 text-emerald-700"}`}>{p.status}</span> },
                ]}
              />

              <DataTable
                data={assetsData.assets ?? []}
                rowKey={(a: any) => String(a.id)}
                searchPlaceholder="Search asset tag, equipment, or location..."
                searchFilter={(a: any, q) => a.asset_tag.toLowerCase().includes(q) || a.name.toLowerCase().includes(q)}
                columns={[
                  { key: "tag", header: "Tag", render: (a: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{a.asset_tag}</span> },
                  { key: "name", header: "Equipment Name", render: (a: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{a.name}</span> },
                  { key: "loc", header: "Location", render: (a: any) => <span className="whitespace-nowrap">{a.location}</span> },
                  { key: "amc", header: "AMC Expiry", render: (a: any) => <span className="tabular-nums whitespace-nowrap">{a.amc_expiry ?? "—"}</span> },
                  { key: "status", header: "Status", align: "center", render: (a: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${a.status === "active" ? "bg-emerald-50 text-emerald-700" : "bg-slate-200 text-slate-700"}`}>{a.status}</span> },
                  {
                    key: "act",
                    header: "Lifecycle",
                    align: "center",
                    render: (a: any) =>
                      a.status === "active" ? (
                        <button type="button" onClick={() => void handleRetireAsset(a.id)} className="rounded-[2px] border border-slate-300 bg-white px-2 py-0.5 text-[10.5px] font-semibold text-slate-700 cursor-pointer">
                          Retire
                        </button>
                      ) : (
                        <span className="text-[11px] text-slate-400">Archived</span>
                      ),
                  },
                ]}
              />

              {/* Utilities Meter Entry */}
              <form onSubmit={(e) => void handleRecordMeter(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2">
                <span className="text-xs font-bold text-slate-900 mr-2 inline-flex items-center gap-1">
                  <Zap className="h-3.5 w-3.5 text-amber-500" /> Record Utility Meter:
                </span>
                <select value={meterType} onChange={(e) => setMeterType(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                  <option value="electricity">Electricity (kWh)</option>
                  <option value="water">Water (m3)</option>
                  <option value="generator_fuel">Generator Fuel (L)</option>
                </select>
                <input required value={meterName} onChange={(e) => setMeterName(e.target.value)} className="w-48 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <input required type="number" step="0.1" value={meterVal} onChange={(e) => setMeterVal(e.target.value)} placeholder="Reading *" className="w-28 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">
                  Log Reading
                </button>
              </form>
            </div>
          )}
        </>
      )}
    </div>
  );
}

