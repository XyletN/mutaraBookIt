<?php

namespace Tests\Feature;

use App\Enums\BookingRequestStatus;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\MutaraBookItNotification;
use App\Services\LifecycleService;
use App\Services\RoomStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudentGroupBookingTest extends TestCase
{
    use RefreshDatabase;

    private StudyProgram $program;

    private Classroom $classroom;

    private Course $course;

    private Room $room;

    private User $lecturer;

    /**
     * @var array<int, User>
     */
    private array $students = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $this->program = StudyProgram::factory()->create();
        $this->classroom = Classroom::factory()->create(['study_program_id' => $this->program->id]);
        $this->course = Course::factory()->create(['study_program_id' => $this->program->id]);
        $this->room = Room::factory()->create();
        $this->lecturer = User::factory()->lecturer()->create();

        foreach (range(1, 4) as $index) {
            $this->students[] = $this->makeStudent($this->classroom, "NIM00{$index}");
        }
    }

    public function test_group_request_stays_pending_until_the_threshold_is_reached(): void
    {
        Notification::fake();

        $this->submit($this->students[0])
            ->assertRedirect(route('student.requests.show', BookingRequest::query()->firstOrFail()));

        $request = BookingRequest::query()->firstOrFail();

        $this->assertSame(BookingRequestStatus::Pending, $request->status);
        $this->assertSame(1, $request->participantCount());
        $this->assertDatabaseCount('bookings', 0);

        $this->submit($this->students[1])->assertSessionHasNoErrors();

        $request->refresh();

        $this->assertSame(BookingRequestStatus::Pending, $request->status);
        $this->assertSame(2, $request->participantCount());
        $this->assertDatabaseCount('bookings', 0);

        $this->submit($this->students[2])->assertSessionHasNoErrors();

        $request->refresh();

        $this->assertSame(BookingRequestStatus::Confirmed, $request->status);
        $this->assertSame(3, $request->participantCount());
        $this->assertNotNull($request->confirmed_booking_id);

        $booking = Booking::query()->firstOrFail();

        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertSame(BookingSource::StudentRequest, $booking->source);
        $this->assertSame(3, $booking->students()->count());
        $this->assertSame(3, $request->confirmedBooking->students()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking_request.confirmed']);
        Notification::assertSentTo($this->students[2], MutaraBookItNotification::class);
    }

    public function test_pending_requests_do_not_lock_the_room(): void
    {
        $this->submit($this->students[0])->assertSessionHasNoErrors();
        $this->submit($this->students[1])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('booking_requests', 1);

        $roomStatus = app(RoomStatusService::class);
        $this->assertSame('empty', $roomStatus->status($this->room)->value);

        $response = $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.store'), $this->bookingPayload());

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_students_can_only_request_for_their_own_class(): void
    {
        $otherClassroom = Classroom::factory()->create(['study_program_id' => $this->program->id]);
        $outsider = $this->makeStudent($otherClassroom, 'NIM9999');

        $this->submit($outsider)
            ->assertSessionHasErrors('class_id');

        $this->assertDatabaseCount('booking_requests', 0);
        $this->assertDatabaseCount('booking_members', 0);
    }

    public function test_a_student_cannot_join_the_same_request_twice(): void
    {
        $this->submit($this->students[0])->assertSessionHasNoErrors();

        $this->submit($this->students[0])
            ->assertSessionHasErrors('request');

        $request = BookingRequest::query()->firstOrFail();

        $this->assertSame(1, $request->participantCount());
    }

    public function test_requests_are_rejected_after_the_submission_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-06-02 09:35:00'));

        $this->submit($this->students[0])
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('booking_requests', 0);
    }

    public function test_lifecycle_expires_requests_that_did_not_reach_the_threshold(): void
    {
        Notification::fake();

        $this->submit($this->students[0])->assertSessionHasNoErrors();

        $request = BookingRequest::query()->firstOrFail();

        $this->travelTo(Carbon::parse('2026-06-02 09:31:00'));

        app(LifecycleService::class)->run();

        $request->refresh();

        $this->assertSame(BookingRequestStatus::Expired, $request->status);
        $this->assertNotNull($request->failure_reason);
        $this->assertDatabaseCount('bookings', 0);
        Notification::assertSentTo($this->students[0], MutaraBookItNotification::class);
    }

    public function test_pending_group_requests_are_private_to_their_members(): void
    {
        $this->submit($this->students[0])->assertSessionHasNoErrors();

        $request = BookingRequest::query()->firstOrFail();

        $this->actingAs($this->students[1])
            ->get(route('student.requests.show', $request))
            ->assertForbidden();

        $this->actingAs($this->students[0])
            ->get(route('student.requests.show', $request))
            ->assertOk();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.requests.show', $request))
            ->assertOk();
    }

    public function test_student_can_withdraw_and_last_member_deletes_the_request(): void
    {
        $this->submit($this->students[0])->assertSessionHasNoErrors();

        $request = BookingRequest::query()->firstOrFail();

        $this->actingAs($this->students[0])
            ->post(route('student.requests.withdraw', $request))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('booking_requests', 0);
        $this->assertDatabaseCount('booking_members', 0);
    }

    private function makeStudent(Classroom $classroom, string $nim): User
    {
        $student = User::factory()->student()->create();

        StudentProfile::query()->create([
            'user_id' => $student->id,
            'study_program_id' => $this->program->id,
            'class_id' => $classroom->id,
            'nim' => $nim,
        ]);

        return $student;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function submit(User $student, array $overrides = []): TestResponse
    {
        return $this->actingAs($student)->post(route('student.booking-requests.store'), array_merge([
            'room_id' => $this->room->id,
            'lecturer_id' => $this->lecturer->id,
            'course_id' => $this->course->id,
            'class_id' => $this->classroom->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ], $overrides));
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(): array
    {
        return [
            'room_id' => $this->room->id,
            'class_id' => $this->classroom->id,
            'course_id' => $this->course->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ];
    }
}
