"use client";

import { useState } from "react";
import { CheckCircle2, Layers, Settings2, Sparkles } from "lucide-react";
import { DataTable, type DataTableColumn } from "@/components/common/DataTable";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import type { PlatformModule } from "@/types/hotel.types";
import { ModuleIcon } from "./ModuleIcon";

interface ModuleWorkspaceViewProps {
  module: PlatformModule;
  hotelName: string;
  onManageModules: () => void;
}

interface SubFeatureRow {
  id: string;
  feature: string;
  module: string;
  endpoint: string;
  status: string;
}

export function ModuleWorkspaceView({
  module,
  hotelName,
  onManageModules,
}: ModuleWorkspaceViewProps) {
  const [activeSubFeature, setActiveSubFeature] = useState(
    module.features[0] ?? "Overview",
  );

  const rows: SubFeatureRow[] = module.features.map((feat, idx) => ({
    id: `${module.key}-${idx}`,
    feature: feat,
    module: module.name,
    endpoint: `/api/v1/${module.key}/${feat.toLowerCase().replace(/[^a-z0-9]+/g, "-")}`,
    status: "Ready to Configure",
  }));

  const columns: DataTableColumn<SubFeatureRow>[] = [
    {
      key: "feature",
      header: "Sub-Feature",
      sortable: true,
      sortValue: (r) => r.feature,
      render: (r) => <span className="font-semibold text-slate-900">{r.feature}</span>,
    },
    {
      key: "module",
      header: "Module",
      render: (r) => <span className="text-slate-600">{r.module}</span>,
    },
    {
      key: "endpoint",
      header: "Tenant-Gated API Route",
      render: (r) => (
        <code className="font-mono text-[11px] text-[#006a4e]">{r.endpoint}</code>
      ),
    },
    {
      key: "status",
      header: "Status",
      align: "center",
      render: (r) => (
        <span className="inline-flex items-center rounded-[3px] bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase text-emerald-700">
          {r.status}
        </span>
      ),
    },
  ];

  return (
    <div className="space-y-3.5">
      <SummaryCardGrid columns={4}>
        <SummaryCard
          title="Module Number"
          value={`#${String(module.number).padStart(2, "0")}`}
          subtitle={module.category}
          icon={<ModuleIcon name={module.icon} className="w-3.5 h-3.5 text-[#006a4e]" />}
        />
        <SummaryCard
          title="Sub-Features"
          value={module.features.length}
          subtitle={`Active in ${hotelName}`}
          icon={Layers}
          iconColor="text-blue-600"
        />
        <SummaryCard
          title="Access Guard"
          value="Tenant Isolated"
          subtitle={`middleware: module:${module.key}`}
          icon={CheckCircle2}
          iconColor="text-[#006a4e]"
          valueColor="text-[#006a4e]"
        />
        <SummaryCard
          title="Plan Tier"
          value={module.tier.toUpperCase()}
          subtitle="Manage in Module Center"
          icon={Sparkles}
          iconColor="text-amber-600"
          onClick={onManageModules}
        />
      </SummaryCardGrid>

      {/* Sub-feature Tabs */}
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex flex-wrap gap-1.5">
          {module.features.map((feat) => (
            <button
              key={feat}
              type="button"
              onClick={() => setActiveSubFeature(feat)}
              className={`rounded-[3px] px-2.5 py-1 text-[11px] font-semibold cursor-pointer transition-colors ${
                activeSubFeature === feat
                  ? "bg-[#006a4e] text-white"
                  : "bg-white text-slate-600 shadow-xs hover:bg-slate-50"
              }`}
            >
              {feat}
            </button>
          ))}
        </div>

        <button
          type="button"
          onClick={onManageModules}
          className="h-7 px-2.5 rounded-[3px] bg-white shadow-xs text-[11px] font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 cursor-pointer"
        >
          <Settings2 className="w-3.5 h-3.5" />
          Manage Modules
        </button>
      </div>

      <DataTable
        data={rows}
        columns={columns}
        rowKey={(r) => r.id}
        searchPlaceholder={`Search ${module.name} features...`}
        searchFilter={(r, q) =>
          r.feature.toLowerCase().includes(q) || r.endpoint.toLowerCase().includes(q)
        }
        defaultPageSize={8}
      />
    </div>
  );
}

