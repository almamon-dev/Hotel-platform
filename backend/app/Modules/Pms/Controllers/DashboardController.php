<?php

namespace App\Modules\Pms\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Pms\Models\Booking;
use App\Modules\Pms\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user()->load('tenant');
        $tenantId = $user->tenant_id;

        $rooms = Room::where('tenant_id', $tenantId)
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();

        $bookings = Booking::with('room:id,room_number,type')
            ->where('tenant_id', $tenantId)
            ->latest()
            ->limit(15)
            ->get();

        $totalRooms = $rooms->count();
        $occupiedRooms = $rooms->where('status', 'occupied')->count();
        $availableRooms = $rooms->where('status', 'available')->count();
        $cleaningRooms = $rooms->where('status', 'cleaning')->count();
        $maintenanceRooms = $rooms->where('status', 'maintenance')->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

        $activeBookings = Booking::where('tenant_id', $tenantId)
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->count();

        $revenueCents = (int) Booking::where('tenant_id', $tenantId)
            ->where('status', '!=', 'cancelled')
            ->sum('total_cents');

        return response()->json([
            'tenant' => $user->tenant,
            'user' => $user->makeHidden('tenant'),
            'metrics' => [
                'total_rooms' => $totalRooms,
                'available_rooms' => $availableRooms,
                'occupied_rooms' => $occupiedRooms,
                'cleaning_rooms' => $cleaningRooms,
                'maintenance_rooms' => $maintenanceRooms,
                'occupancy_rate' => $occupancyRate,
                'active_bookings' => $activeBookings,
                'revenue_cents' => $revenueCents,
            ],
            'rooms' => $rooms,
            'bookings' => $bookings,
        ]);
    }

    public function storeRoom(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'room_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('rooms', 'room_number')->where('tenant_id', $tenantId),
            ],
            'type' => ['required', 'string', 'max:60'],
            'floor' => ['required', 'integer', 'min:1', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:12'],
            'base_rate_cents' => ['required', 'integer', 'min:100'],
        ]);

        $room = Room::create([
            'tenant_id' => $tenantId,
            ...$validated,
            'status' => 'available',
        ]);

        return response()->json(['room' => $room], 201);
    }

    public function updateRoomStatus(Request $request, Room $room): JsonResponse
    {
        if ($room->tenant_id !== $request->user()->tenant_id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['available', 'occupied', 'cleaning', 'maintenance'])],
        ]);

        $room->update(['status' => $validated['status']]);

        return response()->json(['room' => $room]);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id')->where('tenant_id', $tenantId),
            ],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['nullable', 'email', 'max:150'],
            'check_in' => ['required', 'date_format:Y-m-d'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'status' => ['sometimes', Rule::in(['confirmed', 'checked_in'])],
        ]);

        $room = Room::where('tenant_id', $tenantId)->findOrFail($validated['room_id']);
        $nights = max(1, (int) now()->parse($validated['check_in'])->diffInDays($validated['check_out']));
        $status = $validated['status'] ?? 'checked_in';

        $booking = Booking::create([
            'tenant_id' => $tenantId,
            'room_id' => $room->id,
            'guest_name' => $validated['guest_name'],
            'guest_email' => $validated['guest_email'] ?? null,
            'check_in' => $validated['check_in'],
            'check_out' => $validated['check_out'],
            'total_cents' => $room->base_rate_cents * $nights,
            'status' => $status,
        ]);

        if ($status === 'checked_in') {
            $room->update(['status' => 'occupied']);
        }

        return response()->json(['booking' => $booking->load('room:id,room_number,type')], 201);
    }
}

