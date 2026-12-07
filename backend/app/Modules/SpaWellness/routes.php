<?php

use App\Modules\SpaWellness\Controllers\LeisureController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('leisure')->group(function () {
    Route::get('/overview', [LeisureController::class, 'overview']);
    Route::post('/bookings', [LeisureController::class, 'createBooking']);
    Route::get('/spa', [LeisureController::class, 'spa']);
    Route::get('/events', [LeisureController::class, 'events']);
    Route::get('/transport', [LeisureController::class, 'transport']);
    Route::get('/gym', [LeisureController::class, 'gym']);
    Route::post('/gym/pool/{id}/toggle-lifeguard', [LeisureController::class, 'toggleLifeguard']);
    Route::get('/audit-logs', [LeisureController::class, 'auditLogs']);
});

