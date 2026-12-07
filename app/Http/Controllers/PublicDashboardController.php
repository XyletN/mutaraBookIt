<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Services\RoomStatusService;
use App\Support\Presenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicDashboardController extends Controller
{
    public function __invoke(Request $request, RoomStatusService $roomStatus): Response
    {
        $filters = $request->only(['search', 'building', 'status', 'min_capacity']);
        $now = now();

        $rooms = Room::query()
            ->active()
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('building', 'like', "%{$search}%")
                        ->orWhere('room_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['building'] ?? null, fn ($query, string $building) => $query->where('building', $building))
            ->when($filters['min_capacity'] ?? null, fn ($query, $capacity) => $query->where('capacity', '>=', (int) $capacity))
            ->orderBy('building')
            ->orderBy('floor')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => Presenter::room($room))
            ->when($filters['status'] ?? null, fn ($collection, string $status) => $collection
                ->where('status', $status)
                ->values());

        $todayBookings = Booking::query()
            ->with(['room', 'lecturer', 'classroom.studyProgram', 'course'])
            ->whereDate('booking_date', $now->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('end_time', '>=', $now->format('H:i:s'))
            ->orderBy('start_time')
            ->limit(12)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'room' => $booking->room->name,
                'room_code' => $booking->room->code,
                'room_id' => $booking->room_id,
                'start_time' => substr($booking->start_time, 0, 5),
                'end_time' => substr($booking->end_time, 0, 5),
                'course' => $booking->course?->name,
                'class' => $booking->classroom?->name,
                'lecturer' => $booking->lecturer?->displayName(),
                'status' => $booking->status->value,
            ]);

        return Inertia::render('Public/Home', [
            'rooms' => $rooms,
            'buildings' => Room::query()->active()->distinct()->orderBy('building')->pluck('building'),
            'filters' => $filters,
            'summary' => $roomStatus->summary(),
            'totalRooms' => Room::query()->active()->count(),
            'todayBookings' => $todayBookings,
            'today' => $now->format('l, d F Y'),
        ]);
    }
}
