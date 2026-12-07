<?php

use App\Modules\Pms\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'module:pms'])->group(function (): void {
    Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
    Route::post('/rooms', [DashboardController::class, 'storeRoom']);
    Route::patch('/rooms/{room}/status', [DashboardController::class, 'updateRoomStatus']);
    Route::post('/bookings', [DashboardController::class, 'storeBooking']);
});

