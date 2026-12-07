<?php

use App\Modules\GmExecutive\Controllers\GmExecutiveController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('gm')->group(function () {
    Route::get('/overview', [GmExecutiveController::class, 'overview']);
    Route::get('/revenue-occupancy', [GmExecutiveController::class, 'revenueOccupancy']);
    Route::get('/forecast-channels', [GmExecutiveController::class, 'forecastChannels']);
    Route::get('/departments-gop', [GmExecutiveController::class, 'departmentsGop']);
    Route::get('/guest-satisfaction', [GmExecutiveController::class, 'guestSatisfaction']);
    Route::get('/approvals-alerts', [GmExecutiveController::class, 'approvalsAlerts']);
    Route::post('/approvals/{id}/decide', [GmExecutiveController::class, 'decideApproval']);
    Route::post('/delegations', [GmExecutiveController::class, 'createDelegation']);
    Route::patch('/alerts/{id}/status', [GmExecutiveController::class, 'updateAlertStatus']);
    Route::patch('/alert-rules/{id}', [GmExecutiveController::class, 'updateAlertRule']);
    Route::get('/reports-benchmark', [GmExecutiveController::class, 'reportsBenchmark']);
    Route::post('/reports/schedule', [GmExecutiveController::class, 'createReportSchedule']);
    Route::post('/ai-assistant', [GmExecutiveController::class, 'aiAssistant']);
});

