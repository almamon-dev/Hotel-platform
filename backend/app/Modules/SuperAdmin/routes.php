<?php

use App\Modules\SuperAdmin\Controllers\SuperAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('super-admin')->group(function (): void {
    Route::get('/overview', [SuperAdminController::class, 'overview']);
    Route::get('/tenants', [SuperAdminController::class, 'tenants']);
    Route::post('/tenants', [SuperAdminController::class, 'createTenant']);
    Route::patch('/tenants/{tenantId}/status', [SuperAdminController::class, 'updateTenantStatus']);
    Route::post('/tenants/{tenantId}/impersonate', [SuperAdminController::class, 'impersonateTenant']);
    Route::get('/plans', [SuperAdminController::class, 'plans']);
    Route::get('/billing', [SuperAdminController::class, 'billing']);
    Route::get('/operations', [SuperAdminController::class, 'operations']);
    Route::patch('/feature-flags/{flagId}', [SuperAdminController::class, 'toggleFeatureFlag']);
    Route::get('/security', [SuperAdminController::class, 'security']);
});

