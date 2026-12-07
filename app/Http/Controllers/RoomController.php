<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomStatusService;
use App\Support\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class RoomController extends Controller
{
    public function show(Request $request, Room $room, RoomStatusService $roomStatus): Response
    {
        abort_unless($room->is_active && ! $room->archived_at, 404);

        $room->load(['iotDevices']);
        $user = $request->user();

        $upcoming = Booking::query()
            ->with(['lecturer', 'classroom.studyProgram', 'course'])
            ->where('room_id', $room->id)
            ->whereDate('booking_date', '>=', now()->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(12)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'date' => $booking->booking_date->format('Y-m-d'),
                'date_label' => $booking->booking_date->format('D, d M Y'),
                'start_time' => substr($booking->start_time, 0, 5),
                'end_time' => substr($booking->end_time, 0, 5),
                'course' => $booking->course?->name,
                'class' => $booking->classroom?->name,
                'program' => $booking->classroom?->studyProgram?->name,
                'lecturer' => $booking->lecturer?->displayName(),
                'status' => $booking->status->value,
                'source' => $booking->source->value,
            ]);

        $myBookings = [];
        $eligibleCheckIns = [];
        $myRequest = null;

        if ($user?->isLecturer()) {
            $myBookings = Booking::query()
                ->with(['room', 'classroom', 'course', 'students'])
                ->where('room_id', $room->id)
                ->where('lecturer_id', $user->id)
                ->whereDate('booking_date', '>=', now()->toDateString())
                ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->limit(8)
                ->get()
                ->map(fn (Booking $booking): array => Presenter::booking($booking, $user));

            $eligibleCheckIns = Booking::query()
                ->where('room_id', $room->id)
                ->where('lecturer_id', $user->id)
                ->where('status', BookingStatus::Scheduled->value)
                ->get()
                ->filter(fn (Booking $booking): bool => $booking->isWithinCheckinWindow())
                ->values()
                ->map(fn (Booking $booking): array => [
                    'id' => $booking->id,
                    'reference' => $booking->reference,
                    'start_time' => substr($booking->start_time, 0, 5),
                    'end_time' => substr($booking->end_time, 0, 5),
                ])
                ->all();
        }

        if ($user?->isStudent()) {
            $myRequest = BookingRequest::query()
                ->with(['room', 'lecturer', 'classroom', 'course', 'members.student'])
                ->where('room_id', $room->id)
                ->whereHas('members', fn ($query) => $query->where('student_id', $user->id))
                ->latest()
                ->first();

            $myRequest = $myRequest ? Presenter::bookingRequest($myRequest, $user) : null;
        }

        $studentOptions = null;

        if ($user?->isStudent()) {
            $programId = $user->studentProfile?->study_program_id;

            $studentOptions = [
                'lecturers' => User::query()
                    ->where('role', 'lecturer')
                    ->where('is_active', true)
                    ->with('lecturerProfile.studyProgram')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $lecturer): array => [
                        'id' => $lecturer->id,
                        'name' => $lecturer->displayName(),
                        'program' => $lecturer->lecturerProfile?->studyProgram?->name,
                    ]),
                'courses' => Course::query()
                    ->where('is_active', true)
                    ->when($programId, fn ($query) => $query->where('study_program_id', $programId))
                    ->orderBy('name')
                    ->get(['id', 'study_program_id', 'code', 'name']),
            ];
        }

        $bookingOptions = null;

        if ($user?->isLecturer()) {
            $bookingOptions = [
                'classes' => Classroom::query()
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
                    ]),
                'courses' => Course::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'study_program_id', 'code', 'name']),
            ];
        }

        return Inertia::render('Public/RoomShow', [
            'room' => Presenter::room($room),
            'upcomingBookings' => $upcoming,
            'myBookings' => $myBookings,
            'eligibleCheckIns' => $eligibleCheckIns,
            'myRequest' => $myRequest,
            'bookingOptions' => $bookingOptions,
            'studentOptions' => $studentOptions,
            'studentClass' => $user?->isStudent() ? [
                'id' => $user->studentProfile?->class_id,
                'name' => $user->studentProfile?->classroom?->name,
            ] : null,
        ]);
    }

    public function scan(Request $request, string $token): RedirectResponse
    {
        $room = Room::query()->where('qr_token', $token)->firstOrFail();

        abort_unless($room->is_active && ! $room->archived_at, 404);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('rooms.show', $room));

            return redirect()->route('login')
                ->with('status', 'Scan detected. Sign in to continue with '.$room->name.'.');
        }

        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.rooms.show', $room)
                ->with('success', 'QR scanned: '.$room->name.'.');
        }

        return redirect()->route('rooms.show', ['room' => $room, 'scan' => 1])
            ->with('success', 'QR verified. '.$room->name.' is ready.');
    }

    public function qrImage(string $token): HttpResponse
    {
        $room = Room::query()->where('qr_token', $token)->firstOrFail();

        $svg = QrCode::format('svg')
            ->size(360)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($room->qrTargetUrl());

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function display(RoomStatusService $roomStatus): Response
    {
        return Inertia::render('Public/Display', [
            'rooms' => $roomStatus->displayRooms(),
            'generatedAt' => now()->toIso8601String(),
        ]);
    }

    public function schedule(Request $request): Response
    {
        $date = $request->date('date') ?? now();
        $building = $request->string('building')->toString();

        $bookings = Booking::query()
            ->with(['room', 'lecturer', 'classroom.studyProgram', 'course'])
            ->whereDate('booking_date', $date->toDateString())
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value, BookingStatus::Completed->value])
            ->when($building !== '', fn ($query) => $query->whereHas('room', fn ($q) => $q->where('building', $building)))
            ->orderBy('start_time')
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'room' => $booking->room->name,
                'room_code' => $booking->room->code,
                'room_id' => $booking->room->id,
                'building' => $booking->room->building,
                'date' => $booking->booking_date->format('Y-m-d'),
                'start_time' => substr($booking->start_time, 0, 5),
                'end_time' => substr($booking->end_time, 0, 5),
                'course' => $booking->course?->name,
                'class' => $booking->classroom?->name,
                'program' => $booking->classroom?->studyProgram?->name,
                'lecturer' => $booking->lecturer?->displayName(),
                'status' => $booking->status->value,
            ]);

        return Inertia::render('Public/Schedule', [
            'bookings' => $bookings,
            'date' => $date->format('Y-m-d'),
            'dateLabel' => $date->format('l, d F Y'),
            'building' => $building,
            'buildings' => Room::query()->active()->distinct()->orderBy('building')->pluck('building'),
        ]);
    }
}
