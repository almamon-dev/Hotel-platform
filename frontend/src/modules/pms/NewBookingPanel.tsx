"use client";

import { useState, type FormEvent } from "react";
import { Loader2, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { apiRequest } from "@/services/auth.service";
import type { Room } from "@/types/hotel.types";

interface NewBookingPanelProps {
  rooms: Room[];
  onClose: () => void;
  onCreated: () => Promise<void>;
  onError: (msg: string) => void;
}

export function NewBookingPanel({
  rooms,
  onClose,
  onCreated,
  onError,
}: NewBookingPanelProps) {
  const defaultRoom =
    rooms.find((r) => r.status === "available") ?? rooms[0];

  const [roomId, setRoomId] = useState(defaultRoom ? String(defaultRoom.id) : "");
  const [guestName, setGuestName] = useState("");
  const [guestEmail, setGuestEmail] = useState("");
  const [checkIn, setCheckIn] = useState(() => new Date().toISOString().slice(0, 10));
  const [checkOut, setCheckOut] = useState(() => {
    const d = new Date();
    d.setDate(d.getDate() + 2);
    return d.toISOString().slice(0, 10);
  });
  const [saving, setSaving] = useState(false);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setSaving(true);
    try {
      await apiRequest("/api/v1/bookings", {
        method: "POST",
        body: JSON.stringify({
          room_id: Number(roomId),
          guest_name: guestName.trim(),
          guest_email: guestEmail.trim() || undefined,
          check_in: checkIn,
          check_out: checkOut,
          status: "checked_in",
        }),
      });
      await onCreated();
      onClose();
    } catch (err) {
      onError(err instanceof Error ? err.message : "Failed to create booking");
    } finally {
      setSaving(false);
    }
  }

  return (
    <form
      onSubmit={handleSubmit}
      className="rounded-[4px] border border-[#e4e8f0] bg-white p-5 shadow-xs space-y-4"
    >
      <div className="flex items-center justify-between">
        <h2 className="text-sm font-semibold text-[#0d223c]">
          Quick Guest Check-In / Reservation
        </h2>
        <button
          type="button"
          onClick={onClose}
          className="text-[#64748b] hover:text-[#0d223c] cursor-pointer"
        >
          <X className="h-4 w-4" />
        </button>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-5 gap-3.5">
        <div className="flex flex-col gap-2">
          <Label htmlFor="bk-room" required>
            Room
          </Label>
          <select
            id="bk-room"
            value={roomId}
            onChange={(e) => setRoomId(e.target.value)}
            className="flex h-10 w-full rounded-[3px] border border-[#dce0e8] bg-transparent px-3 text-sm outline-none"
          >
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                Room {r.room_number} ({r.type}) — {r.status}
              </option>
            ))}
          </select>
        </div>

        <div className="flex flex-col gap-2">
          <Label htmlFor="bk-guest" required>
            Guest Name
          </Label>
          <Input
            id="bk-guest"
            placeholder="Tariq Hasan"
            value={guestName}
            onChange={(e) => setGuestName(e.target.value)}
            required
          />
        </div>

        <div className="flex flex-col gap-2">
          <Label htmlFor="bk-email">Guest Email</Label>
          <Input
            id="bk-email"
            type="email"
            placeholder="guest@example.com"
            value={guestEmail}
            onChange={(e) => setGuestEmail(e.target.value)}
          />
        </div>

        <div className="flex flex-col gap-2">
          <Label htmlFor="bk-in" required>
            Check-In
          </Label>
          <Input
            id="bk-in"
            type="date"
            value={checkIn}
            onChange={(e) => setCheckIn(e.target.value)}
            required
          />
        </div>

        <div className="flex flex-col gap-2">
          <Label htmlFor="bk-out" required>
            Check-Out
          </Label>
          <Input
            id="bk-out"
            type="date"
            value={checkOut}
            onChange={(e) => setCheckOut(e.target.value)}
            required
          />
        </div>
      </div>

      <div className="flex justify-end gap-2">
        <Button
          type="button"
          variant="outline"
          size="sm"
          onClick={onClose}
          className="rounded-[3px]"
        >
          Cancel
        </Button>
        <Button
          type="submit"
          size="sm"
          disabled={saving}
          className="rounded-[3px] bg-[#0d223c] text-white"
        >
          {saving && <Loader2 className="h-3.5 w-3.5 animate-spin" />}
          Confirm Check-In
        </Button>
      </div>
    </form>
  );
}

