<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\RoomStatusService;
use App\Support\Presenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(RoomStatusService $roomStatus): Response
    {
        $summary = $roomStatus->summary();

        $todayBookings = Booking::query()
            ->with(['room', 'lecturer', 'classroom', 'course'])
            ->whereDate('booking_date', now()->toDateString())
            ->orderBy('start_time')
            ->get()
            ->map(fn (Booking $booking): array => Presenter::booking($booking, auth()->user()));

        $pendingRequests = BookingRequest::query()
            ->with(['room', 'lecturer', 'classroom', 'course', 'members.student'])
            ->where('status', BookingRequestStatus::Pending->value)
            ->orderBy('expires_at')
            ->limit(8)
            ->get()
            ->map(fn (BookingRequest $request): array => Presenter::bookingRequest($request, auth()->user()));

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_rooms' => Room::query()->active()->count(),
                'empty_rooms' => $summary['empty'],
                'scheduled_rooms' => $summary['scheduled'],
                'in_use_rooms' => $summary['in_use'],
                'lecturers' => User::query()->where('role', 'lecturer')->where('is_active', true)->count(),
                'students' => User::query()->where('role', 'student')->where('is_active', true)->count(),
                'today_bookings' => $todayBookings->count(),
                'pending_requests' => BookingRequest::query()->where('status', BookingRequestStatus::Pending->value)->count(),
                'classes' => Classroom::query()->where('is_active', true)->count(),
                'courses' => Course::query()->where('is_active', true)->count(),
                'programs' => StudyProgram::query()->where('is_active', true)->count(),
            ],
            'rooms' => Room::query()
                ->active()
                ->orderBy('building')
                ->orderBy('name')
                ->get()
                ->map(fn (Room $room): array => Presenter::room($room)),
            'todayBookings' => $todayBookings,
            'pendingRequests' => $pendingRequests,
            'recentActivities' => AuditLog::query()
                ->with('user')
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'user' => $log->user?->name ?? 'System',
                    'created_at' => $log->created_at?->diffForHumans(),
                ]),
            'today' => now()->format('l, d F Y'),
        ]);
    }
}
