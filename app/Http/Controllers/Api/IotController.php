<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Services\IotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IotController extends Controller
{
    public function occupancy(Request $request, IotService $service): JsonResponse
    {
        if (! config('mutarobookit.iot.enabled')) {
            return response()->json(['message' => 'IoT integration is disabled.'], 503);
        }

        $validated = $request->validate([
            'occupied' => ['required', 'boolean'],
            'firmware' => ['nullable', 'string', 'max:50'],
            'recorded_at' => ['nullable', 'date'],
        ]);

        /** @var IotDevice $device */
        $device = $request->attributes->get('iot_device');

        $log = $service->recordOccupancy(
            $device,
            (bool) $validated['occupied'],
            array_filter([
                'firmware' => $validated['firmware'] ?? null,
                'recorded_at' => $validated['recorded_at'] ?? null,
                'source' => 'esp32',
            ])
        );

        return response()->json([
            'message' => 'Occupancy recorded.',
            'log_id' => $log->id,
            'occupied' => $log->occupied,
            'room_id' => $log->room_id,
            'recorded_at' => $log->recorded_at->toIso8601String(),
        ]);
    }

    public function heartbeat(Request $request, IotService $service): JsonResponse
    {
        if (! config('mutarobookit.iot.enabled')) {
            return response()->json(['message' => 'IoT integration is disabled.'], 503);
        }

        /** @var IotDevice $device */
        $device = $request->attributes->get('iot_device');

        $validated = $request->validate([
            'firmware' => ['nullable', 'string', 'max:50'],
            'uptime_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $log = $service->heartbeat($device, array_filter($validated, fn ($value): bool => $value !== null));

        return response()->json([
            'message' => 'Heartbeat accepted.',
            'log_id' => $log->id,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var IotDevice $device */
        $device = $request->attributes->get('iot_device');

        return response()->json([
            'device_uid' => $device->device_uid,
            'name' => $device->name,
            'room' => $device->room?->only(['id', 'name', 'building', 'floor']),
            'status' => $device->status,
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
        ]);
    }
}
