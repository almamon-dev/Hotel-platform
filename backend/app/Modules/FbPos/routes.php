<?php

use App\Modules\FbPos\Controllers\FbPosController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('pos')->group(function () {
    Route::get('/overview', [FbPosController::class, 'overview']);
    Route::get('/terminal', [FbPosController::class, 'terminal']);
    Route::post('/orders', [FbPosController::class, 'createOrder']);
    Route::post('/orders/{id}/void-item', [FbPosController::class, 'voidOrderItem']);
    Route::post('/orders/{id}/bill', [FbPosController::class, 'settleBill']);
    Route::get('/kds', [FbPosController::class, 'kds']);
    Route::patch('/kds/items/{id}/status', [FbPosController::class, 'updateKdsStatus']);
    Route::get('/menu-costing', [FbPosController::class, 'menuCosting']);
    Route::patch('/menu-items/{id}/toggle-86', [FbPosController::class, 'toggle86']);
    Route::post('/wastage', [FbPosController::class, 'logWastage']);
    Route::get('/reservations-bar', [FbPosController::class, 'reservationsBar']);
    Route::post('/reservations', [FbPosController::class, 'createTableReservation']);
    Route::patch('/reservations/{id}/status', [FbPosController::class, 'updateReservationStatus']);
    Route::get('/shifts', [FbPosController::class, 'shifts']);
    Route::post('/shifts/z-report', [FbPosController::class, 'closeZReport']);
});

