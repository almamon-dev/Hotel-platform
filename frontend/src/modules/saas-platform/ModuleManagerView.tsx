"use client";

import { useMemo, useState } from "react";
import {
  ArrowRight,
  Blocks,
  CheckCircle2,
  Layers,
  Loader2,
  Lock,
  Power,
  Search,
} from "lucide-react";
import { SummaryCard, SummaryCardGrid } from "@/components/common/SummaryCard";
import type { PlatformModule } from "@/types/hotel.types";
import { ModuleIcon } from "./ModuleIcon";

interface ModuleManagerViewProps {
  modules: PlatformModule[];
  hotelPlan: string;
  togglingKey: string | null;
  onToggleModule: (moduleKey: string, enabled: boolean) => Promise<void>;
  onOpenModule: (moduleKey: string) => void;
}

const TIER_BADGE: Record<PlatformModule["tier"], string> = {
  core: "bg-emerald-50 text-emerald-700",
  pro: "bg-sky-50 text-sky-700",
  enterprise: "bg-amber-50 text-amber-700",
};

export function ModuleManagerView({
  modules,
  hotelPlan,
  togglingKey,
  onToggleModule,
  onOpenModule,
}: ModuleManagerViewProps) {
  const [category, setCategory] = useState("All");
  const [query, setQuery] = useState("");

  const categories = useMemo(() => {
    const unique = Array.from(new Set(modules.map((m) => m.category)));
    return ["All", ...unique];
  }, [modules]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return modules.filter((m) => {
      const catOk = category === "All" || m.category === category;
      const qOk =
        !q ||
        m.name.toLowerCase().includes(q) ||
        m.category.toLowerCase().includes(q) ||
        m.features.some((f) => f.toLowerCase().includes(q));
      return catOk && qOk;
    });
  }, [modules, category, query]);

  const enabledCount = modules.filter((m) => m.enabled).length;
  const disabledCount = modules.length - enabledCount;

  return (
    <div className="space-y-3.5">
      <SummaryCardGrid columns={4}>
        <SummaryCard
          title="Total ERP Modules"
          value={modules.length}
          subtitle="Complete 26-module hospitality suite"
          icon={Blocks}
          iconColor="text-[#0d223c]"
        />
        <SummaryCard
          title="Active Modules"
          value={enabledCount}
          subtitle="Enabled in your hotel sidebar & API"
          icon={CheckCircle2}
          iconColor="text-[#006a4e]"
          valueColor="text-[#006a4e]"
        />
        <SummaryCard
          title="Available Add-ons"
          value={disabledCount}
          subtitle="Click toggle to activate anytime"
          icon={Power}
          iconColor="text-blue-600"
        />
        <SummaryCard
          title="Subscription Plan"
          value={hotelPlan.toUpperCase()}
          subtitle="Tenant-scoped modular access"
          icon={Layers}
          iconColor="text-amber-600"
        />
      </SummaryCardGrid>

      {/* Filter & Search Bar directly on #F1F3F6 */}
      <div className="flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
        <div className="flex flex-wrap gap-1.5">
          {categories.map((cat) => (
            <button
              key={cat}
              type="button"
              onClick={() => setCategory(cat)}
              className={`rounded-[3px] px-2.5 py-1 text-[11px] font-semibold cursor-pointer transition-colors ${
                category === cat
                  ? "bg-[#006a4e] text-white"
                  : "bg-white text-slate-600 shadow-xs hover:bg-slate-50"
              }`}
            >
              {cat}
            </button>
          ))}
        </div>

        <div className="relative w-full lg:w-64">
          <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            type="text"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Search 26 modules or features..."
            className="w-full h-8 bg-white border border-slate-300 rounded-[3px] pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none"
          />
        </div>
      </div>

      {/* Borderless White Module Cards directly on #F1F3F6 */}
      <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5">
        {filtered.map((mod) => {
          const isLocked = mod.key === "pms" || mod.key === "saas-platform";
          const isBusy = togglingKey === mod.key;

          return (
            <div
              key={mod.key}
              className="rounded-[3px] bg-white p-3.5 shadow-xs transition-shadow hover:shadow-sm flex flex-col justify-between gap-3"
            >
              <div>
                <div className="flex items-start justify-between gap-2">
                  <div className="flex items-center gap-2.5 min-w-0">
                    <span
                      className={`w-8 h-8 rounded-[3px] flex items-center justify-center shrink-0 ${
                        mod.enabled
                          ? "bg-[#006a4e]/10 text-[#006a4e]"
                          : "bg-slate-100 text-slate-500"
                      }`}
                    >
                      <ModuleIcon name={mod.icon} className="w-4 h-4" />
                    </span>
                    <div className="min-w-0">
                      <div className="flex items-center gap-1.5">
                        <span className="text-[10px] font-mono font-bold text-slate-400">
                          #{String(mod.number).padStart(2, "0")}
                        </span>
                        <h3 className="text-xs font-bold text-slate-900 truncate">
                          {mod.name}
                        </h3>
                      </div>
                      <p className="text-[10.5px] text-slate-500 truncate">
                        {mod.category}
                      </p>
                    </div>
                  </div>

                  <span
                    className={`rounded-[3px] px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider shrink-0 ${TIER_BADGE[mod.tier]}`}
                  >
                    {mod.tier}
                  </span>
                </div>

                {/* Feature Chips */}
                <div className="mt-2.5 flex flex-wrap gap-1">
                  {mod.features.map((feat) => (
                    <span
                      key={feat}
                      className="rounded-[2px] bg-[#F1F3F6] px-1.5 py-0.5 text-[10px] font-medium text-slate-600"
                    >
                      {feat}
                    </span>
                  ))}
                </div>
              </div>

              <div className="flex items-center justify-between pt-2">
                {mod.enabled ? (
                  <button
                    type="button"
                    onClick={() => onOpenModule(mod.key)}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-[#006a4e] hover:underline cursor-pointer"
                  >
                    <span>Open Workspace</span>
                    <ArrowRight className="w-3 h-3" />
                  </button>
                ) : (
                  <span className="text-[11px] text-slate-400">Disabled</span>
                )}

                {isLocked ? (
                  <span className="inline-flex items-center gap-1 text-[10.5px] font-semibold text-slate-500">
                    <Lock className="w-3 h-3" />
                    Core
                  </span>
                ) : (
                  <button
                    type="button"
                    disabled={isBusy}
                    onClick={() => void onToggleModule(mod.key, !mod.enabled)}
                    className={`h-7 px-2.5 rounded-[3px] text-[11px] font-semibold inline-flex items-center gap-1.5 cursor-pointer transition-colors disabled:opacity-50 ${
                      mod.enabled
                        ? "bg-slate-100 text-slate-700 hover:bg-rose-50 hover:text-rose-700"
                        : "bg-[#006a4e] text-white hover:bg-[#005740]"
                    }`}
                  >
                    {isBusy && <Loader2 className="w-3 h-3 animate-spin" />}
                    {mod.enabled ? "Disable" : "Enable"}
                  </button>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}

