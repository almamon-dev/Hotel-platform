<?php

use App\Modules\SaasPlatform\Controllers\AuthController;
use App\Modules\SaasPlatform\Controllers\ModuleController;
use App\Modules\SaasPlatform\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::get('/tenants/check-domain', [AuthController::class, 'checkDomain']);
Route::get('/tenants/resolve', [AuthController::class, 'resolveTenant']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/modules', [ModuleController::class, 'index']);
    Route::patch('/modules/{moduleKey}', [ModuleController::class, 'toggle']);
    Route::get('/roles', [RoleController::class, 'index']);
    Route::patch('/auth/role', [RoleController::class, 'switchRole']);
});

