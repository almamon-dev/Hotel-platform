<?php

use App\Modules\TenantOwner\Controllers\TenantOwnerController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('owner')->group(function (): void {
    Route::get('/overview', [TenantOwnerController::class, 'overview']);
    Route::get('/properties', [TenantOwnerController::class, 'properties']);
    Route::post('/properties', [TenantOwnerController::class, 'storeProperty']);
    Route::patch('/properties/{propertyId}/toggle', [TenantOwnerController::class, 'togglePropertyStatus']);
    Route::get('/departments', [TenantOwnerController::class, 'departments']);
    Route::post('/departments', [TenantOwnerController::class, 'storeDepartment']);
    Route::get('/users-roles', [TenantOwnerController::class, 'usersAndRoles']);
    Route::post('/staff', [TenantOwnerController::class, 'inviteStaff']);
    Route::get('/finance-config', [TenantOwnerController::class, 'financeConfig']);
    Route::get('/integrations', [TenantOwnerController::class, 'integrations']);
    Route::post('/api-keys', [TenantOwnerController::class, 'createApiKey']);
    Route::delete('/api-keys/{keyId}', [TenantOwnerController::class, 'revokeApiKey']);
    Route::get('/compliance', [TenantOwnerController::class, 'compliance']);
    Route::patch('/onboarding/{stepId}/toggle', [TenantOwnerController::class, 'toggleOnboardingStep']);
});

