<?php

namespace App\Http\Controllers\Student;

use App\Enums\BookingRequestStatus;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomStatusService;
use App\Services\SettingsService;
use App\Support\Presenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(RoomStatusService $roomStatus): Response
    {
        $user = auth()->user();
        $user->load(['studentProfile.studyProgram', 'studentProfile.classroom.studyProgram']);

        $rooms = Room::query()
            ->active()
            ->orderBy('building')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => Presenter::room($room));

        $classId = $user->studentProfile?->class_id;
        $programId = $user->studentProfile?->study_program_id;

        $lecturers = User::query()
            ->where('role', 'lecturer')
            ->where('is_active', true)
            ->with(['lecturerProfile.studyProgram'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $lecturer): array => [
                'id' => $lecturer->id,
                'name' => $lecturer->displayName(),
                'program' => $lecturer->lecturerProfile?->studyProgram?->name,
            ]);

        $courses = Course::query()
            ->where('is_active', true)
            ->when($programId, fn ($query) => $query->where('study_program_id', $programId))
            ->orderBy('name')
            ->get(['id', 'study_program_id', 'code', 'name']);

        $myRequests = BookingRequest::query()
            ->with(['room', 'lecturer', 'classroom.studyProgram', 'course', 'members.student', 'confirmedBooking'])
            ->whereHas('members', fn ($query) => $query->where('student_id', $user->id))
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(fn (BookingRequest $request): array => Presenter::bookingRequest($request, $user));

        $upcomingBookings = $user->studentBookings()
            ->with(['room', 'lecturer', 'classroom.studyProgram', 'course', 'students'])
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get()
            ->map(fn (Booking $booking): array => Presenter::booking($booking, $user));

        $history = $user->studentBookings()
            ->with(['room', 'lecturer', 'classroom', 'course'])
            ->where(function ($query): void {
                $query->whereDate('booking_date', '<', now()->toDateString())
                    ->orWhereIn('status', [
                        BookingStatus::Completed->value,
                        BookingStatus::Cancelled->value,
                        BookingStatus::Expired->value,
                    ]);
            })
            ->orderByDesc('booking_date')
            ->limit(20)
            ->get()
            ->map(fn (Booking $booking): array => Presenter::booking($booking, $user));

        $pendingCount = $myRequests->where('status', BookingRequestStatus::Pending->value)->count();

        return Inertia::render('Student/Dashboard', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'nim' => $user->studentProfile?->nim,
                'program' => $user->studentProfile?->studyProgram?->name,
                'classroom' => $user->studentProfile?->classroom?->name,
                'class_id' => $classId,
                'enrollment_year' => $user->studentProfile?->enrollment_year,
            ],
            'rooms' => $rooms,
            'lecturers' => $lecturers,
            'courses' => $courses,
            'myRequests' => $myRequests,
            'upcomingBookings' => $upcomingBookings,
            'history' => $history,
            'summary' => $roomStatus->summary(),
            'stats' => [
                'active_requests' => $pendingCount,
                'confirmed_requests' => $myRequests->where('status', BookingRequestStatus::Confirmed->value)->count(),
                'upcoming_bookings' => $upcomingBookings->count(),
            ],
            'rules' => [
                'threshold' => app(SettingsService::class)->rule('student_confirmation_threshold'),
                'deadline_minutes' => app(SettingsService::class)->rule('student_deadline_minutes'),
            ],
        ]);
    }
}
