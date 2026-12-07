<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IotDevice;
use App\Models\IotLog;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\IotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IotDeviceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Devices/Index', [
            'devices' => IotDevice::query()
                ->with('room:id,name,building,floor')
                ->orderBy('name')
                ->get()
                ->map(fn (IotDevice $device): array => [
                    'id' => $device->id,
                    'name' => $device->name,
                    'device_uid' => $device->device_uid,
                    'room_id' => $device->room_id,
                    'room' => $device->room?->name,
                    'status' => $device->status,
                    'firmware_version' => $device->firmware_version,
                    'token_last_four' => $device->token_last_four,
                    'last_seen_at' => $device->last_seen_at?->diffForHumans(),
                    'last_occupancy_at' => $device->last_occupancy_at?->diffForHumans(),
                    'is_active' => $device->is_active,
                ]),
            'rooms' => Room::query()->active()->orderBy('name')->get(['id', 'name', 'building', 'floor']),
            'logs' => IotLog::query()
                ->with(['device:id,name', 'room:id,name'])
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(fn (IotLog $log): array => [
                    'id' => $log->id,
                    'device' => $log->device?->name,
                    'room' => $log->room?->name,
                    'type' => $log->type,
                    'occupied' => $log->occupied,
                    'recorded_at' => $log->recorded_at->format('d M Y H:i:s'),
                ]),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'room_id' => ['required', 'exists:rooms,id'],
            'firmware_version' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $credentials = IotDevice::generateCredentials();
        $credentials['name'] = $validated['name'];
        $credentials['room_id'] = $validated['room_id'];
        $credentials['firmware_version'] = $validated['firmware_version'] ?? null;
        $credentials['is_active'] = $request->boolean('is_active', true);
        $credentials['status'] = 'offline';

        $device = IotDevice::query()->create($credentials);

        $audit->record('iot.device_created', "IoT device {$device->name} registered.", $device);

        return redirect()->route('admin.devices.index')
            ->with('success', 'Device registered. Copy the API token now — it will not be shown again.')
            ->with('iot_token', $credentials['token'])
            ->with('iot_device_uid', $device->device_uid);
    }

    public function update(Request $request, IotDevice $device, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'room_id' => ['required', 'exists:rooms,id'],
            'firmware_version' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $device->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        $audit->record('iot.device_updated', "IoT device {$device->name} updated.", $device);

        return back()->with('success', 'Device updated.');
    }

    public function regenerate(IotDevice $device, IotService $service): RedirectResponse
    {
        $token = $service->regenerateToken($device);

        return back()
            ->with('success', 'A new device token was generated. Update the ESP32 firmware.')
            ->with('iot_token', $token)
            ->with('iot_device_uid', $device->device_uid);
    }

    public function destroy(IotDevice $device, AuditService $audit): RedirectResponse
    {
        $device->clearRoomOccupancy();
        $device->delete();
        $audit->record('iot.device_deleted', "IoT device {$device->name} removed.", $device);

        return back()->with('success', 'Device removed.');
    }
}
