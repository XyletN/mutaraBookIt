<?php

use App\Http\Controllers\Api\IotController;
use App\Http\Controllers\Api\RoomStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/rooms/status', [RoomStatusController::class, 'index'])->middleware('throttle:120,1');

Route::prefix('iot')->middleware(['throttle:iot', 'iot.device'])->group(function (): void {
    Route::get('/me', [IotController::class, 'me']);
    Route::post('/occupancy', [IotController::class, 'occupancy']);
    Route::post('/heartbeat', [IotController::class, 'heartbeat']);
});
