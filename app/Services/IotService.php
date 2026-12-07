<?php

namespace App\Services;

use App\Enums\IotDeviceStatus;
use App\Models\IotDevice;
use App\Models\IotLog;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IotService
{
    public function __construct(
        private readonly RoomStatusService $roomStatus,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function recordOccupancy(IotDevice $device, bool $occupied, array $payload = []): IotLog
    {
        return DB::transaction(function () use ($device, $occupied, $payload): IotLog {
            $device = IotDevice::query()->whereKey($device->id)->lockForUpdate()->firstOrFail();
            $recordedAt = isset($payload['recorded_at'])
                ? Carbon::parse($payload['recorded_at'])
                : now();

            $device->update([
                'status' => IotDeviceStatus::Online->value,
                'last_seen_at' => now(),
                'last_occupancy_at' => now(),
                'firmware_version' => $payload['firmware'] ?? $device->firmware_version,
            ]);

            $log = IotLog::query()->create([
                'iot_device_id' => $device->id,
                'room_id' => $device->room_id,
                'type' => 'occupancy',
                'occupied' => $occupied,
                'payload' => $payload,
                'recorded_at' => $recordedAt,
            ]);

            if ($device->room_id) {
                $room = Room::query()->whereKey($device->room_id)->lockForUpdate()->firstOrFail();
                $room->update([
                    'iot_occupied' => $occupied,
                    'iot_last_seen_at' => now(),
                ]);

                $this->roomStatus->sync(
                    $room,
                    RoomStatusService::SOURCE_IOT,
                );
            }

            return $log;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function heartbeat(IotDevice $device, array $payload = []): IotLog
    {
        return DB::transaction(function () use ($device, $payload): IotLog {
            $device = IotDevice::query()->whereKey($device->id)->lockForUpdate()->firstOrFail();

            $device->update([
                'status' => IotDeviceStatus::Online->value,
                'last_seen_at' => now(),
                'firmware_version' => $payload['firmware'] ?? $device->firmware_version,
            ]);

            return IotLog::query()->create([
                'iot_device_id' => $device->id,
                'room_id' => $device->room_id,
                'type' => 'heartbeat',
                'occupied' => null,
                'payload' => $payload,
                'recorded_at' => now(),
            ]);
        });
    }

    public function regenerateToken(IotDevice $device): string
    {
        $credentials = IotDevice::generateCredentials();

        $device->update([
            'token_hash' => $credentials['token_hash'],
            'token_last_four' => $credentials['token_last_four'],
        ]);

        $this->audit->record('iot.device.token_regenerated', "Token regenerated for {$device->name}.", $device);

        return $credentials['token'];
    }
}
