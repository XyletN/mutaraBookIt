<?php

namespace Database\Factories;

use App\Enums\BookingRequestStatus;
use App\Models\BookingRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BookingRequest>
 */
class BookingRequestFactory extends Factory
{
    protected $model = BookingRequest::class;

    public function definition(): array
    {
        $date = now()->addDay();
        $start = '10:00';
        $end = '11:40';

        return [
            'match_key' => hash('sha256', Str::uuid()->toString()),
            'room_id' => Room::factory(),
            'lecturer_id' => User::factory()->lecturer(),
            'class_id' => Classroom::factory(),
            'course_id' => Course::factory(),
            'booking_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'status' => BookingRequestStatus::Pending->value,
            'expires_at' => $date->copy()->setTime(9, 30),
            'created_by' => User::factory()->student(),
        ];
    }
}
