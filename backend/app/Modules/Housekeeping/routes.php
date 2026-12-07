<?php

use App\Modules\Housekeeping\Controllers\HousekeepingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('hk')->group(function () {
    Route::get('/overview', [HousekeepingController::class, 'overview']);
    Route::get('/room-board', [HousekeepingController::class, 'roomBoard']);
    Route::post('/rooms/{id}/status', [HousekeepingController::class, 'updateRoomStatus']);
    Route::get('/tasks', [HousekeepingController::class, 'tasks']);
    Route::post('/tasks', [HousekeepingController::class, 'createTask']);
    Route::patch('/tasks/{id}/status', [HousekeepingController::class, 'updateTaskStatus']);
    Route::get('/inspections', [HousekeepingController::class, 'inspections']);
    Route::post('/inspections/{id}/evaluate', [HousekeepingController::class, 'evaluateInspection']);
    Route::get('/minibar-linen', [HousekeepingController::class, 'minibarLinen']);
    Route::post('/minibar/post', [HousekeepingController::class, 'postMinibar']);
    Route::post('/linen/damage', [HousekeepingController::class, 'reportDamagedLinen']);
    Route::post('/lost-found/{id}/claim', [HousekeepingController::class, 'claimLostFound']);
    Route::get('/maintenance', [HousekeepingController::class, 'maintenance']);
    Route::post('/maintenance/requests', [HousekeepingController::class, 'createMaintenanceRequest']);
    Route::patch('/maintenance/requests/{id}/status', [HousekeepingController::class, 'updateMaintenanceStatus']);
    Route::post('/work-orders/{id}/close', [HousekeepingController::class, 'closeWorkOrder']);
    Route::get('/assets-pm', [HousekeepingController::class, 'assetsPm']);
    Route::patch('/assets/{id}/retire', [HousekeepingController::class, 'retireAsset']);
    Route::post('/meter-readings', [HousekeepingController::class, 'recordMeterReading']);
});

