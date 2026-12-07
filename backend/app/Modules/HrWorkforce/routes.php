<?php

use App\Modules\HrWorkforce\Controllers\HrController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('hr')->group(function () {
    Route::get('/overview', [HrController::class, 'overview']);
    Route::get('/employees', [HrController::class, 'employees']);
    Route::get('/attendance-roster', [HrController::class, 'attendanceRoster']);
    Route::get('/leave', [HrController::class, 'leave']);
    Route::post('/leave/{id}/approve', [HrController::class, 'approveLeave']);
    Route::get('/payroll', [HrController::class, 'payroll']);
    Route::post('/payroll/{id}/approve', [HrController::class, 'approvePayroll']);
    Route::get('/recruitment', [HrController::class, 'recruitment']);
    Route::get('/training-compliance', [HrController::class, 'trainingCompliance']);
    Route::get('/discipline-welfare', [HrController::class, 'disciplineWelfare']);
    Route::get('/audit-logs', [HrController::class, 'auditLogs']);
});

