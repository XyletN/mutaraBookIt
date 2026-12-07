<?php

namespace App\Http\Middleware;

use App\Models\IotDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateIotDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $deviceUid = $request->header('X-Device-UID') ?? $request->input('device_uid');

        if (! $token || ! $deviceUid) {
            return response()->json(['message' => 'Device credentials are required.'], 401);
        }

        $device = IotDevice::query()
            ->where('device_uid', $deviceUid)
            ->where('is_active', true)
            ->first();

        if (! $device || ! $device->verifyToken($token)) {
            return response()->json(['message' => 'Invalid device credentials.'], 401);
        }

        $request->attributes->set('iot_device', $device);

        return $next($request);
    }
}
