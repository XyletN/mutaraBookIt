<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\RoomStatusService;
use App\Services\SettingsService;
use App\Support\Presenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(RoomStatusService $roomStatus, AuditService $audit): Response
    {
        $user = auth()->user();
        $user->load(['lecturerProfile.studyProgram', 'courses']);

        $rooms = Room::query()
            ->active()
            ->orderBy('building')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => Presenter::room($room));

        $classes = Classroom::query()
            ->where('is_active', true)
            ->with('studyProgram:id,code,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Classroom $classroom): array => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'code' => $classroom->code,
                'program' => $classroom->studyProgram?->name,
                'study_program_id' => $classroom->study_program_id,
                'semester' => $classroom->semester,
            ]);

        $courses = Course::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'study_program_id', 'code', 'name']);

        $upcoming = Booking::query()
            ->with(['room', 'classroom.studyProgram', 'course', 'students'])
            ->where('lecturer_id', $user->id)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->where(function ($query): void {
                $query->whereDate('booking_date', '>', now()->toDateString())
                    ->orWhere(function ($query): void {
                        $query->whereDate('booking_date', now()->toDateString())
                            ->whereTime('end_time', '>=', now()->format('H:i:s'));
                    });
            })
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get()
            ->map(fn (Booking $booking): array => Presenter::booking($booking, $user));

        $history = Booking::query()
            ->with(['room', 'classroom', 'course', 'students'])
            ->where('lecturer_id', $user->id)
            ->where(function ($query): void {
                $query->whereDate('booking_date', '<', now()->toDateString())
                    ->orWhereIn('status', [
                        BookingStatus::Completed->value,
                        BookingStatus::Cancelled->value,
                        BookingStatus::Expired->value,
                    ]);
            })
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->limit(30)
            ->get()
            ->map(fn (Booking $booking): array => Presenter::booking($booking, $user));

        $checkInReady = $upcoming->filter(fn (array $booking): bool => $booking['checkin_open'] && $booking['status'] === 'scheduled')->count();

        return Inertia::render('Lecturer/Dashboard', [
            'profile' => [
                'name' => $user->displayName(),
                'email' => $user->email,
                'nidn' => $user->lecturerProfile?->nidn,
                'program' => $user->lecturerProfile?->studyProgram?->name,
                'office' => $user->lecturerProfile?->office,
                'courses' => $user->courses->map(fn (Course $course): array => ['id' => $course->id, 'name' => $course->name]),
            ],
            'rooms' => $rooms,
            'classes' => $classes,
            'courses' => $courses,
            'upcoming' => $upcoming,
            'history' => $history,
            'summary' => $roomStatus->summary(),
            'stats' => [
                'upcoming' => $upcoming->count(),
                'check_in_ready' => $checkInReady,
                'total_bookings' => Booking::query()->where('lecturer_id', $user->id)->count(),
            ],
            'rules' => [
                'open_minutes' => app(SettingsService::class)->rule('checkin_open_minutes'),
                'no_show_minutes' => app(SettingsService::class)->rule('no_show_minutes'),
            ],
        ]);
    }
}
