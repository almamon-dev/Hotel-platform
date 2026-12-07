<?php

use App\Modules\FrontDesk\Controllers\FrontDeskController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('front-desk')->group(function () {
    Route::get('/overview', [FrontDeskController::class, 'overview']);
    Route::get('/tape-chart', [FrontDeskController::class, 'tapeChart']);
    Route::get('/reservations', [FrontDeskController::class, 'reservations']);
    Route::post('/reservations', [FrontDeskController::class, 'createReservation']);
    Route::post('/reservations/{id}/check-in', [FrontDeskController::class, 'checkIn']);
    Route::post('/reservations/{id}/check-out', [FrontDeskController::class, 'checkOut']);
    Route::post('/reservations/{id}/cancel', [FrontDeskController::class, 'cancelReservation']);
    Route::get('/folios', [FrontDeskController::class, 'folios']);
    Route::post('/folios/{id}/charges', [FrontDeskController::class, 'postCharge']);
    Route::post('/folios/{id}/payments', [FrontDeskController::class, 'postPayment']);
    Route::post('/folios/{id}/adjustments', [FrontDeskController::class, 'postAdjustment']);
    Route::get('/guests', [FrontDeskController::class, 'guests']);
    Route::post('/guests', [FrontDeskController::class, 'createGuest']);
    Route::get('/operations', [FrontDeskController::class, 'operations']);
    Route::post('/key-cards', [FrontDeskController::class, 'issueKeyCard']);
    Route::patch('/key-cards/{id}/revoke', [FrontDeskController::class, 'revokeKeyCard']);
    Route::post('/requests', [FrontDeskController::class, 'createRequest']);
    Route::patch('/requests/{id}/status', [FrontDeskController::class, 'updateRequestStatus']);
    Route::get('/cashier-shift', [FrontDeskController::class, 'cashierShift']);
    Route::post('/cashier-shift/open', [FrontDeskController::class, 'openShift']);
    Route::post('/cashier-shift/close', [FrontDeskController::class, 'closeShift']);
});

