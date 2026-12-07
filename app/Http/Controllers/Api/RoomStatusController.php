<?php

namespace App\Http\Controllers\Api;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Services\RoomStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class RoomStatusController extends Controller
{
    public function index(RoomStatusService $statusService): JsonResponse
    {
        $rooms = Cache::remember('display.rooms', now()->addSeconds(10), function () use ($statusService): array {
            return $statusService->displayRooms()->all();
        });

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'summary' => [
                'occupied' => collect($rooms)->where('status', RoomStatus::InUse->value)->count(),
                'scheduled' => collect($rooms)->where('status', RoomStatus::Scheduled->value)->count(),
                'empty' => collect($rooms)->where('status', RoomStatus::Empty->value)->count(),
            ],
            'rooms' => $rooms,
        ]);
    }
}
