<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly RoomStatusService $roomStatus,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{room_id: int, class_id: int, course_id: int, booking_date: string, start_time: string, end_time: string, notes?: string|null}  $data
     */
    public function createLecturerBooking(User $lecturer, array $data): Booking
    {
        return DB::transaction(function () use ($lecturer, $data): Booking {
            $room = Room::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $classroom = Classroom::query()->with('studyProgram')->findOrFail($data['class_id']);
            $course = Course::query()->with('studyProgram')->findOrFail($data['course_id']);

            $this->assertRoomIsBookable($room);
            $this->assertClassAndCourseMatch($classroom, $course);
            $this->assertBookingWindow($data['booking_date'], $data['start_time'], $data['end_time']);
            $this->assertNoConflict($room, $data['booking_date'], $data['start_time'], $data['end_time']);

            $start = Carbon::parse("{$data['booking_date']} {$data['start_time']}");

            $booking = Booking::query()->create([
                'reference' => $this->generateReference(),
                'room_id' => $room->id,
                'lecturer_id' => $lecturer->id,
                'class_id' => $classroom->id,
                'course_id' => $course->id,
                'requested_by' => $lecturer->id,
                'source' => BookingSource::Lecturer->value,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => BookingStatus::Scheduled->value,
                'checkin_expires_at' => $start->copy()->addMinutes($this->rule('no_show_minutes')),
                'notes' => $data['notes'] ?? null,
            ]);

            $booking->students()->sync([]);
            $this->roomStatus->sync($room, RoomStatusService::SOURCE_SYSTEM, $booking);

            $this->notifications->send(
                $lecturer,
                'Booking confirmed',
                "{$booking->reference} · {$room->name} on {$start->format('D, d M Y H:i')}.",
                'success',
                route('lecturer.bookings.show', $booking),
                ['booking_id' => $booking->id],
            );

            $this->audit->record(
                'booking.created',
                "Lecturer booking {$booking->reference} created for {$room->name}.",
                $booking,
                ['room_id' => $room->id],
                $lecturer,
            );

            return $booking->load(['room', 'classroom.studyProgram', 'course']);
        });
    }

    /**
     * Used by administrative / special-event flows.
     *
     * @param  array<string, mixed>  $data
     */
    public function createAdministrativeBooking(User $admin, array $data): Booking
    {
        return DB::transaction(function () use ($admin, $data): Booking {
            $room = Room::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $this->assertRoomIsBookable($room);
            $this->assertBookingWindow($data['booking_date'], $data['start_time'], $data['end_time']);
            $this->assertNoConflict($room, $data['booking_date'], $data['start_time'], $data['end_time']);

            $start = Carbon::parse("{$data['booking_date']} {$data['start_time']}");
            $source = $data['source'] ?? BookingSource::Admin->value;

            $booking = Booking::query()->create([
                'reference' => $this->generateReference(),
                'room_id' => $room->id,
                'lecturer_id' => $data['lecturer_id'] ?? null,
                'class_id' => $data['class_id'] ?? null,
                'course_id' => $data['course_id'] ?? null,
                'requested_by' => $admin->id,
                'source' => $source,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => BookingStatus::Scheduled->value,
                'checkin_expires_at' => $source === BookingSource::SpecialEvent->value
                    ? null
                    : $start->copy()->addMinutes($this->rule('no_show_minutes')),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->roomStatus->sync($room, RoomStatusService::SOURCE_ADMIN, $booking);

            $this->audit->record(
                'booking.admin_created',
                "Administrative booking {$booking->reference} created.",
                $booking,
                [],
                $admin,
            );

            return $booking->load(['room', 'classroom', 'course']);
        });
    }

    /**
     * @return array{room_id: int, booking_date: string, start_time: string, end_time: string}
     */
    public static function normalizeSlot(array $data): array
    {
        return [
            'room_id' => (int) $data['room_id'],
            'booking_date' => Carbon::parse($data['booking_date'])->format('Y-m-d'),
            'start_time' => substr((string) $data['start_time'], 0, 5),
            'end_time' => substr((string) $data['end_time'], 0, 5),
        ];
    }

    public function assertRoomIsBookable(Room $room): void
    {
        if (! $room->is_active || $room->archived_at) {
            throw ValidationException::withMessages([
                'room_id' => 'This room is archived or inactive and cannot be booked.',
            ]);
        }
    }

    public function assertClassAndCourseMatch(Classroom $classroom, Course $course): void
    {
        if ($classroom->study_program_id !== $course->study_program_id) {
            throw ValidationException::withMessages([
                'course_id' => 'The selected course does not belong to the class study program.',
            ]);
        }
    }

    public function assertBookingWindow(string $date, string $start, string $end): void
    {
        $startAt = Carbon::parse("{$date} {$start}");
        $endAt = Carbon::parse("{$date} {$end}");
        $openHour = $this->rule('open_hour');
        $closeHour = $this->rule('close_hour');

        if ($startAt->greaterThanOrEqualTo($endAt)) {
            throw ValidationException::withMessages([
                'end_time' => 'The end time must be after the start time.',
            ]);
        }

        if ($startAt->isPast() && ! $startAt->isToday()) {
            throw ValidationException::withMessages([
                'booking_date' => 'Bookings cannot be created for a past date.',
            ]);
        }

        if ($startAt->isToday() && $startAt->lessThan(now()->subMinutes(5))) {
            throw ValidationException::withMessages([
                'start_time' => 'The selected start time has already passed.',
            ]);
        }

        if ($startAt->lessThan($startAt->copy()->startOfDay()->addHours($openHour))
            || $endAt->greaterThan($startAt->copy()->startOfDay()->addHours($closeHour))) {
            throw ValidationException::withMessages([
                'start_time' => "Bookings are available between {$openHour}:00 and {$closeHour}:00.",
            ]);
        }

        if ($startAt->diffInMinutes($endAt) > $this->rule('max_booking_hours') * 60) {
            throw ValidationException::withMessages([
                'end_time' => 'A booking may not exceed '.$this->rule('max_booking_hours').' hours.',
            ]);
        }
    }

    public function assertNoConflict(
        Room $room,
        string $date,
        string $start,
        string $end,
        ?int $ignoreBookingId = null
    ): void {
        $query = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', $date)
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('start_time', '<', $end)
            ->whereTime('end_time', '>', $start);

        if ($ignoreBookingId) {
            $query->whereKeyNot($ignoreBookingId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_time' => 'The room is already reserved for the selected time range.',
            ]);
        }
    }

    public function cancel(Booking $booking, User $actor, string $reason, bool $administrative = false): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason, $administrative): Booking {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $booking->status->isActive()) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking can no longer be cancelled.',
                ]);
            }

            $booking->update([
                'status' => BookingStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            if ($booking->bookingRequest?->status->value === 'confirmed') {
                $booking->bookingRequest->update([
                    'status' => 'cancelled',
                    'failure_reason' => $reason,
                ]);
            }

            $this->roomStatus->sync($booking->room, $administrative ? RoomStatusService::SOURCE_ADMIN : RoomStatusService::SOURCE_SYSTEM, $booking);

            $recipients = collect([$booking->lecturer])->merge($booking->students);

            $this->notifications->sendMany(
                $recipients,
                $administrative ? 'Reservation cancelled by administrator' : 'Reservation cancelled',
                "{$booking->reference} for {$booking->room->name} has been cancelled. Reason: {$reason}",
                'danger',
                route('notifications.index'),
                ['booking_id' => $booking->id],
            );

            $this->audit->record(
                $administrative ? 'booking.admin_cancelled' : 'booking.cancelled',
                "Booking {$booking->reference} cancelled.",
                $booking,
                ['reason' => $reason],
                $actor,
            );

            return $booking->refresh();
        });
    }

    public function checkIn(Booking $booking, User $lecturer, Room $room, ?string $qrToken = null): Booking
    {
        return DB::transaction(function () use ($booking, $lecturer, $room, $qrToken): Booking {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $room = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

            if (! $lecturer->isLecturer() || $booking->lecturer_id !== $lecturer->id) {
                throw ValidationException::withMessages([
                    'booking' => 'Only the lecturer assigned to this booking can check in.',
                ]);
            }

            if ($booking->room_id !== $room->id) {
                throw ValidationException::withMessages([
                    'booking' => 'The scanned QR code does not match the booking room.',
                ]);
            }

            if ($qrToken !== null && ! hash_equals($room->qr_token, $qrToken)) {
                throw ValidationException::withMessages([
                    'qr_token' => 'Invalid room QR code.',
                ]);
            }

            if ($booking->status === BookingStatus::InUse) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking is already checked in.',
                ]);
            }

            if ($booking->status !== BookingStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'booking' => 'Only scheduled bookings can be checked in.',
                ]);
            }

            if (! $booking->isWithinCheckinWindow()) {
                $opens = $booking->checkinOpensAt()->format('H:i');
                $closes = $booking->checkinDeadline()->format('H:i');

                throw ValidationException::withMessages([
                    'booking' => "Check-in is available from {$opens} until {$closes} on the booking day.",
                ]);
            }

            $booking->update([
                'status' => BookingStatus::InUse->value,
                'checked_in_at' => now(),
                'checked_in_by' => $lecturer->id,
            ]);

            $this->roomStatus->sync($room, RoomStatusService::SOURCE_CHECKIN, $booking);

            $this->notifications->sendMany(
                collect([$lecturer])->merge($booking->students),
                'Check-in successful',
                "{$booking->room->name} is now in use for {$booking->reference}.",
                'success',
                route('notifications.index'),
                ['booking_id' => $booking->id],
            );

            $this->audit->record(
                'booking.checked_in',
                "Booking {$booking->reference} checked in at {$room->name}.",
                $booking,
                [],
                $lecturer,
            );

            return $booking->refresh();
        });
    }

    public function expire(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Scheduled) {
                return;
            }

            $booking->update([
                'status' => BookingStatus::Expired->value,
                'cancelled_at' => now(),
                'cancellation_reason' => 'No check-in before the no-show deadline.',
            ]);

            if ($booking->bookingRequest) {
                $booking->bookingRequest->update([
                    'status' => 'expired',
                    'failure_reason' => 'The lecturer did not check in before the no-show deadline.',
                ]);
            }

            $this->roomStatus->sync($booking->room, RoomStatusService::SOURCE_SYSTEM, $booking);

            $this->notifications->sendMany(
                collect([$booking->lecturer])->merge($booking->students),
                'Reservation expired',
                "{$booking->reference} expired because check-in was not completed in time.",
                'warning',
                route('notifications.index'),
                ['booking_id' => $booking->id],
            );

            $this->audit->record('booking.expired', "Booking {$booking->reference} expired.", $booking);
        });
    }

    public function complete(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, [BookingStatus::InUse, BookingStatus::Scheduled], true)) {
                return;
            }

            $checkedIn = $booking->status === BookingStatus::InUse;

            $booking->update([
                'status' => $checkedIn ? BookingStatus::Completed->value : BookingStatus::Expired->value,
                'completed_at' => $checkedIn ? now() : null,
                'checked_out_at' => $checkedIn ? now() : null,
                'cancelled_at' => $checkedIn ? null : now(),
                'cancellation_reason' => $checkedIn ? null : 'No check-in was recorded.',
            ]);

            if ($booking->bookingRequest && ! $checkedIn) {
                $booking->bookingRequest->update([
                    'status' => 'expired',
                    'failure_reason' => 'The lecturer did not check in.',
                ]);
            }

            $this->roomStatus->sync($booking->room, RoomStatusService::SOURCE_SYSTEM, $booking);

            if ($checkedIn) {
                $this->notifications->sendMany(
                    collect([$booking->lecturer])->merge($booking->students),
                    'Reservation completed',
                    "{$booking->reference} at {$booking->room->name} has been completed.",
                    'info',
                    route('notifications.index'),
                    ['booking_id' => $booking->id],
                );
            }

            $this->audit->record(
                $checkedIn ? 'booking.completed' : 'booking.expired',
                "Booking {$booking->reference} ".($checkedIn ? 'completed' : 'expired').'.',
                $booking,
            );
        });
    }

    public function generateReference(): string
    {
        do {
            $reference = 'RS-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Booking::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * @return Collection<int, Room>
     */
    public function availableRooms(string $date, string $start, string $end): Collection
    {
        $busyRoomIds = Booking::query()
            ->whereDate('booking_date', $date)
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->whereTime('start_time', '<', $end)
            ->whereTime('end_time', '>', $start)
            ->pluck('room_id');

        return Room::query()->active()->whereNotIn('id', $busyRoomIds)->orderBy('name')->get();
    }

    private function rule(string $name): int
    {
        return app(SettingsService::class)->rule($name);
    }
}
