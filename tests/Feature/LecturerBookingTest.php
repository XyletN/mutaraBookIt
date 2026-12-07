<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\MutaraBookItNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LecturerBookingTest extends TestCase
{
    use RefreshDatabase;

    private StudyProgram $program;

    private Classroom $classroom;

    private Course $course;

    private Room $room;

    private User $lecturer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $this->program = StudyProgram::factory()->create();
        $this->classroom = Classroom::factory()->create(['study_program_id' => $this->program->id]);
        $this->course = Course::factory()->create(['study_program_id' => $this->program->id]);
        $this->room = Room::factory()->create();
        $this->lecturer = User::factory()->lecturer()->create();
    }

    public function test_lecturer_can_create_a_booking(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.store'), $this->payload());

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('lecturer.bookings.show', $booking));

        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertSame($this->lecturer->id, $booking->lecturer_id);
        $this->assertSame($this->room->id, $booking->room_id);
        $this->assertNotNull($booking->checkin_expires_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.created']);
        Notification::assertSentTo($this->lecturer, MutaraBookItNotification::class);
    }

    public function test_students_cannot_create_lecturer_bookings(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post(route('lecturer.bookings.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_overlapping_bookings_are_rejected(): void
    {
        Booking::factory()->create([
            'room_id' => $this->room->id,
            'booking_date' => '2026-06-02',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'status' => BookingStatus::Scheduled->value,
        ]);

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.store'), $this->payload())
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_course_must_belong_to_the_class_program(): void
    {
        $otherProgram = StudyProgram::factory()->create();
        $otherCourse = Course::factory()->create(['study_program_id' => $otherProgram->id]);

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.store'), $this->payload(['course_id' => $otherCourse->id]))
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_bookings_outside_staffed_hours_are_rejected(): void
    {
        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.store'), $this->payload([
                'start_time' => '05:00',
                'end_time' => '06:00',
            ]))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_lecturer_can_check_in_within_the_window(): void
    {
        Notification::fake();

        $booking = $this->scheduledBooking();
        $this->travelTo(Carbon::parse('2026-06-02 09:55:00'));

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.check-in', $booking), [
                'room_id' => $this->room->id,
                'qr_token' => $this->room->qr_token,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame(BookingStatus::InUse, $booking->status);
        $this->assertNotNull($booking->checked_in_at);
        $this->assertSame($this->lecturer->id, $booking->checked_in_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.checked_in']);
        Notification::assertSentTo($this->lecturer, MutaraBookItNotification::class);
    }

    public function test_check_in_rejects_an_invalid_qr_token(): void
    {
        $booking = $this->scheduledBooking();
        $this->travelTo(Carbon::parse('2026-06-02 09:55:00'));

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.check-in', $booking), [
                'room_id' => $this->room->id,
                'qr_token' => 'not-the-real-token',
            ])
            ->assertSessionHasErrors('qr_token');

        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
    }

    public function test_check_in_before_the_window_is_rejected(): void
    {
        $booking = $this->scheduledBooking();
        $this->travelTo(Carbon::parse('2026-06-02 09:30:00'));

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.bookings.check-in', $booking), [
                'room_id' => $this->room->id,
                'qr_token' => $this->room->qr_token,
            ])
            ->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
    }

    public function test_another_lecturer_cannot_check_in_to_the_booking(): void
    {
        $booking = $this->scheduledBooking();
        $otherLecturer = User::factory()->lecturer()->create();
        $this->travelTo(Carbon::parse('2026-06-02 09:55:00'));

        $this->actingAs($otherLecturer)
            ->post(route('lecturer.bookings.check-in', $booking), [
                'room_id' => $this->room->id,
                'qr_token' => $this->room->qr_token,
            ])
            ->assertForbidden();

        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
    }

    public function test_admin_can_cancel_a_scheduled_booking(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $booking = $this->scheduledBooking();

        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $booking), ['reason' => 'Lecturer unavailable'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('Lecturer unavailable', $booking->cancellation_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.admin_cancelled']);
        Notification::assertSentTo($this->lecturer, MutaraBookItNotification::class);
    }

    public function test_lecturer_cannot_cancel_another_lecturers_booking(): void
    {
        $booking = $this->scheduledBooking();
        $otherLecturer = User::factory()->lecturer()->create();

        $this->actingAs($otherLecturer)
            ->post(route('lecturer.bookings.cancel', $booking), ['reason' => 'Not mine'])
            ->assertForbidden();

        $this->assertSame(BookingStatus::Scheduled, $booking->refresh()->status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'room_id' => $this->room->id,
            'class_id' => $this->classroom->id,
            'course_id' => $this->course->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
        ], $overrides);
    }

    private function scheduledBooking(): Booking
    {
        return Booking::factory()->create([
            'room_id' => $this->room->id,
            'lecturer_id' => $this->lecturer->id,
            'requested_by' => $this->lecturer->id,
            'class_id' => $this->classroom->id,
            'course_id' => $this->course->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => Carbon::parse('2026-06-02 10:10:00'),
        ]);
    }
}
