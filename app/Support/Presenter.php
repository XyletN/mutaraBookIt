<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomStatusService;
use App\Services\SettingsService;

class Presenter
{
    /**
     * @return array<string, mixed>
     */
    public static function room(Room $room, bool $withStatus = true): array
    {
        $service = app(RoomStatusService::class);
        $status = $withStatus ? $service->status($room) : null;
        $current = $withStatus ? $service->currentBooking($room) : null;
        $next = $withStatus ? $service->nextBooking($room) : null;

        return [
            'id' => $room->id,
            'name' => $room->name,
            'code' => $room->code,
            'type' => $room->type,
            'type_label' => Room::TYPES[$room->type] ?? ucfirst($room->type),
            'building' => $room->building,
            'floor' => $room->floor,
            'room_number' => $room->room_number,
            'location' => $room->locationLabel(),
            'description' => $room->description,
            'capacity' => $room->capacity,
            'facilities' => $room->facilities ?? [],
            'photo_url' => $room->photo_url,
            'is_active' => $room->is_active,
            'status' => $status?->value,
            'status_label' => $status?->label(),
            'iot_occupied' => $room->iot_occupied,
            'iot_last_seen_at' => $room->iot_last_seen_at?->toIso8601String(),
            'unauthorised_occupancy' => $withStatus ? $service->isUnauthorisedOccupancy($room) : false,
            'current_booking' => $current ? self::bookingSummary($current) : null,
            'next_booking' => $next ? self::bookingSummary($next) : null,
            'qr_image_url' => route('rooms.qr', ['token' => $room->qr_token]),
            'qr_target_url' => $room->qrTargetUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bookingSummary(?Booking $booking): ?array
    {
        if (! $booking) {
            return null;
        }

        return [
            'reference' => $booking->reference,
            'date' => $booking->booking_date->format('Y-m-d'),
            'start_time' => substr($booking->start_time, 0, 5),
            'end_time' => substr($booking->end_time, 0, 5),
            'course' => $booking->course?->name,
            'class' => $booking->classroom?->name,
            'lecturer' => $booking->lecturer?->displayName(),
            'status' => $booking->status->value,
            'source' => $booking->source->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function booking(Booking $booking, ?User $viewer = null): array
    {
        $viewer ??= auth()->user();

        $booking->loadMissing(['room', 'lecturer', 'classroom.studyProgram', 'course', 'students', 'specialEvent']);
        $roomService = app(RoomStatusService::class);

        return [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'date' => $booking->booking_date->format('Y-m-d'),
            'date_label' => $booking->booking_date->format('D, d M Y'),
            'start_time' => substr($booking->start_time, 0, 5),
            'end_time' => substr($booking->end_time, 0, 5),
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
            'source' => $booking->source->value,
            'source_label' => $booking->source->label(),
            'notes' => $booking->notes,
            'checked_in_at' => $booking->checked_in_at?->format('H:i'),
            'checked_out_at' => $booking->checked_out_at?->format('H:i'),
            'completed_at' => $booking->completed_at?->toIso8601String(),
            'cancelled_at' => $booking->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $booking->cancellation_reason,
            'checkin_opens_at' => $booking->checkinOpensAt()->format('H:i'),
            'checkin_deadline' => $booking->checkinDeadline()->format('H:i'),
            'checkin_open' => $booking->isWithinCheckinWindow(),
            'can_cancel' => $viewer ? app(BookingPolicyChecker::class)->canCancel($viewer, $booking) : false,
            'can_check_in' => $viewer ? app(BookingPolicyChecker::class)->canCheckIn($viewer, $booking) : false,
            'room' => self::room($booking->room, false),
            'lecturer' => $booking->lecturer ? [
                'id' => $booking->lecturer->id,
                'name' => $booking->lecturer->displayName(),
                'email' => $booking->lecturer->email,
            ] : null,
            'class' => $booking->classroom ? [
                'id' => $booking->classroom->id,
                'name' => $booking->classroom->name,
                'program' => $booking->classroom->studyProgram?->name,
            ] : null,
            'course' => $booking->course ? [
                'id' => $booking->course->id,
                'code' => $booking->course->code,
                'name' => $booking->course->name,
            ] : null,
            'students' => $booking->students->map(fn (User $student): array => [
                'id' => $student->id,
                'name' => $student->name,
                'nim' => $student->studentProfile?->nim,
            ])->values()->all(),
            'student_count' => $booking->students->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function bookingRequest(BookingRequest $request, ?User $viewer = null): array
    {
        $viewer ??= auth()->user();
        $request->loadMissing(['room', 'lecturer', 'classroom.studyProgram', 'course', 'members.student', 'confirmedBooking']);

        $isParticipant = $viewer
            ? $request->members->contains(fn ($member): bool => $member->student_id === $viewer->id)
            : false;

        $showParticipants = $isParticipant || (bool) $viewer?->isAdmin();

        $threshold = app(SettingsService::class)->rule('student_confirmation_threshold');
        $threshold = max(3, $threshold);

        return [
            'id' => $request->id,
            'date' => $request->booking_date->format('Y-m-d'),
            'date_label' => $request->booking_date->format('D, d M Y'),
            'start_time' => substr($request->start_time, 0, 5),
            'end_time' => substr($request->end_time, 0, 5),
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'expires_at' => $request->expires_at->toIso8601String(),
            'is_open' => $request->isOpenForSubmissions(),
            'failure_reason' => $request->failure_reason,
            'participant_count' => $request->members->count(),
            'participant_target' => $threshold,
            'participant_progress' => min(100, (int) round(($request->members->count() / $threshold) * 100)),
            'participants' => $showParticipants
                ? $request->members->map(fn ($member): array => [
                    'id' => $member->student_id,
                    'name' => $member->student->name,
                    'nim' => $member->student->studentProfile?->nim,
                    'joined_at' => $member->joined_at->format('H:i'),
                ])->values()->all()
                : [],
            'room' => self::room($request->room, false),
            'lecturer' => [
                'id' => $request->lecturer->id,
                'name' => $request->lecturer->displayName(),
            ],
            'class' => [
                'id' => $request->classroom->id,
                'name' => $request->classroom->name,
                'program' => $request->classroom->studyProgram?->name,
            ],
            'course' => [
                'id' => $request->course->id,
                'code' => $request->course->code,
                'name' => $request->course->name,
            ],
            'confirmed_booking' => $request->confirmedBooking ? [
                'id' => $request->confirmedBooking->id,
                'reference' => $request->confirmedBooking->reference,
                'status' => $request->confirmedBooking->status->value,
            ] : null,
            'viewer_is_participant' => $isParticipant,
        ];
    }
}
