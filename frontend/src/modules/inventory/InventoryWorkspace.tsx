"use client";

import React, { useCallback, useEffect, useState } from "react";
import {
  AlertTriangle,
  ArrowRightLeft,
  Boxes,
  CheckCircle2,
  ClipboardList,
  Clock,
  DollarSign,
  FileCheck2,
  Package,
  PackageCheck,
  Plus,
  ShoppingCart,
  Trash2,
  TrendingUp,
  Truck,
} from "lucide-react";
import { DataTable } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import { Button } from "@/components/ui/button";
import { apiRequest } from "@/services/auth.service";

export type InventorySection =
  | "inv:overview"
  | "inv:items"
  | "inv:stock"
  | "inv:requisitions"
  | "inv:rfq-po"
  | "inv:grn"
  | "inv:issue-transfer"
  | "inv:counts-wastage"
  | "inv:suppliers"
  | "inv:analytics";

interface InventoryWorkspaceProps {
  section: InventorySection;
  onNavigate: (tab: InventorySection) => void;
}

function fmtMoney(cents: number | null | undefined, currency = "BDT"): string {
  if (cents === null || cents === undefined) return `${currency} 0`;
  return `${currency} ${(cents / 100).toLocaleString("en-US", { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

export function InventoryWorkspace({ section, onNavigate }: InventoryWorkspaceProps) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);

  const [overview, setOverview] = useState<Record<string, any> | null>(null);
  const [itemsData, setItemsData] = useState<Record<string, any> | null>(null);
  const [stockData, setStockData] = useState<Record<string, any> | null>(null);
  const [reqData, setReqData] = useState<Record<string, any> | null>(null);
  const [rfqPoData, setRfqPoData] = useState<Record<string, any> | null>(null);
  const [grnData, setGrnData] = useState<Record<string, any> | null>(null);
  const [issueData, setIssueData] = useState<Record<string, any> | null>(null);
  const [countsData, setCountsData] = useState<Record<string, any> | null>(null);
  const [suppliersData, setSuppliersData] = useState<Record<string, any> | null>(null);
  const [analyticsData, setAnalyticsData] = useState<Record<string, any> | null>(null);

  // FEFO Issue form state
  const [issueStoreId, setIssueStoreId] = useState("");
  const [issueItemId, setIssueItemId] = useState("");
  const [issueQty, setIssueQty] = useState("2");
  const [issueDept, setIssueDept] = useState("F&B Kitchen");

  const showNotice = (msg: string) => {
    setNotice(msg);
    setTimeout(() => setNotice(null), 3500);
  };

  const loadSection = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      if (section === "inv:overview") {
        setOverview(await apiRequest("/api/v1/inventory/overview"));
      } else if (section === "inv:items") {
        setItemsData(await apiRequest("/api/v1/inventory/items"));
      } else if (section === "inv:stock") {
        setStockData(await apiRequest("/api/v1/inventory/stock"));
      } else if (section === "inv:requisitions") {
        setReqData(await apiRequest("/api/v1/inventory/requisitions"));
      } else if (section === "inv:rfq-po") {
        setRfqPoData(await apiRequest("/api/v1/inventory/rfq-po"));
      } else if (section === "inv:grn") {
        setGrnData(await apiRequest("/api/v1/inventory/grn"));
      } else if (section === "inv:issue-transfer") {
        const res = await apiRequest<Record<string, any>>("/api/v1/inventory/issue-transfer");
        setIssueData(res);
        if (res.stores?.length) setIssueStoreId((p) => p || String(res.stores[0].id));
        if (res.items?.length) setIssueItemId((p) => p || String(res.items[0].id));
      } else if (section === "inv:counts-wastage") {
        setCountsData(await apiRequest("/api/v1/inventory/counts-wastage"));
      } else if (section === "inv:suppliers") {
        setSuppliersData(await apiRequest("/api/v1/inventory/suppliers"));
      } else if (section === "inv:analytics") {
        setAnalyticsData(await apiRequest("/api/v1/inventory/analytics"));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Failed to load inventory data");
    } finally {
      setLoading(false);
    }
  }, [section]);

  useEffect(() => {
    void loadSection();
  }, [loadSection]);

  async function handleApproveReq(id: number) {
    setError(null);
    try {
      setReqData(await apiRequest(`/api/v1/inventory/requisitions/${id}/approve`, { method: "POST" }));
      showNotice("Requisition approved.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Approval failed");
    }
  }

  async function handleApprovePo(id: number) {
    setError(null);
    try {
      setRfqPoData(await apiRequest(`/api/v1/inventory/po/${id}/approve`, { method: "POST" }));
      showNotice("Purchase Order approved.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "PO approval failed");
    }
  }

  async function handleReceivePo(poId: number) {
    setError(null);
    try {
      setGrnData(await apiRequest(`/api/v1/inventory/grn/receive-po/${poId}`, { method: "POST" }));
      showNotice("GRN recorded, stock ledger updated, and Finance AP 3-way match synced.");
    } catch (err) {
      setError(err instanceof Error ? err.message : "GRN failed");
    }
  }

  async function handleFefoIssue(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    try {
      setIssueData(
        await apiRequest("/api/v1/inventory/issue-fefo", {
          method: "POST",
          body: JSON.stringify({
            store_id: Number(issueStoreId),
            item_id: Number(issueItemId),
            qty: Number(issueQty),
            department: issueDept,
            reason: "Department requisition issue",
          }),
        }),
      );
      showNotice("Stock issued via FEFO (earliest non-expired batch first).");
    } catch (err) {
      setError(err instanceof Error ? err.message : "Issue blocked");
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

      {/* 1. OVERVIEW (All 10 Inventory & Procurement Widgets) */}
      {!loading && section === "inv:overview" && overview && (
        <div className="space-y-4">
          <SummaryCardGrid>
            <SummaryCard
              title="Total Stock Valuation"
              value={fmtMoney(overview.stock_value_cents)}
              subtitle="FIFO & Weighted Average across stores"
              icon={DollarSign}
            />
            <SummaryCard
              title="Low Stock / Par Alerts"
              value={`${overview.low_stock?.below_par_count ?? 0} Below Par`}
              subtitle={`${overview.low_stock?.out_of_stock_count ?? 0} out-of-stock items`}
              icon={AlertTriangle}
            />
            <SummaryCard
              title="Expiry Alerts (7 / 15 / 30d)"
              value={`${overview.expiry_alerts?.within_7d ?? 0} Critical (7d)`}
              subtitle={`15d: ${overview.expiry_alerts?.within_15d ?? 0} • 30d: ${overview.expiry_alerts?.within_30d ?? 0} • Expired: ${overview.expiry_alerts?.expired ?? 0}`}
              icon={Clock}
            />
            <SummaryCard
              title="Active POs & Requisitions"
              value={`${overview.purchase_orders?.active_count ?? 0} POs`}
              subtitle={`${overview.pending_requisitions_count ?? 0} pending reqs • ${overview.purchase_orders?.delayed_count ?? 0} delayed`}
              icon={ShoppingCart}
            />
          </SummaryCardGrid>

          <div className="grid gap-4 lg:grid-cols-3">
            {/* Widget: Low Stock Items */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Below Par Level Items
                </h3>
                <button type="button" onClick={() => onNavigate("inv:requisitions")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Requisitions &rarr;
                </button>
              </div>
              {(overview.low_stock?.items ?? []).map((item: any) => (
                <div key={`${item.store_id}-${item.item_id}`} className="flex items-center justify-between text-xs">
                  <span className="font-medium text-slate-800">{item.item_name}</span>
                  <span className="font-mono font-semibold text-rose-600">
                    {Number(item.qty_on_hand)} / {Number(item.par_level)} {item.issue_unit}
                  </span>
                </div>
              ))}
            </div>

            {/* Widget: Top Consumption */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <div className="flex items-center justify-between">
                <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Top Consumption by Department
                </h3>
                <button type="button" onClick={() => onNavigate("inv:issue-transfer")} className="text-xs font-semibold text-indigo-600 hover:underline">
                  Issue Stock &rarr;
                </button>
              </div>
              {(overview.top_consumption ?? []).map((row: any, idx: number) => (
                <div key={idx} className="flex items-center justify-between text-xs">
                  <span className="text-slate-700">{row.name} ({row.department})</span>
                  <span className="font-mono font-semibold text-slate-900">{Number(row.qty_used)}</span>
                </div>
              ))}
            </div>

            {/* Widget: Receiving, Wastage, Variance & Price Hike */}
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Receiving, Wastage &amp; Variance
              </h3>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Today&apos;s GRN Receiving</span>
                <span className="font-mono font-semibold">{overview.today_receiving?.count ?? 0} GRNs ({fmtMoney(overview.today_receiving?.value_cents)})</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Monthly Wastage &amp; Damage</span>
                <span className="font-mono font-semibold text-amber-700">{fmtMoney(overview.wastage_month_cents)}</span>
              </div>
              <div className="flex justify-between text-xs">
                <span className="text-slate-600">Pending Count Variance</span>
                <span className="font-mono font-semibold text-rose-600">{fmtMoney(overview.count_variance_cents)}</span>
              </div>
              {(overview.price_hike_alerts ?? []).map((a: any, i: number) => (
                <div key={i} className="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] text-amber-800">
                  Price hike: <strong>{a.item}</strong> ({a.change_pct}) — {a.supplier}
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* 2. ITEM MASTER */}
      {!loading && section === "inv:items" && itemsData && (
        <DataTable
          columns={[
            { key: "sku", header: "SKU", render: (r: any) => r.sku },
            { key: "name", header: "Item Name", render: (r: any) => r.name },
            { key: "category_name", header: "Category", render: (r: any) => r.category_name },
            { key: "unit", header: "Purchase → Issue", render: (r: any) => `1 ${r.purchase_unit} = ${Number(r.conversion_factor)} ${r.issue_unit}` },
            { key: "storage_type", header: "Storage", render: (r: any) => r.storage_type },
            { key: "par_level", header: "Min / Par", render: (r: any) => `${Number(r.min_level)} / ${Number(r.par_level)}` },
            { key: "abc_class", header: "ABC", render: (r: any) => r.abc_class },
            { key: "avg_cost_cents", header: "Avg Cost", render: (r: any) => fmtMoney(r.avg_cost_cents) },
          ]}
          data={(itemsData.items ?? []) as any[]}
          emptyTitle="No items configured."
        />
      )}

      {/* 3. STOCK OVERVIEW, BATCHES (FEFO) & LEDGER MOVEMENTS */}
      {!loading && section === "inv:stock" && stockData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">Store Stock Balances</h3>
          <DataTable
            columns={[
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "sku", header: "SKU", render: (r: any) => r.sku },
              { key: "item_name", header: "Item", render: (r: any) => r.item_name },
              { key: "qty_on_hand", header: "On Hand", render: (r: any) => `${Number(r.qty_on_hand)} ${r.issue_unit}` },
              { key: "par_level", header: "Par", render: (r: any) => `${Number(r.par_level)} ${r.issue_unit}` },
              { key: "total_value_cents", header: "Valuation", render: (r: any) => fmtMoney(r.total_value_cents) },
            ]}
            data={(stockData.balances ?? []) as any[]}
            emptyTitle="No stock balances."
          />

          <h3 className="text-sm font-semibold text-slate-900">Active Batches &amp; Expiry (FEFO Order)</h3>
          <DataTable
            columns={[
              { key: "batch_no", header: "Batch", render: (r: any) => r.batch_no },
              { key: "item_name", header: "Item", render: (r: any) => r.item_name },
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "qty_on_hand", header: "Batch Qty", render: (r: any) => Number(r.qty_on_hand) },
              { key: "expiry_date", header: "Expiry Date", render: (r: any) => r.expiry_date ?? "Non-perishable" },
              { key: "received_temp_c", header: "Temp (°C)", render: (r: any) => r.received_temp_c ?? "—" },
            ]}
            data={(stockData.batches ?? []) as any[]}
            emptyTitle="No active batches."
          />

          <h3 className="text-sm font-semibold text-slate-900">Immutable Stock Movements Ledger</h3>
          <DataTable
            columns={[
              { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
              { key: "reference_no", header: "Ref", render: (r: any) => r.reference_no },
              { key: "movement_type", header: "Type", render: (r: any) => r.movement_type },
              { key: "item_name", header: "Item", render: (r: any) => r.item_name },
              { key: "qty_delta", header: "Delta", render: (r: any) => (Number(r.qty_delta) > 0 ? `+${Number(r.qty_delta)}` : Number(r.qty_delta)) },
              { key: "balance_after", header: "Balance After", render: (r: any) => Number(r.balance_after) },
              { key: "reason", header: "Reason", render: (r: any) => r.reason ?? "—" },
            ]}
            data={(stockData.movements ?? []) as any[]}
            emptyTitle="No movements."
          />
        </div>
      )}

      {/* 4. PURCHASE REQUISITIONS */}
      {!loading && section === "inv:requisitions" && reqData && (
        <DataTable
          columns={[
            { key: "req_no", header: "Req No", render: (r: any) => r.req_no },
            { key: "department", header: "Department", render: (r: any) => r.department },
            { key: "store_name", header: "Store", render: (r: any) => r.store_name },
            { key: "source", header: "Source", render: (r: any) => r.source },
            { key: "needed_by", header: "Needed By", render: (r: any) => r.needed_by },
            { key: "estimated_total_cents", header: "Est. Total", render: (r: any) => fmtMoney(r.estimated_total_cents) },
            { key: "status", header: "Status", render: (r: any) => r.status },
            {
              key: "action",
              header: "Approval",
              render: (r: any) =>
                r.status === "submitted" ? (
                  <Button size="sm" onClick={() => void handleApproveReq(r.id)}>
                    Approve
                  </Button>
                ) : (
                  <span className="text-xs text-slate-500">{r.approved_by_name ?? "—"}</span>
                ),
            },
          ]}
          data={(reqData.requisitions ?? []) as any[]}
          emptyTitle="No requisitions."
        />
      )}

      {/* 5. RFQ & PURCHASE ORDERS */}
      {!loading && section === "inv:rfq-po" && rfqPoData && (
        <div className="space-y-4">
          <h3 className="text-sm font-semibold text-slate-900">RFQ Quotations</h3>
          <DataTable
            columns={[
              { key: "supplier_name", header: "Supplier", render: (r: any) => r.supplier_name },
              { key: "quoted_total_cents", header: "Quoted Total", render: (r: any) => fmtMoney(r.quoted_total_cents) },
              { key: "lead_time_days", header: "Lead Time", render: (r: any) => `${r.lead_time_days} days` },
              { key: "payment_terms", header: "Terms", render: (r: any) => r.payment_terms },
              { key: "selection_reason", header: "Evaluation", render: (r: any) => r.selection_reason ?? "—" },
            ]}
            data={(rfqPoData.quotes ?? []) as any[]}
            emptyTitle="No quotes."
          />

          <h3 className="text-sm font-semibold text-slate-900">Purchase Orders</h3>
          <DataTable
            columns={[
              { key: "po_no", header: "PO No", render: (r: any) => r.po_no },
              { key: "supplier_name", header: "Supplier", render: (r: any) => r.supplier_name },
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "spend_type", header: "Type", render: (r: any) => String(r.spend_type).toUpperCase() },
              { key: "total_cents", header: "Total", render: (r: any) => fmtMoney(r.total_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status },
              {
                key: "action",
                header: "Action",
                render: (r: any) =>
                  r.status === "pending_approval" ? (
                    <Button size="sm" onClick={() => void handleApprovePo(r.id)}>
                      Approve PO
                    </Button>
                  ) : null,
              },
            ]}
            data={(rfqPoData.purchase_orders ?? []) as any[]}
            emptyTitle="No purchase orders."
          />
        </div>
      )}

      {/* 6. GOODS RECEIVING (GRN) */}
      {!loading && section === "inv:grn" && grnData && (
        <div className="space-y-4">
          {(grnData.open_pos ?? []).length > 0 && (
            <div className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-2.5">
              <h3 className="text-sm font-semibold text-slate-900">Ready to Receive (Approved POs)</h3>
              {(grnData.open_pos ?? []).map((po: any) => (
                <div key={po.id} className="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                  <span>
                    <strong>{po.po_no}</strong> • Total {fmtMoney(po.total_cents)}
                  </span>
                  <Button size="sm" onClick={() => void handleReceivePo(po.id)}>
                    Receive &amp; Post GRN
                  </Button>
                </div>
              ))}
            </div>
          )}

          <DataTable
            columns={[
              { key: "grn_no", header: "GRN No", render: (r: any) => r.grn_no },
              { key: "supplier_name", header: "Supplier", render: (r: any) => r.supplier_name },
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "received_date", header: "Received Date", render: (r: any) => r.received_date },
              { key: "inspection_status", header: "QC", render: (r: any) => r.inspection_status },
              { key: "total_value_cents", header: "Value", render: (r: any) => fmtMoney(r.total_value_cents) },
            ]}
            data={(grnData.grns ?? []) as any[]}
            emptyTitle="No GRNs yet."
          />
        </div>
      )}

      {/* 7. FEFO ISSUE & TRANSFERS */}
      {!loading && section === "inv:issue-transfer" && issueData && (
        <div className="space-y-4">
          <form onSubmit={handleFefoIssue} className="rounded-[3px] border border-slate-200 bg-white p-4 space-y-3">
            <h3 className="text-sm font-semibold text-slate-900">Issue Stock to Department (FEFO Enforced)</h3>
            <div className="grid gap-3 sm:grid-cols-4">
              <select value={issueStoreId} onChange={(e) => setIssueStoreId(e.target.value)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                {(issueData.stores ?? []).map((s: any) => (
                  <option key={s.id} value={s.id}>{s.name}</option>
                ))}
              </select>
              <select value={issueItemId} onChange={(e) => setIssueItemId(e.target.value)} className="rounded-md border border-slate-300 px-2.5 py-2 text-xs">
                {(issueData.items ?? []).map((i: any) => (
                  <option key={i.id} value={i.id}>{i.sku} — {i.name}</option>
                ))}
              </select>
              <input type="number" step="0.1" min="0.1" value={issueQty} onChange={(e) => setIssueQty(e.target.value)} className="rounded-md border border-slate-300 px-3 py-2 text-xs font-mono" />
              <input type="text" value={issueDept} onChange={(e) => setIssueDept(e.target.value)} className="rounded-md border border-slate-300 px-3 py-2 text-xs" />
            </div>
            <Button type="submit" size="sm">
              <Plus className="mr-1 h-3.5 w-3.5" />
              Issue via FEFO
            </Button>
          </form>

          <DataTable
            columns={[
              { key: "issue_no", header: "Issue No", render: (r: any) => r.issue_no },
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "department", header: "Department", render: (r: any) => r.department },
              { key: "issue_date", header: "Date", render: (r: any) => r.issue_date },
              { key: "total_cost_cents", header: "Cost", render: (r: any) => fmtMoney(r.total_cost_cents) },
              { key: "issued_by_name", header: "Issued By", render: (r: any) => r.issued_by_name },
            ]}
            data={(issueData.issues ?? []) as any[]}
            emptyTitle="No store issues."
          />

          <DataTable
            columns={[
              { key: "transfer_no", header: "Transfer No", render: (r: any) => r.transfer_no },
              { key: "item_name", header: "Item", render: (r: any) => r.item_name },
              { key: "from_store", header: "From", render: (r: any) => r.from_store },
              { key: "to_store", header: "To", render: (r: any) => r.to_store },
              { key: "qty_sent", header: "Sent", render: (r: any) => Number(r.qty_sent) },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(issueData.transfers ?? []) as any[]}
            emptyTitle="No transfers."
          />
        </div>
      )}

      {/* 8. STOCK COUNTS & WASTAGE */}
      {!loading && section === "inv:counts-wastage" && countsData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "count_no", header: "Count No", render: (r: any) => r.count_no },
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "count_type", header: "Type", render: (r: any) => r.count_type },
              { key: "count_date", header: "Date", render: (r: any) => r.count_date },
              { key: "total_variance_cents", header: "Variance", render: (r: any) => fmtMoney(r.total_variance_cents) },
              { key: "status", header: "Status", render: (r: any) => r.status },
            ]}
            data={(countsData.counts ?? []) as any[]}
            emptyTitle="No stock counts."
          />
          <DataTable
            columns={[
              { key: "wastage_no", header: "Wastage No", render: (r: any) => r.wastage_no },
              { key: "item_name", header: "Item", render: (r: any) => r.item_name },
              { key: "reason_category", header: "Reason", render: (r: any) => r.reason_category },
              { key: "qty", header: "Qty", render: (r: any) => Number(r.qty) },
              { key: "cost_cents", header: "Cost", render: (r: any) => fmtMoney(r.cost_cents) },
              { key: "notes", header: "Notes", render: (r: any) => r.notes ?? "—" },
            ]}
            data={(countsData.wastage ?? []) as any[]}
            emptyTitle="No wastage records."
          />
        </div>
      )}

      {/* 9. SUPPLIERS */}
      {!loading && section === "inv:suppliers" && suppliersData && (
        <DataTable
          columns={[
            { key: "code", header: "Code", render: (r: any) => r.code },
            { key: "name", header: "Supplier Name", render: (r: any) => r.name },
            { key: "bin_no", header: "BIN", render: (r: any) => r.bin_no ?? "—" },
            { key: "tin_no", header: "TIN", render: (r: any) => r.tin_no ?? "—" },
            { key: "payment_terms_days", header: "Terms", render: (r: any) => `Net ${r.payment_terms_days} days` },
            { key: "status", header: "Status", render: (r: any) => r.status },
          ]}
          data={(suppliersData.suppliers ?? []) as any[]}
          emptyTitle="No suppliers."
        />
      )}

      {/* 10. ANALYTICS & AUDIT */}
      {!loading && section === "inv:analytics" && analyticsData && (
        <div className="space-y-4">
          <DataTable
            columns={[
              { key: "store_name", header: "Store", render: (r: any) => r.store_name },
              { key: "value_cents", header: "Total Stock Valuation", render: (r: any) => fmtMoney(Number(r.value_cents)) },
            ]}
            data={(analyticsData.valuation_by_store ?? []) as any[]}
            emptyTitle="No valuation data."
          />
          <DataTable
            columns={[
              { key: "created_at", header: "Timestamp", render: (r: any) => r.created_at },
              { key: "actor_name", header: "Actor", render: (r: any) => r.actor_name },
              { key: "action", header: "Action", render: (r: any) => r.action },
              { key: "entity_ref", header: "Ref", render: (r: any) => r.entity_ref ?? "—" },
              { key: "summary", header: "Summary", render: (r: any) => r.summary },
            ]}
            data={(analyticsData.audit_logs ?? []) as any[]}
            emptyTitle="No audit logs."
          />
        </div>
      )}
    </div>
  );
}

