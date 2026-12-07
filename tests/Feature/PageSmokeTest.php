<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_pages_render(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $scenario = $this->scenario();
        $admin = User::factory()->admin()->create();

        $pages = [
            'admin.dashboard' => [],
            'admin.users.index' => [],
            'admin.users.create' => [],
            'admin.users.edit' => [$scenario['student']],
            'admin.rooms.index' => [],
            'admin.rooms.create' => [],
            'admin.rooms.show' => [$scenario['room']],
            'admin.rooms.edit' => [$scenario['room']],
            'admin.rooms.qr' => [$scenario['room']],
            'admin.rooms.history' => [$scenario['room']],
            'admin.programs.index' => [],
            'admin.classes.index' => [],
            'admin.courses.index' => [],
            'admin.years.index' => [],
            'admin.bookings.index' => [],
            'admin.bookings.show' => [$scenario['booking']],
            'admin.requests.index' => [],
            'admin.requests.show' => [$scenario['request']],
            'admin.special-events.index' => [],
            'admin.special-events.create' => [],
            'admin.devices.index' => [],
            'admin.audit-logs.index' => [],
            'admin.settings.edit' => [],
        ];

        foreach ($pages as $name => $parameters) {
            $this->actingAs($admin)
                ->get(route($name, $parameters))
                ->assertOk();
        }
    }

    public function test_lecturer_pages_render(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $scenario = $this->scenario();

        $this->actingAs($scenario['lecturer'])->get(route('lecturer.dashboard'))->assertOk();
        $this->actingAs($scenario['lecturer'])->get(route('lecturer.bookings.show', $scenario['booking']))->assertOk();
        $this->actingAs($scenario['lecturer'])->get(route('rooms.show', $scenario['room']))->assertOk();
        $this->actingAs($scenario['lecturer'])->get(route('profile.edit'))->assertOk();
        $this->actingAs($scenario['lecturer'])->get(route('notifications.index'))->assertOk();
    }

    public function test_student_pages_render(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 09:00:00'));

        $scenario = $this->scenario();

        $this->actingAs($scenario['student'])->get(route('student.dashboard'))->assertOk();
        $this->actingAs($scenario['student'])->get(route('student.requests.show', $scenario['request']))->assertOk();
        $this->actingAs($scenario['student'])->get(route('rooms.show', $scenario['room']))->assertOk();
        $this->actingAs($scenario['student'])->get(route('profile.edit'))->assertOk();
        $this->actingAs($scenario['student'])->get(route('notifications.index'))->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function scenario(): array
    {
        $program = StudyProgram::factory()->create();
        $classroom = Classroom::factory()->create(['study_program_id' => $program->id]);
        $course = Course::factory()->create(['study_program_id' => $program->id]);
        $lecturer = User::factory()->lecturer()->create();
        $student = User::factory()->student()->create();
        $room = Room::factory()->create();

        StudentProfile::query()->create([
            'user_id' => $student->id,
            'study_program_id' => $program->id,
            'class_id' => $classroom->id,
            'nim' => 'NIM-SMOKE-1',
        ]);

        $booking = Booking::factory()->create([
            'room_id' => $room->id,
            'lecturer_id' => $lecturer->id,
            'requested_by' => $lecturer->id,
            'class_id' => $classroom->id,
            'course_id' => $course->id,
            'booking_date' => '2026-06-02',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'status' => BookingStatus::Scheduled->value,
        ]);

        $request = BookingRequest::factory()->create([
            'room_id' => $room->id,
            'lecturer_id' => $lecturer->id,
            'class_id' => $classroom->id,
            'course_id' => $course->id,
            'created_by' => $student->id,
            'booking_date' => '2026-06-03',
            'start_time' => '10:00',
            'end_time' => '11:40',
            'expires_at' => Carbon::parse('2026-06-03 09:30:00'),
        ]);

        $request->members()->create([
            'student_id' => $student->id,
            'joined_at' => now(),
        ]);

        return compact('program', 'classroom', 'course', 'lecturer', 'student', 'room', 'booking', 'request');
    }
}
