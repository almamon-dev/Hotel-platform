"use client";

import { BedDouble, Layers, Users } from "lucide-react";
import type { Room } from "@/types/hotel.types";
import { formatMoney } from "@/services/pricing.service";

interface HmsRoomCardProps {
  room: Room;
  currency: string;
  onStatusChange: (roomId: number, status: Room["status"]) => void;
}

const STATUS_META: Record<
  Room["status"],
  {
    label: string;
    pill: string;
    dot: string;
  }
> = {
  available: {
    label: "Available",
    pill: "bg-emerald-50 text-emerald-700",
    dot: "bg-emerald-500",
  },
  occupied: {
    label: "Occupied",
    pill: "bg-[#0d223c]/10 text-[#0d223c]",
    dot: "bg-[#0d223c]",
  },
  cleaning: {
    label: "Housekeeping",
    pill: "bg-amber-50 text-amber-700",
    dot: "bg-amber-500",
  },
  maintenance: {
    label: "Maintenance",
    pill: "bg-rose-50 text-rose-700",
    dot: "bg-rose-500",
  },
};

export function HmsRoomCard({ room, currency, onStatusChange }: HmsRoomCardProps) {
  const meta = STATUS_META[room.status];

  return (
    <div className="rounded-[3px] bg-white p-3.5 shadow-xs transition-shadow hover:shadow-sm">
      <div className="flex items-start justify-between gap-2">
        <div>
          <div className="flex items-center gap-1.5">
            <BedDouble className="h-3.5 w-3.5 text-[#006a4e]" />
            <span className="text-sm font-bold text-slate-900">
              Room {room.room_number}
            </span>
          </div>
          <p className="mt-0.5 text-xs font-medium text-slate-500">{room.type}</p>
        </div>

        <span
          className={`inline-flex items-center gap-1.5 rounded-[3px] px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider ${meta.pill}`}
        >
          <span className={`h-1.5 w-1.5 rounded-full ${meta.dot}`} />
          {meta.label}
        </span>
      </div>

      <div className="mt-2.5 flex items-center gap-4 text-[11px] text-slate-500">
        <span className="inline-flex items-center gap-1">
          <Layers className="h-3 w-3" />
          Floor {room.floor}
        </span>
        <span className="inline-flex items-center gap-1">
          <Users className="h-3 w-3" />
          Max {room.capacity}
        </span>
      </div>

      <div className="mt-3 flex items-center justify-between pt-2">
        <div>
          <span className="text-sm font-extrabold tabular-nums text-slate-900">
            {formatMoney(room.base_rate_cents, currency)}
          </span>
          <span className="text-[11px] text-slate-500"> / night</span>
        </div>

        <select
          aria-label={`Change status for room ${room.room_number}`}
          value={room.status}
          onChange={(e) => onStatusChange(room.id, e.target.value as Room["status"])}
          className="h-7 rounded-[3px] border-0 bg-slate-100 px-2 text-[11px] font-semibold text-slate-700 outline-none cursor-pointer"
        >
          <option value="available">Available</option>
          <option value="occupied">Occupied</option>
          <option value="cleaning">Cleaning</option>
          <option value="maintenance">Maintenance</option>
        </select>
      </div>
    </div>
  );
}
