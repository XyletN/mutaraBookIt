<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return [
            'code' => Str::upper(fake()->unique()->bothify('RM-###??')),
            'name' => 'Room '.fake()->unique()->bothify('###'),
            'type' => 'classroom',
            'building' => 'Building A',
            'floor' => (string) fake()->numberBetween(1, 4),
            'room_number' => fake()->bothify('A-###'),
            'description' => fake()->sentence(),
            'capacity' => fake()->numberBetween(20, 60),
            'facilities' => ['Projector', 'Air conditioning', 'Whiteboard'],
            'qr_token' => Str::random(48),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
