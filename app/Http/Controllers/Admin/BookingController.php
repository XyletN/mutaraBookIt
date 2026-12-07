<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'source', 'date', 'room_id']);

        $bookings = Booking::query()
            ->with(['room', 'lecturer', 'classroom', 'course', 'students', 'specialEvent'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('lecturer', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('room', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['source'] ?? null, fn ($query, string $source) => $query->where('source', $source))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('booking_date', $date))
            ->when($filters['room_id'] ?? null, fn ($query, $roomId) => $query->where('room_id', $roomId))
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Booking $booking): array => Presenter::booking($booking, $request->user()));

        return Inertia::render('Admin/Bookings/Index', [
            'bookings' => $bookings,
            'filters' => $filters,
            'rooms' => Room::query()->active()->orderBy('name')->get(['id', 'name', 'building']),
            'statuses' => array_map(fn (BookingStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], BookingStatus::cases()),
            'sources' => array_map(fn (BookingSource $source): array => [
                'value' => $source->value,
                'label' => $source->label(),
            ], BookingSource::cases()),
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        return Inertia::render('Admin/Bookings/Show', [
            'booking' => Presenter::booking($booking, $request->user()),
        ]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ])['reason'];

        $service->cancel($booking, $request->user(), $reason, true);

        return back()->with('success', 'Reservation cancelled. All affected users were notified.');
    }
}
