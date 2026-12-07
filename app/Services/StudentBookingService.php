<?php

namespace App\Services;

use App\Enums\BookingRequestStatus;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingMember;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentBookingService
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly RoomStatusService $roomStatus,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @param  array{class_id: int, course_id: int, lecturer_id: int, room_id: int, booking_date: string, start_time: string, end_time: string}  $data
     */
    public function submit(User $student, array $data): BookingRequest
    {
        return DB::transaction(function () use ($student, $data): BookingRequest {
            $student->loadMissing('studentProfile.classroom.studyProgram');
            $profile = $student->studentProfile;

            if (! $student->isStudent() || ! $profile?->class_id) {
                throw ValidationException::withMessages([
                    'class_id' => 'Your student profile is not linked to a class. Contact the administrator.',
                ]);
            }

            if ((int) $data['class_id'] !== (int) $profile->class_id) {
                throw ValidationException::withMessages([
                    'class_id' => 'You can only request a room for your own class.',
                ]);
            }

            $room = Room::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $classroom = Classroom::query()->with('studyProgram')->findOrFail($data['class_id']);
            $course = Course::query()->findOrFail($data['course_id']);
            $lecturer = User::query()->findOrFail($data['lecturer_id']);

            if ($lecturer->role !== UserRole::Lecturer || ! $lecturer->is_active) {
                throw ValidationException::withMessages([
                    'lecturer_id' => 'Please select an active lecturer.',
                ]);
            }

            $this->bookings->assertRoomIsBookable($room);
            $this->bookings->assertClassAndCourseMatch($classroom, $course);
            $this->bookings->assertBookingWindow(
                $data['booking_date'],
                $data['start_time'],
                $data['end_time'],
            );

            $startAt = Carbon::parse("{$data['booking_date']} {$data['start_time']}");
            $expiresAt = $startAt->copy()->subMinutes($this->rule('student_deadline_minutes'));

            if (now()->greaterThan($expiresAt)) {
                throw ValidationException::withMessages([
                    'start_time' => 'The student submission deadline has passed. Requests close '
                        .$this->rule('student_deadline_minutes').' minutes before the start time.',
                ]);
            }

            // A pending request never reserves the room, so students should know
            // up-front when the slot is already taken by a confirmed booking.
            $this->bookings->assertNoConflict(
                $room,
                $data['booking_date'],
                $data['start_time'],
                $data['end_time'],
            );

            $normalized = BookingService::normalizeSlot($data);
            $matchKey = $this->matchKey($normalized, (int) $classroom->id, (int) $course->id, (int) $lecturer->id);

            $request = BookingRequest::query()->where('match_key', $matchKey)->lockForUpdate()->first();

            if (! $request) {
                try {
                    $request = BookingRequest::query()->create([
                        'match_key' => $matchKey,
                        'room_id' => $room->id,
                        'lecturer_id' => $lecturer->id,
                        'class_id' => $classroom->id,
                        'course_id' => $course->id,
                        'booking_date' => $normalized['booking_date'],
                        'start_time' => $normalized['start_time'],
                        'end_time' => $normalized['end_time'],
                        'status' => BookingRequestStatus::Pending->value,
                        'expires_at' => $expiresAt,
                        'created_by' => $student->id,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $request = BookingRequest::query()->where('match_key', $matchKey)->lockForUpdate()->firstOrFail();
                }
            }

            if ($request->status === BookingRequestStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'request' => 'This group request is already confirmed and cannot accept new participants.',
                ]);
            }

            if ($request->status === BookingRequestStatus::Expired) {
                throw ValidationException::withMessages([
                    'request' => 'This group request has expired.',
                ]);
            }

            if ($request->status === BookingRequestStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'request' => 'This group request is closed. Create a new request for another slot.',
                ]);
            }

            if (now()->greaterThanOrEqualTo($request->expires_at)) {
                $this->expire($request);
                throw ValidationException::withMessages([
                    'request' => 'The submission deadline for this group request has passed.',
                ]);
            }

            if ($request->members()->where('student_id', $student->id)->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'You have already joined this group request.',
                ]);
            }

            $this->guardAgainstStudentDoubleBooking($student, $request);

            BookingMember::query()->create([
                'booking_request_id' => $request->id,
                'student_id' => $student->id,
                'joined_at' => now(),
            ]);

            $request->load('members.student');
            $participantCount = $request->members->count();
            $threshold = $this->threshold();

            if ($participantCount >= $threshold) {
                $this->confirm($request, $room);
            }

            $this->audit->record(
                'booking_request.joined',
                "Student joined booking request for {$room->name}.",
                $request,
                ['participants' => $participantCount, 'threshold' => $threshold],
                $student,
            );

            return $request->refresh()->load(['room', 'lecturer', 'classroom', 'course', 'members.student', 'confirmedBooking']);
        });
    }

    public function withdraw(User $student, BookingRequest $request): void
    {
        DB::transaction(function () use ($student, $request): void {
            $request = BookingRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== BookingRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'request' => 'Only pending requests can be withdrawn.',
                ]);
            }

            $member = $request->members()->where('student_id', $student->id)->first();

            if (! $member) {
                throw ValidationException::withMessages([
                    'request' => 'You are not a participant in this request.',
                ]);
            }

            $member->delete();

            $remaining = $request->members()->count();

            if ($remaining === 0) {
                $request->delete();

                return;
            }

            $this->notifications->sendMany(
                $request->members()->with('student')->get()->pluck('student'),
                'Participant withdrew',
                "A participant withdrew from your group request for {$request->room->name}. Progress is now {$remaining}/{$this->threshold()}.",
                'warning',
                route('student.dashboard'),
                ['booking_request_id' => $request->id],
            );

            $this->audit->record('booking_request.withdrawn', 'Student withdrew from a group request.', $request, [], $student);
        });
    }

    public function expire(BookingRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            $request = BookingRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== BookingRequestStatus::Pending) {
                return;
            }

            $request->update([
                'status' => BookingRequestStatus::Expired->value,
                'failure_reason' => 'Not enough student participants before the submission deadline.',
            ]);

            $students = $request->members()->with('student')->get()->pluck('student');

            $this->notifications->sendMany(
                $students,
                'Group request expired',
                "Your request for {$request->room->name} did not reach {$this->threshold()} participants before the deadline.",
                'warning',
                route('student.requests.show', $request),
                ['booking_request_id' => $request->id],
            );

            $this->audit->record('booking_request.expired', 'Student group request expired.', $request);
        });
    }

    /**
     * @return int number of expired requests
     */
    public function expireDueRequests(): int
    {
        $count = 0;

        BookingRequest::query()
            ->where('status', BookingRequestStatus::Pending->value)
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function ($requests) use (&$count): void {
                foreach ($requests as $request) {
                    $this->expire($request);
                    $count++;
                }
            });

        return $count;
    }

    public function cancelByAdmin(BookingRequest $request, User $admin, string $reason): void
    {
        DB::transaction(function () use ($request, $admin, $reason): void {
            $request = BookingRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! in_array($request->status, [BookingRequestStatus::Pending, BookingRequestStatus::Confirmed], true)) {
                throw ValidationException::withMessages([
                    'request' => 'This request is already closed.',
                ]);
            }

            if ($request->status === BookingRequestStatus::Confirmed && $request->confirmedBooking) {
                $this->bookings->cancel($request->confirmedBooking, $admin, $reason, true);
            }

            $request->update([
                'status' => BookingRequestStatus::Cancelled->value,
                'failure_reason' => $reason,
            ]);

            $this->notifications->sendMany(
                $request->members()->with('student')->get()->pluck('student'),
                'Group request cancelled by administrator',
                "Your request for {$request->room->name} was cancelled. Reason: {$reason}",
                'danger',
                route('notifications.index'),
                ['booking_request_id' => $request->id],
            );

            $this->audit->record(
                'booking_request.admin_cancelled',
                'Administrator cancelled a student group request.',
                $request,
                ['reason' => $reason],
                $admin,
            );
        });
    }

    public function threshold(): int
    {
        return max(3, $this->settings->rule('student_confirmation_threshold'));
    }

    private function confirm(BookingRequest $request, Room $room): void
    {
        try {
            $this->bookings->assertNoConflict(
                $room,
                $request->booking_date->format('Y-m-d'),
                $request->start_time,
                $request->end_time,
            );
        } catch (ValidationException $exception) {
            $request->update([
                'status' => BookingRequestStatus::Cancelled->value,
                'failure_reason' => 'The room was reserved by another booking before the group was completed.',
            ]);

            $this->notifications->sendMany(
                $request->members()->with('student')->get()->pluck('student'),
                'Group request could not be confirmed',
                "{$request->room->name} was taken before your group reached {$this->threshold()} participants. Please choose another slot.",
                'danger',
                route('student.dashboard'),
                ['booking_request_id' => $request->id],
            );

            return;
        }

        $startAt = Carbon::parse($request->booking_date->format('Y-m-d').' '.$request->start_time);
        $members = $request->members()->orderBy('joined_at')->get();
        $first = $members->first();

        $booking = Booking::query()->create([
            'reference' => $this->bookings->generateReference(),
            'room_id' => $request->room_id,
            'lecturer_id' => $request->lecturer_id,
            'class_id' => $request->class_id,
            'course_id' => $request->course_id,
            'requested_by' => $first?->student_id,
            'source' => BookingSource::StudentRequest->value,
            'booking_date' => $request->booking_date->format('Y-m-d'),
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => $startAt->copy()->addMinutes($this->rule('no_show_minutes')),
            'notes' => 'Automatically confirmed by student group request.',
        ]);

        $booking->students()->sync($members->pluck('student_id')->all());

        $request->update([
            'status' => BookingRequestStatus::Confirmed->value,
            'confirmed_booking_id' => $booking->id,
            'failure_reason' => null,
        ]);

        $this->roomStatus->sync($room, RoomStatusService::SOURCE_SYSTEM, $booking);

        $students = User::query()->whereIn('id', $members->pluck('student_id'))->get();

        $this->notifications->sendMany(
            $students,
            'Group booking confirmed',
            "{$request->room->name} is confirmed for {$request->booking_date->format('D, d M Y')} at "
                .substr($request->start_time, 0, 5).'–'.substr($request->end_time, 0, 5).'.',
            'success',
            route('student.requests.show', $request),
            ['booking_id' => $booking->id, 'booking_request_id' => $request->id],
        );

        $this->notifications->send(
            $request->lecturer,
            'New student group booking',
            "A group booking for {$request->course?->name} was confirmed in {$request->room->name}. Check-in is required.",
            'info',
            route('lecturer.bookings.show', $booking),
            ['booking_id' => $booking->id],
        );

        $this->audit->record(
            'booking_request.confirmed',
            "Student group request automatically confirmed with {$members->count()} participants.",
            $request,
            ['booking_id' => $booking->id, 'participants' => $members->count()],
        );
    }

    private function guardAgainstStudentDoubleBooking(User $student, BookingRequest $request): void
    {
        $overlappingRequest = BookingMember::query()
            ->where('student_id', $student->id)
            ->whereHas('bookingRequest', function ($query) use ($request): void {
                $query->where('status', BookingRequestStatus::Pending->value)
                    ->where('id', '!=', $request->id)
                    ->whereDate('booking_date', $request->booking_date->format('Y-m-d'))
                    ->whereTime('start_time', '<', $request->end_time)
                    ->whereTime('end_time', '>', $request->start_time);
            })
            ->exists();

        if ($overlappingRequest) {
            throw ValidationException::withMessages([
                'request' => 'You already participate in another group request for an overlapping time.',
            ]);
        }

        $confirmedOverlap = $student->studentBookings()
            ->whereDate('booking_date', $request->booking_date->format('Y-m-d'))
            ->whereTime('start_time', '<', $request->end_time)
            ->whereTime('end_time', '>', $request->start_time)
            ->whereIn('status', [BookingStatus::Scheduled->value, BookingStatus::InUse->value])
            ->exists();

        if ($confirmedOverlap) {
            throw ValidationException::withMessages([
                'request' => 'You already have a confirmed reservation at this time.',
            ]);
        }
    }

    /**
     * @param  array{room_id: int, booking_date: string, start_time: string, end_time: string}  $slot
     */
    private function matchKey(array $slot, int $classId, int $courseId, int $lecturerId): string
    {
        return hash('sha256', implode('|', [
            $slot['room_id'],
            $lecturerId,
            $classId,
            $courseId,
            $slot['booking_date'],
            $slot['start_time'],
            $slot['end_time'],
        ]));
    }

    private function rule(string $name): int
    {
        return $this->settings->rule($name);
    }
}
