<?php

use App\Modules\SecuritySmartBuilding\Controllers\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('security')->group(function () {
    Route::get('/overview', [SecurityController::class, 'overview']);
    Route::get('/visitors', [SecurityController::class, 'visitors']);
    Route::post('/visitors', [SecurityController::class, 'createVisitor']);
    Route::post('/visitors/{id}/checkout', [SecurityController::class, 'checkoutVisitor']);
    Route::get('/access', [SecurityController::class, 'access']);
    Route::post('/access/hardware-event', [SecurityController::class, 'ingestHardwareEvent']);
    Route::post('/access/emergency-toggle', [SecurityController::class, 'emergencyLockToggle']);
    Route::get('/keys', [SecurityController::class, 'keys']);
    Route::post('/keys/{id}/action', [SecurityController::class, 'keyAction']);
    Route::get('/incidents', [SecurityController::class, 'incidents']);
    Route::post('/incidents', [SecurityController::class, 'createIncident']);
    Route::post('/incidents/{id}/transition', [SecurityController::class, 'transitionIncident']);
    Route::get('/guards-patrol', [SecurityController::class, 'guardsPatrol']);
    Route::post('/patrols/{id}/complete', [SecurityController::class, 'completePatrol']);
    Route::get('/cctv-emergency', [SecurityController::class, 'cctvEmergency']);
    Route::post('/alarms/{id}/update', [SecurityController::class, 'updateAlarm']);
    Route::get('/property-audit', [SecurityController::class, 'propertyAudit']);
    Route::post('/property-logs', [SecurityController::class, 'createPropertyLog']);
});

