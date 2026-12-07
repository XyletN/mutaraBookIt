<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $date = now()->addDay();
        $start = '10:00';
        $end = '11:40';

        return [
            'reference' => 'RS-'.now()->format('ymd').'-'.fake()->unique()->bothify('#####'),
            'room_id' => Room::factory(),
            'lecturer_id' => User::factory()->lecturer(),
            'class_id' => Classroom::factory(),
            'course_id' => Course::factory(),
            'requested_by' => User::factory()->lecturer(),
            'source' => BookingSource::Lecturer->value,
            'booking_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'status' => BookingStatus::Scheduled->value,
            'checkin_expires_at' => $date->copy()->setTime(10, 10),
            'notes' => null,
        ];
    }

    public function forRoom(Room $room): static
    {
        return $this->state(fn (): array => ['room_id' => $room->id]);
    }

    public function byLecturer(User $lecturer): static
    {
        return $this->state(fn (): array => ['lecturer_id' => $lecturer->id, 'requested_by' => $lecturer->id]);
    }

    public function forClassroom(Classroom $classroom): static
    {
        return $this->state(fn (): array => ['class_id' => $classroom->id]);
    }

    public function forCourse(Course $course): static
    {
        return $this->state(fn (): array => ['course_id' => $course->id]);
    }

    public function inUse(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::InUse->value,
            'checked_in_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::Completed->value,
            'booking_date' => now()->subDay()->toDateString(),
            'completed_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingStatus::Cancelled->value,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Test cancellation',
        ]);
    }
}
