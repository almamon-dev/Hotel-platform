"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  CheckCircle2,
  ChefHat,
  Clock,
  CreditCard,
  DollarSign,
  Flame,
  Plus,
  Receipt,
  ShoppingBag,
  Trash2,
  UtensilsCrossed,
  Wifi,
  Wine,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { apiRequest } from "@/services/auth.service";

export type FbPosSection =
  | "pos:overview"
  | "pos:terminal"
  | "pos:tables"
  | "pos:kds"
  | "pos:menu"
  | "pos:reservations"
  | "pos:shifts";

interface FbPosWorkspaceProps {
  section: FbPosSection;
  onNavigate: (tab: FbPosSection) => void;
}

interface CartLine {
  menu_item_id: number;
  name: string;
  price_cents: number;
  is_alcohol: boolean;
  quantity: number;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { maximumFractionDigits: 0 })}`;
}

export function FbPosWorkspace({ section, onNavigate }: FbPosWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [termData, setTermData] = useState<Record<string, any> | null>(null);
  const [kdsData, setKdsData] = useState<Record<string, any> | null>(null);
  const [menuData, setMenuData] = useState<Record<string, any> | null>(null);
  const [resBarData, setResBarData] = useState<Record<string, any> | null>(null);
  const [shiftData, setShiftData] = useState<Record<string, any> | null>(null);

  // POS Terminal state
  const [catFilter, setCatFilter] = useState<number | "all">("all");
  const [orderType, setOrderType] = useState<"dine_in" | "room_service" | "takeaway" | "bar_tab">("dine_in");
  const [selectedTableId, setSelectedTableId] = useState<string>("");
  const [roomNumber, setRoomNumber] = useState<string>("301");
  const [guestName, setGuestName] = useState<string>("");
  const [ageVerified, setAgeVerified] = useState<boolean>(false);
  const [cart, setCart] = useState<CartLine[]>([]);

  // Bill settlement modal/bar
  const [settlingOrder, setSettlingOrder] = useState<any | null>(null);
  const [payMethod, setPayMethod] = useState<"cash" | "card" | "bkash" | "nagad" | "room_charge">("cash");
  const [payRoomNo, setPayRoomNo] = useState<string>("301");

  // KDS station filter
  const [stationFilter, setStationFilter] = useState<string>("all");

  // Wastage form
  const [wasteItem, setWasteItem] = useState("");
  const [wasteQty, setWasteQty] = useState("1");
  const [wasteReason, setWasteReason] = useState<"spoiled" | "wrong_order" | "guest_return" | "expired">("wrong_order");
  const [wasteCostBdt, setWasteCostBdt] = useState("1500");

  // Table reservation form
  const [trName, setTrName] = useState("");
  const [trPhone, setTrPhone] = useState("");
  const [trParty, setTrParty] = useState("4");
  const [trOutlet, setTrOutlet] = useState("The Grand Buffet");

  // Z-Report cash count
  const [zCountBdt, setZCountBdt] = useState("");

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "pos:overview") {
        setOverview(await apiRequest("/api/v1/pos/overview"));
      } else if (section === "pos:terminal" || section === "pos:tables") {
        const d = await apiRequest<Record<string, any>>("/api/v1/pos/terminal");
        setTermData(d);
        if (!selectedTableId && d.tables?.length > 0) {
          setSelectedTableId(String(d.tables[0].id));
        }
      } else if (section === "pos:kds") {
        setKdsData(await apiRequest("/api/v1/pos/kds"));
      } else if (section === "pos:menu") {
        setMenuData(await apiRequest("/api/v1/pos/menu-costing"));
      } else if (section === "pos:reservations") {
        setResBarData(await apiRequest("/api/v1/pos/reservations-bar"));
      } else if (section === "pos:shifts") {
        setShiftData(await apiRequest("/api/v1/pos/shifts"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load F&B / POS data");
    } finally {
      setLoading(false);
    }
  }, [section, selectedTableId]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  function addToCart(item: any) {
    if (item.is_86 || item.stock_qty <= 0) return;
    setCart((prev) => {
      const idx = prev.findIndex((c) => c.menu_item_id === item.id);
      if (idx >= 0) {
        return prev.map((c, i) => (i === idx ? { ...c, quantity: c.quantity + 1 } : c));
      }
      return [
        ...prev,
        {
          menu_item_id: item.id,
          name: item.name,
          price_cents: item.price_cents,
          is_alcohol: Boolean(item.is_alcohol),
          quantity: 1,
        },
      ];
    });
  }

  function removeFromCart(menuItemId: number) {
    setCart((prev) => prev.filter((c) => c.menu_item_id !== menuItemId));
  }

  const cartSubtotal = cart.reduce((acc, c) => acc + c.price_cents * c.quantity, 0);
  const cartSc = Math.round(cartSubtotal * 0.1);
  const cartVat = Math.round((cartSubtotal + cartSc) * 0.15);
  const cartTotal = cartSubtotal + cartSc + cartVat;
  const cartHasAlcohol = cart.some((c) => c.is_alcohol);

  async function handleSendToKitchen() {
    if (cart.length === 0) return;
    setError(null);
    setNotice(null);
    try {
      const res = await apiRequest<{ order_no: string; total_cents: number }>("/api/v1/pos/orders", {
        method: "POST",
        body: JSON.stringify({
          order_type: orderType,
          table_id: orderType === "dine_in" ? Number(selectedTableId) : null,
          room_number: orderType === "room_service" ? roomNumber : null,
          guest_name: guestName || undefined,
          age_verified: ageVerified,
          items: cart.map((c) => ({ menu_item_id: c.menu_item_id, quantity: c.quantity })),
        }),
      });
      setCart([]);
      setNotice(`KOT sent to Kitchen! Order ${res.order_no} (${fmtMoney(res.total_cents)}) — stock deducted.`);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Order failed");
    }
  }

  async function handleSettleBill(e: React.FormEvent) {
    e.preventDefault();
    if (!settlingOrder) return;
    setError(null);
    setNotice(null);
    try {
      const res = await apiRequest<{ bill_no: string; total_cents: number }>(
        `/api/v1/pos/orders/${settlingOrder.id}/bill`,
        {
          method: "POST",
          body: JSON.stringify({
            payment_method: payMethod,
            room_number: payMethod === "room_charge" ? payRoomNo : null,
          }),
        },
      );
      setNotice(
        payMethod === "room_charge"
          ? `Bill ${res.bill_no} (${fmtMoney(res.total_cents)}) posted directly to Room #${payRoomNo} Guest Folio!`
          : `Bill ${res.bill_no} settled via ${payMethod.toUpperCase()} (${fmtMoney(res.total_cents)}).`,
      );
      setSettlingOrder(null);
      await loadSection();
    } catch (err) {
      setError(err instanceof Error ? err.message : "Settlement failed");
    }
  }

  async function handleKdsAdvance(id: number, nextStatus: "preparing" | "ready" | "served") {
    await apiRequest(`/api/v1/pos/kds/items/${id}/status`, {
      method: "PATCH",
      body: JSON.stringify({ kds_status: nextStatus }),
    });
    setNotice(`KDS Ticket #${id} → ${nextStatus.toUpperCase()}`);
    await loadSection();
  }

  async function handleToggle86(id: number) {
    await apiRequest(`/api/v1/pos/menu-items/${id}/toggle-86`, { method: "PATCH" });
    setNotice(`Menu item #${id} 86 status toggled.`);
    await loadSection();
  }

  async function handleLogWastage(e: React.FormEvent) {
    e.preventDefault();
    await apiRequest("/api/v1/pos/wastage", {
      method: "POST",
      body: JSON.stringify({
        item_name: wasteItem,
        quantity: Number(wasteQty),
        unit: "portion",
        reason: wasteReason,
        cost_cents: Math.round(Number(wasteCostBdt) * 100),
      }),
    });
    setWasteItem("");
    setNotice("Kitchen wastage logged for variance report.");
    await loadSection();
  }

  async function handleCreateTableRes(e: React.FormEvent) {
    e.preventDefault();
    await apiRequest("/api/v1/pos/reservations", {
      method: "POST",
      body: JSON.stringify({
        guest_name: trName,
        phone: trPhone,
        party_size: Number(trParty),
        outlet_name: trOutlet,
      }),
    });
    setTrName("");
    setTrPhone("");
    setNotice("Table reservation confirmed.");
    await loadSection();
  }

  async function handleCloseZReport(e: React.FormEvent) {
    e.preventDefault();
    const r = await apiRequest<{ variance_cents: number }>("/api/v1/pos/shifts/z-report", {
      method: "POST",
      body: JSON.stringify({ counted_cash_cents: Math.round(Number(zCountBdt) * 100) }),
    });
    setZCountBdt("");
    setNotice(`Z-Report finalized & next POS shift opened. Variance: ${fmtMoney(r.variance_cents)}`);
    await loadSection();
  }

  return (
    <div className="space-y-3.5">
      {/* POS Status Strip */}
      <div className="flex flex-wrap items-center justify-between gap-2 rounded-[3px] bg-white px-3.5 py-2 shadow-xs">
        <div className="flex flex-wrap items-center gap-1.5">
          <button type="button" onClick={() => onNavigate("pos:terminal")} className="h-8 rounded-[3px] bg-[#006a4e] hover:bg-[#005740] px-3 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer">
            <ShoppingBag className="h-3.5 w-3.5" />
            POS Terminal
          </button>
          <button type="button" onClick={() => onNavigate("pos:kds")} className="h-8 rounded-[3px] bg-[#0d223c] hover:bg-[#163458] px-3 text-xs font-semibold text-white inline-flex items-center gap-1.5 cursor-pointer">
            <ChefHat className="h-3.5 w-3.5" />
            Kitchen KDS
          </button>
          <button type="button" onClick={() => onNavigate("pos:tables")} className="h-8 rounded-[3px] border border-slate-300 bg-white hover:bg-slate-50 px-2.5 text-xs font-semibold text-slate-800 cursor-pointer">
            Table Map &amp; Bills
          </button>
        </div>

        <span className="inline-flex items-center gap-1.5 rounded-[3px] bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
          <Wifi className="h-3 w-3" />
          POS Online · Offline Queue Ready
        </span>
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
          Loading F&amp;B / POS workspace...
        </div>
      ) : (
        <>
          {/* ===================== 1. OVERVIEW (10 WIDGETS) ===================== */}
          {section === "pos:overview" && overview?.widgets && (
            <div className="space-y-3.5">
              <SummaryCardGrid columns={4}>
                <SummaryCard
                  title="Today's F&B Sales"
                  value={fmtMoney(overview.widgets.today_sales.total_cents)}
                  subtitle={`+${overview.widgets.today_sales.vs_last_week_pct}% vs same day last week`}
                  icon={DollarSign}
                  iconColor="text-[#006a4e]"
                  valueColor="text-[#006a4e]"
                  onClick={() => onNavigate("pos:shifts")}
                />
                <SummaryCard
                  title="Covers & Avg Check"
                  value={`${overview.widgets.covers.total_covers} Covers`}
                  subtitle={`Avg/Guest: ${fmtMoney(overview.widgets.covers.avg_per_guest_cents)}`}
                  icon={UtensilsCrossed}
                  iconColor="text-[#0d223c]"
                  onClick={() => onNavigate("pos:tables")}
                />
                <SummaryCard
                  title="Kitchen KDS Speed"
                  value={`${overview.widgets.kitchen_speed.avg_prep_min} min`}
                  subtitle={`${overview.widgets.active_orders.preparing} prep · ${overview.widgets.active_orders.ready} ready · ${overview.widgets.active_orders.late} late`}
                  icon={ChefHat}
                  iconColor="text-blue-600"
                  onClick={() => onNavigate("pos:kds")}
                />
                <SummaryCard
                  title="Voids & Discounts"
                  value={fmtMoney(overview.widgets.voids_discounts.void_cents)}
                  subtitle={`${overview.widgets.voids_discounts.void_count} voids · Disc: ${fmtMoney(overview.widgets.voids_discounts.discount_cents)}`}
                  icon={AlertTriangle}
                  iconColor={overview.widgets.voids_discounts.is_anomaly ? "text-rose-600" : "text-amber-600"}
                  valueColor={overview.widgets.voids_discounts.is_anomaly ? "text-rose-700" : undefined}
                />
              </SummaryCardGrid>

              <div className="grid grid-cols-1 lg:grid-cols-3 gap-3">
                {/* Sales by Outlet */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2">
                  <h3 className="text-xs font-bold text-slate-800">Sales by Outlet &amp; Room Charge</h3>
                  <div className="space-y-1.5">
                    {(overview.widgets.today_sales.by_outlet ?? []).map((o: any) => (
                      <div key={o.outlet} className="flex items-center justify-between rounded-[3px] bg-[#F1F3F6] px-2.5 py-1.5 text-xs">
                        <span className="font-semibold text-slate-800">{o.outlet}</span>
                        <span className="font-bold tabular-nums text-slate-900">{fmtMoney(o.sales_cents)}</span>
                      </div>
                    ))}
                  </div>
                  <div className="rounded-[3px] bg-blue-50 border border-blue-200 px-2.5 py-1.5 text-[11px] font-semibold text-blue-900">
                    Posted to Guest Folios Today: {fmtMoney(overview.widgets.room_charges.today_cents)}
                  </div>
                </div>

                {/* Table Status & Reservations */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-800">Table Floor Status &amp; Reservations</h3>
                  <div className="grid grid-cols-3 gap-1.5 text-center text-xs">
                    <div className="rounded-[3px] bg-emerald-50 p-1.5"><div className="font-bold text-emerald-700">{overview.widgets.tables.available}</div><div className="text-[10px] text-slate-600">Free</div></div>
                    <div className="rounded-[3px] bg-sky-50 p-1.5"><div className="font-bold text-sky-700">{overview.widgets.tables.occupied}</div><div className="text-[10px] text-slate-600">Occupied</div></div>
                    <div className="rounded-[3px] bg-amber-50 p-1.5"><div className="font-bold text-amber-800">{overview.widgets.tables.bill_requested}</div><div className="text-[10px] text-slate-600">Bill Req</div></div>
                    <div className="rounded-[3px] bg-purple-50 p-1.5"><div className="font-bold text-purple-700">{overview.widgets.tables.reserved}</div><div className="text-[10px] text-slate-600">Reserved</div></div>
                    <div className="rounded-[3px] bg-slate-100 p-1.5"><div className="font-bold text-slate-700">{overview.widgets.tables.cleaning}</div><div className="text-[10px] text-slate-600">Cleaning</div></div>
                    <div className="rounded-[3px] bg-blue-50 p-1.5"><div className="font-bold text-blue-700">{overview.widgets.reservations.today_total}</div><div className="text-[10px] text-slate-600">Bookings</div></div>
                  </div>
                </div>

                {/* Top Selling & 86 Stock Alerts */}
                <div className="rounded-[3px] bg-white p-3.5 shadow-xs space-y-2">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-800">Top Sellers &amp; 86 Stock Alerts</h3>
                    <span className="rounded-[2px] bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-800">
                      {overview.widgets.stock_alerts.items_86} Item(s) 86&apos;d
                    </span>
                  </div>
                  <div className="space-y-1.5">
                    {(overview.widgets.top_items.best_selling ?? []).map((it: any) => (
                      <div key={it.id} className="flex items-center justify-between rounded-[3px] bg-[#F1F3F6] px-2.5 py-1 text-xs">
                        <span className="font-medium text-slate-800 truncate">{it.name}</span>
                        <span className="font-bold text-[#006a4e] tabular-nums whitespace-nowrap">{it.sold_today} sold</span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ===================== 2. FAST POS TERMINAL ===================== */}
          {section === "pos:terminal" && termData && (
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
              {/* Left 2 cols: Category Tabs + Menu Grid */}
              <div className="lg:col-span-2 rounded-[3px] bg-white p-3.5 shadow-xs space-y-3">
                <div className="flex flex-wrap items-center gap-1.5">
                  <button type="button" onClick={() => setCatFilter("all")} className={`h-7 rounded-[3px] px-2.5 text-xs font-semibold cursor-pointer ${catFilter === "all" ? "bg-[#0d223c] text-white" : "bg-[#F1F3F6] text-slate-700"}`}>
                    All Menu
                  </button>
                  {(termData.categories ?? []).map((c: any) => (
                    <button key={c.id} type="button" onClick={() => setCatFilter(c.id)} className={`h-7 rounded-[3px] px-2.5 text-xs font-semibold cursor-pointer ${catFilter === c.id ? "bg-[#0d223c] text-white" : "bg-[#F1F3F6] text-slate-700"}`}>
                      {c.name}
                    </button>
                  ))}
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                  {(termData.menu_items ?? [])
                    .filter((m: any) => catFilter === "all" || m.category_id === catFilter)
                    .map((item: any) => (
                      <button
                        key={item.id}
                        type="button"
                        disabled={item.is_86 || item.stock_qty <= 0}
                        onClick={() => addToCart(item)}
                        className={`text-left rounded-[3px] border p-2.5 transition-colors ${
                          item.is_86 || item.stock_qty <= 0
                            ? "border-rose-200 bg-rose-50/50 opacity-60 cursor-not-allowed"
                            : "border-slate-200 bg-white hover:border-[#006a4e] hover:bg-emerald-50/30 cursor-pointer"
                        }`}
                      >
                        <div className="flex items-start justify-between gap-1">
                          <span className="text-xs font-bold text-slate-900 leading-snug">{item.name}</span>
                          {item.is_86 && (
                            <span className="rounded-[2px] bg-rose-600 px-1.5 py-0.5 text-[9.5px] font-bold text-white">86</span>
                          )}
                        </div>
                        <div className="mt-1.5 flex items-center justify-between text-[11px]">
                          <span className="font-bold text-[#006a4e] tabular-nums">{fmtMoney(item.price_cents)}</span>
                          <span className="text-slate-500">
                            {item.is_alcohol ? "21+ · " : ""}Stock: {item.stock_qty}
                          </span>
                        </div>
                      </button>
                    ))}
                </div>
              </div>

              {/* Right col: Live Order Cart & KOT Dispatch */}
              <div className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-col justify-between space-y-3">
                <div className="space-y-2.5">
                  <h3 className="text-xs font-bold text-slate-900">Active POS Order Ticket</h3>
                  <div className="grid grid-cols-2 gap-1.5">
                    <select value={orderType} onChange={(e) => setOrderType(e.target.value as any)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs font-semibold focus:outline-none focus:ring-0">
                      <option value="dine_in">Dine-In Table</option>
                      <option value="room_service">Room Service</option>
                      <option value="bar_tab">Bar Tab</option>
                      <option value="takeaway">Takeaway</option>
                    </select>
                    {orderType === "dine_in" ? (
                      <select value={selectedTableId} onChange={(e) => setSelectedTableId(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                        {(termData.tables ?? []).map((t: any) => (
                          <option key={t.id} value={t.id}>
                            {t.table_no} ({t.outlet_name})
                          </option>
                        ))}
                      </select>
                    ) : orderType === "room_service" ? (
                      <input value={roomNumber} onChange={(e) => setRoomNumber(e.target.value)} placeholder="Room # (e.g. 301)" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    ) : (
                      <input value={guestName} onChange={(e) => setGuestName(e.target.value)} placeholder="Guest / Tab Name" className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    )}
                  </div>

                  {cartHasAlcohol && (
                    <label className="flex items-center gap-1.5 rounded-[3px] bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] font-semibold text-amber-900">
                      <input type="checkbox" checked={ageVerified} onChange={(e) => setAgeVerified(e.target.checked)} />
                      Guest Age Verified (21+ Alcohol Policy)
                    </label>
                  )}

                  <div className="divide-y divide-slate-100 max-h-56 overflow-y-auto">
                    {cart.length === 0 ? (
                      <p className="py-6 text-center text-xs text-slate-400">Tap menu items on the left to add to ticket.</p>
                    ) : (
                      cart.map((c) => (
                        <div key={c.menu_item_id} className="py-1.5 flex items-center justify-between text-xs">
                          <div className="truncate pr-2">
                            <span className="font-bold text-slate-900">{c.quantity}×</span> {c.name}
                          </div>
                          <div className="flex items-center gap-2 shrink-0">
                            <span className="font-semibold tabular-nums">{fmtMoney(c.price_cents * c.quantity)}</span>
                            <button type="button" onClick={() => removeFromCart(c.menu_item_id)} className="text-rose-500 hover:text-rose-700 cursor-pointer">
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </div>
                        </div>
                      ))
                    )}
                  </div>
                </div>

                <div className="border-t border-slate-200 pt-2.5 space-y-1.5 text-xs">
                  <div className="flex justify-between text-slate-600"><span>Subtotal</span><span className="tabular-nums">{fmtMoney(cartSubtotal)}</span></div>
                  <div className="flex justify-between text-slate-600"><span>Service Charge (10%)</span><span className="tabular-nums">{fmtMoney(cartSc)}</span></div>
                  <div className="flex justify-between text-slate-600"><span>VAT (15%)</span><span className="tabular-nums">{fmtMoney(cartVat)}</span></div>
                  <div className="flex justify-between text-sm font-bold text-slate-900 pt-1"><span>Grand Total</span><span className="tabular-nums text-[#006a4e]">{fmtMoney(cartTotal)}</span></div>
                  <button
                    type="button"
                    disabled={cart.length === 0}
                    onClick={() => void handleSendToKitchen()}
                    className="w-full h-9 mt-2 rounded-[3px] bg-[#006a4e] hover:bg-[#005740] disabled:opacity-40 text-xs font-bold text-white cursor-pointer"
                  >
                    Fire KOT to Kitchen Display
                  </button>
                </div>
              </div>
            </div>
          )}

          {/* ===================== 3. TABLE MAP & OPEN BILLS ===================== */}
          {section === "pos:tables" && termData && (
            <div className="space-y-3.5">
              {settlingOrder && (
                <form onSubmit={(e) => void handleSettleBill(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs border-l-4 border-[#006a4e] flex flex-wrap items-end gap-2">
                  <span className="text-xs font-bold text-slate-900 mr-2">
                    Settle {settlingOrder.order_no} ({fmtMoney(settlingOrder.total_cents)}):
                  </span>
                  <select value={payMethod} onChange={(e) => setPayMethod(e.target.value as any)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs font-semibold focus:outline-none focus:ring-0">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="room_charge">Post to Guest Room Folio</option>
                  </select>
                  {payMethod === "room_charge" && (
                    <input required value={payRoomNo} onChange={(e) => setPayRoomNo(e.target.value)} placeholder="Checked-In Room # *" className="w-36 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                  )}
                  <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">
                    Issue Sequential Bill &amp; Pay
                  </button>
                  <button type="button" onClick={() => setSettlingOrder(null)} className="h-8 rounded-[3px] border border-slate-300 px-2.5 text-xs text-slate-600 cursor-pointer">
                    Cancel
                  </button>
                </form>
              )}

              <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                {(termData.tables ?? []).map((t: any) => (
                  <div key={t.id} className="rounded-[3px] bg-white p-3 shadow-xs space-y-1.5">
                    <div className="flex items-center justify-between">
                      <span className="text-sm font-bold text-slate-900">{t.table_no}</span>
                      <span
                        className={`rounded-[2px] px-1.5 py-0.5 text-[9.5px] font-bold uppercase ${
                          t.status === "available"
                            ? "bg-emerald-50 text-emerald-700"
                            : t.status === "occupied"
                              ? "bg-sky-50 text-sky-700"
                              : t.status === "bill_requested"
                                ? "bg-amber-100 text-amber-800"
                                : "bg-slate-100 text-slate-600"
                        }`}
                      >
                        {t.status.replace("_", " ")}
                      </span>
                    </div>
                    <div className="text-[11px] text-slate-600">{t.outlet_name} · {t.capacity} seats</div>
                    <div className="text-[10.5px] text-slate-500">Waiter: {t.waiter_name}</div>
                  </div>
                ))}
              </div>

              <DataTable
                data={termData.orders ?? []}
                rowKey={(o: any) => String(o.id)}
                searchPlaceholder="Search order #, table, or room..."
                searchFilter={(o: any, q) => o.order_no.toLowerCase().includes(q) || (o.guest_name ?? "").toLowerCase().includes(q)}
                columns={[
                  { key: "no", header: "Order #", render: (o: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{o.order_no}</span> },
                  { key: "type", header: "Type", render: (o: any) => <span className="uppercase text-[10.5px] font-semibold whitespace-nowrap">{o.order_type.replace("_", " ")}</span> },
                  { key: "loc", header: "Table / Room", render: (o: any) => <span className="font-semibold whitespace-nowrap">{o.table_no ?? (o.room_number ? `Room #${o.room_number}` : o.guest_name)}</span> },
                  { key: "tot", header: "Total (incl. SC+VAT)", align: "right", render: (o: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(o.total_cents)}</span> },
                  { key: "status", header: "Status", align: "center", render: (o: any) => <span className={`rounded-[2px] px-2 py-0.5 text-[10px] font-bold uppercase ${o.status === "paid" ? "bg-emerald-50 text-emerald-700" : "bg-amber-50 text-amber-800"}`}>{o.status}</span> },
                  {
                    key: "act",
                    header: "Billing",
                    align: "center",
                    render: (o: any) =>
                      o.status !== "paid" ? (
                        <button type="button" onClick={() => { setSettlingOrder(o); setPayRoomNo(o.room_number ?? "301"); }} className="rounded-[2px] bg-[#006a4e] px-2.5 py-0.5 text-[10.5px] font-semibold text-white cursor-pointer">
                          Settle Bill
                        </button>
                      ) : (
                        <span className="text-[11px] text-emerald-700 font-semibold">Paid</span>
                      ),
                  },
                ]}
              />
            </div>
          )}

          {/* ===================== 4. KITCHEN DISPLAY SYSTEM (KDS) ===================== */}
          {section === "pos:kds" && kdsData && (
            <div className="space-y-3">
              <div className="flex flex-wrap gap-1.5">
                {["all", "grill", "cold", "pastry", "bar"].map((st) => (
                  <button key={st} type="button" onClick={() => setStationFilter(st)} className={`h-8 rounded-[3px] px-3 text-xs font-semibold uppercase cursor-pointer ${stationFilter === st ? "bg-[#0d223c] text-white" : "bg-white text-slate-700 shadow-xs"}`}>
                    {st === "all" ? "All Stations" : `${st} Station`}
                  </button>
                ))}
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                {(kdsData.tickets ?? [])
                  .filter((t: any) => stationFilter === "all" || t.station === stationFilter)
                  .map((tk: any) => {
                    const isLate = tk.elapsed_minutes >= 15;
                    return (
                      <div key={tk.id} className={`rounded-[3px] bg-white p-3.5 shadow-xs space-y-2 border-l-4 ${isLate ? "border-rose-600" : tk.kds_status === "ready" ? "border-[#006a4e]" : "border-blue-600"}`}>
                        <div className="flex items-center justify-between text-xs">
                          <span className="font-mono font-bold text-[#0d223c]">
                            {tk.order_no} · {tk.table_no ?? `Room #${tk.room_number}`}
                          </span>
                          <span className={`font-bold tabular-nums ${isLate ? "text-rose-600" : "text-slate-600"}`}>
                            {tk.elapsed_minutes}m
                          </span>
                        </div>
                        <div className="text-sm font-bold text-slate-900">
                          {tk.quantity}× {tk.item_name}
                        </div>
                        <div className="text-[11px] text-slate-600">
                          Station: <strong className="uppercase">{tk.station}</strong>
                          {tk.modifiers && ` · Mod: ${tk.modifiers}`}
                        </div>
                        <div className="flex gap-1.5 pt-1">
                          {tk.kds_status === "new" && (
                            <button type="button" onClick={() => void handleKdsAdvance(tk.id, "preparing")} className="h-7 rounded-[3px] bg-blue-600 px-3 text-[11px] font-semibold text-white cursor-pointer">
                              Start Prep
                            </button>
                          )}
                          {tk.kds_status === "preparing" && (
                            <button type="button" onClick={() => void handleKdsAdvance(tk.id, "ready")} className="h-7 rounded-[3px] bg-[#006a4e] px-3 text-[11px] font-semibold text-white cursor-pointer">
                              Mark Ready (Pass)
                            </button>
                          )}
                          {tk.kds_status === "ready" && (
                            <button type="button" onClick={() => void handleKdsAdvance(tk.id, "served")} className="h-7 rounded-[3px] bg-[#0d223c] px-3 text-[11px] font-semibold text-white cursor-pointer">
                              Served
                            </button>
                          )}
                        </div>
                      </div>
                    );
                  })}
              </div>
            </div>
          )}

          {/* ===================== 5. MENU ENGINEERING, RECIPES & WASTAGE ===================== */}
          {section === "pos:menu" && menuData && (
            <div className="space-y-3.5">
              <DataTable
                data={menuData.menu_items ?? []}
                rowKey={(m: any) => String(m.id)}
                searchPlaceholder="Search menu item, SKU, or station..."
                searchFilter={(m: any, q) => m.name.toLowerCase().includes(q) || m.sku.toLowerCase().includes(q)}
                columns={[
                  { key: "sku", header: "SKU", render: (m: any) => <span className="font-mono font-bold text-[#0d223c]">{m.sku}</span> },
                  { key: "name", header: "Menu Item", render: (m: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{m.name}</span> },
                  { key: "price", header: "Price", align: "right", render: (m: any) => <span className="tabular-nums whitespace-nowrap">{fmtMoney(m.price_cents)}</span> },
                  { key: "fc", header: "Food Cost %", align: "right", render: (m: any) => <span className={`font-bold tabular-nums ${m.food_cost_pct > 32 ? "text-rose-600" : "text-emerald-700"}`}>{m.food_cost_pct}%</span> },
                  { key: "eng", header: "Matrix", align: "center", render: (m: any) => <span className="uppercase text-[10px] font-bold rounded-[2px] bg-blue-50 text-blue-800 px-2 py-0.5">{m.engineering_class}</span> },
                  { key: "stk", header: "Stock", align: "right", render: (m: any) => <span className="tabular-nums font-semibold">{m.stock_qty}</span> },
                  {
                    key: "act",
                    header: "86 Control",
                    align: "center",
                    render: (m: any) => (
                      <button type="button" onClick={() => void handleToggle86(m.id)} className={`rounded-[2px] px-2 py-0.5 text-[10.5px] font-bold cursor-pointer ${m.is_86 ? "bg-rose-600 text-white" : "border border-slate-300 bg-white text-slate-700"}`}>
                        {m.is_86 ? "86'd (Restore)" : "Mark 86"}
                      </button>
                    ),
                  },
                ]}
              />

              <form onSubmit={(e) => void handleLogWastage(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2">
                <span className="text-xs font-bold text-slate-900 mr-2">Log Kitchen Wastage:</span>
                <input required value={wasteItem} onChange={(e) => setWasteItem(e.target.value)} placeholder="Ingredient / Dish *" className="w-44 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <input required type="number" step="0.5" min="0.5" value={wasteQty} onChange={(e) => setWasteQty(e.target.value)} className="w-20 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <select value={wasteReason} onChange={(e) => setWasteReason(e.target.value as any)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                  <option value="wrong_order">Wrong Order</option>
                  <option value="spoiled">Spoiled</option>
                  <option value="guest_return">Guest Return</option>
                  <option value="expired">Expired</option>
                </select>
                <input required type="number" min="100" value={wasteCostBdt} onChange={(e) => setWasteCostBdt(e.target.value)} placeholder="Cost (BDT)" className="w-28 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <button type="submit" className="h-8 rounded-[3px] bg-rose-600 px-3 text-xs font-semibold text-white cursor-pointer">
                  Record Wastage
                </button>
              </form>
            </div>
          )}

          {/* ===================== 6. TABLE RESERVATIONS & BAR TABS ===================== */}
          {section === "pos:reservations" && resBarData && (
            <div className="space-y-3.5">
              <form onSubmit={(e) => void handleCreateTableRes(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-end gap-2">
                <span className="text-xs font-bold text-slate-900 mr-2">New Table Reservation:</span>
                <input required value={trName} onChange={(e) => setTrName(e.target.value)} placeholder="Guest Name *" className="w-40 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <input required value={trPhone} onChange={(e) => setTrPhone(e.target.value)} placeholder="Phone *" className="w-36 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <input required type="number" min="1" max="20" value={trParty} onChange={(e) => setTrParty(e.target.value)} className="w-16 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                <select value={trOutlet} onChange={(e) => setTrOutlet(e.target.value)} className="h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0">
                  <option value="The Grand Buffet">The Grand Buffet</option>
                  <option value="Sky Lounge Bar">Sky Lounge Bar</option>
                  <option value="Aurelia Café">Aurelia Café</option>
                </select>
                <button type="submit" className="h-8 rounded-[3px] bg-[#006a4e] px-3 text-xs font-semibold text-white cursor-pointer">
                  Confirm Table
                </button>
              </form>

              <DataTable
                data={resBarData.reservations ?? []}
                rowKey={(r: any) => String(r.id)}
                searchPlaceholder="Search table reservation..."
                searchFilter={(r: any, q) => r.guest_name.toLowerCase().includes(q)}
                columns={[
                  { key: "guest", header: "Guest", render: (r: any) => <span className="font-semibold text-slate-900 whitespace-nowrap">{r.guest_name}</span> },
                  { key: "outlet", header: "Outlet", render: (r: any) => <span className="whitespace-nowrap">{r.outlet_name}</span> },
                  { key: "party", header: "Party", align: "right", render: (r: any) => <span className="tabular-nums">{r.party_size} pax</span> },
                  { key: "table", header: "Table", render: (r: any) => <span className="font-semibold">{r.table_no ?? "TBA"}</span> },
                  { key: "vip", header: "Hotel Guest", align: "center", render: (r: any) => <span className="text-[10.5px] font-bold">{r.is_hotel_guest ? "IN-HOUSE VIP" : "External"}</span> },
                  { key: "status", header: "Status", align: "center", render: (r: any) => <span className="uppercase text-[10px] font-bold">{r.status}</span> },
                ]}
              />
            </div>
          )}

          {/* ===================== 7. X-REPORT / Z-REPORT SHIFTS ===================== */}
          {section === "pos:shifts" && shiftData && (
            <div className="space-y-3.5">
              {shiftData.active_shift && (
                <form onSubmit={(e) => void handleCloseZReport(e)} className="rounded-[3px] bg-white p-3.5 shadow-xs flex flex-wrap items-center justify-between gap-2">
                  <div className="text-xs">
                    <span className="font-bold text-slate-900">Active X-Report Shift ({shiftData.active_shift.cashier_name}):</span>{" "}
                    Cash <strong>{fmtMoney(shiftData.active_shift.cash_cents)}</strong> · Card <strong>{fmtMoney(shiftData.active_shift.card_cents)}</strong> · MFS <strong>{fmtMoney(shiftData.active_shift.mfs_cents)}</strong> · Room Chg <strong>{fmtMoney(shiftData.active_shift.room_charge_cents)}</strong>
                  </div>
                  <div className="flex items-center gap-2">
                    <input required type="number" min="0" value={zCountBdt} onChange={(e) => setZCountBdt(e.target.value)} placeholder="Counted Cash (BDT) *" className="w-40 h-8 rounded-[3px] border border-slate-300 bg-transparent px-2 text-xs focus:outline-none focus:ring-0" />
                    <button type="submit" className="h-8 rounded-[3px] bg-rose-600 px-3 text-xs font-semibold text-white cursor-pointer">
                      Close Z-Report
                    </button>
                  </div>
                </form>
              )}

              <DataTable
                data={shiftData.recent_bills ?? []}
                rowKey={(b: any) => String(b.id)}
                searchPlaceholder="Search sequential bill #..."
                searchFilter={(b: any, q) => b.bill_no.toLowerCase().includes(q)}
                columns={[
                  { key: "no", header: "Bill # (Immutable)", render: (b: any) => <span className="font-mono font-bold text-[#0d223c] whitespace-nowrap">{b.bill_no}</span> },
                  { key: "method", header: "Payment Method", render: (b: any) => <span className="uppercase text-[10.5px] font-bold">{b.payment_method.replace("_", " ")}</span> },
                  { key: "room", header: "Room", render: (b: any) => <span>{b.room_number ? `#${b.room_number}` : "—"}</span> },
                  { key: "tot", header: "Total", align: "right", render: (b: any) => <span className="font-bold tabular-nums whitespace-nowrap">{fmtMoney(b.total_cents)}</span> },
                  { key: "cashier", header: "Cashier", render: (b: any) => <span className="whitespace-nowrap">{b.cashier_name}</span> },
                  { key: "status", header: "Status", align: "center", render: (b: any) => <span className="uppercase text-[10px] font-bold text-emerald-700">{b.status}</span> },
                ]}
              />
            </div>
          )}
        </>
      )}
    </div>
  );
}

