<?php

namespace Database\Factories;

use App\Models\IotDevice;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<IotDevice>
 */
class IotDeviceFactory extends Factory
{
    protected $model = IotDevice::class;

    public function definition(): array
    {
        $token = Str::random(48);

        return [
            'room_id' => Room::factory(),
            'name' => 'ESP32 Sensor '.fake()->unique()->numberBetween(1, 999),
            'device_uid' => 'esp32-'.Str::lower(Str::random(10)),
            'token_hash' => Hash::make($token),
            'token_last_four' => substr($token, -4),
            'status' => 'offline',
            'firmware_version' => '1.0.0',
            'is_active' => true,
        ];
    }
}
