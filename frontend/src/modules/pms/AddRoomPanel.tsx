"use client";

import { useState, type FormEvent } from "react";
import { Loader2, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { apiRequest } from "@/services/auth.service";

interface AddRoomPanelProps {
  hotelName: string;
  currency: string;
  onClose: () => void;
  onCreated: () => Promise<void>;
  onError: (msg: string) => void;
}

export function AddRoomPanel({
  hotelName,
  currency,
  onClose,
  onCreated,
  onError,
}: AddRoomPanelProps) {
  const [roomNumber, setRoomNumber] = useState("");
  const [roomType, setRoomType] = useState("Deluxe");
  const [roomFloor, setRoomFloor] = useState("2");
  const [roomCapacity, setRoomCapacity] = useState("2");
  const [roomRate, setRoomRate] = useState("150");
  const [saving, setSaving] = useState(false);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setSaving(true);
    try {
      await apiRequest("/api/v1/rooms", {
        method: "POST",
        body: JSON.stringify({
          room_number: roomNumber.trim(),
          type: roomType.trim(),
          floor: Number(roomFloor),
          capacity: Number(roomCapacity),
          base_rate_cents: Math.round(Number(roomRate) * 100),
        }),
      });
      setRoomNumber("");
      await onCreated();
      onClose();
    } catch (err) {
      onError(err instanceof Error ? err.message : "Failed to add room");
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
          Add New Room — {hotelName}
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
          <Label htmlFor="room-num" required>
            Room #
          </Label>
          <Input
            id="room-num"
            placeholder="401"
            value={roomNumber}
            onChange={(e) => setRoomNumber(e.target.value)}
            required
          />
        </div>
        <div className="flex flex-col gap-2">
          <Label htmlFor="room-type" required>
            Room Type
          </Label>
          <Input
            id="room-type"
            placeholder="Deluxe Suite"
            value={roomType}
            onChange={(e) => setRoomType(e.target.value)}
            required
          />
        </div>
        <div className="flex flex-col gap-2">
          <Label htmlFor="room-floor" required>
            Floor
          </Label>
          <Input
            id="room-floor"
            type="number"
            min={1}
            value={roomFloor}
            onChange={(e) => setRoomFloor(e.target.value)}
            required
          />
        </div>
        <div className="flex flex-col gap-2">
          <Label htmlFor="room-cap" required>
            Max Guests
          </Label>
          <Input
            id="room-cap"
            type="number"
            min={1}
            value={roomCapacity}
            onChange={(e) => setRoomCapacity(e.target.value)}
            required
          />
        </div>
        <div className="flex flex-col gap-2">
          <Label htmlFor="room-rate" required>
            Nightly Rate ({currency})
          </Label>
          <Input
            id="room-rate"
            type="number"
            min={10}
            value={roomRate}
            onChange={(e) => setRoomRate(e.target.value)}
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
          Save Room
        </Button>
      </div>
    </form>
  );
}

