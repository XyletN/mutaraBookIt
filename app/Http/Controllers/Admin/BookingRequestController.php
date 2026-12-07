<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Room;
use App\Services\StudentBookingService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'date', 'room_id']);

        $requests = BookingRequest::query()
            ->with(['room', 'lecturer', 'classroom.studyProgram', 'course', 'members.student.studentProfile', 'confirmedBooking'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('booking_date', $date))
            ->when($filters['room_id'] ?? null, fn ($query, $roomId) => $query->where('room_id', $roomId))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (BookingRequest $bookingRequest): array => Presenter::bookingRequest($bookingRequest, $request->user()));

        return Inertia::render('Admin/Requests/Index', [
            'requests' => $requests,
            'filters' => $filters,
            'rooms' => Room::query()->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => array_map(fn (BookingRequestStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], BookingRequestStatus::cases()),
        ]);
    }

    public function show(Request $request, BookingRequest $bookingRequest): Response
    {
        return Inertia::render('Admin/Requests/Show', [
            'bookingRequest' => Presenter::bookingRequest($bookingRequest, $request->user()),
        ]);
    }

    public function cancel(
        Request $request,
        BookingRequest $bookingRequest,
        StudentBookingService $service
    ): RedirectResponse {
        $reason = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ])['reason'];

        $service->cancelByAdmin($bookingRequest, $request->user(), $reason);

        return back()->with('success', 'Group request cancelled and participants notified.');
    }
}
