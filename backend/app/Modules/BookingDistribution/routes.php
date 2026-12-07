<?php

use App\Modules\BookingDistribution\Controllers\BookingEngineController;
use Illuminate\Support\Facades\Route;

// Public Guest-Facing Booking Engine API
Route::prefix('public/booking-engine')->group(function () {
    Route::get('/search', [BookingEngineController::class, 'publicSearch']);
    Route::post('/hold', [BookingEngineController::class, 'publicHold']);
    Route::post('/checkout', [BookingEngineController::class, 'publicCheckout']);
    Route::post('/webhook', [BookingEngineController::class, 'publicWebhook']);
    Route::get('/booking/{confirmationNo}', [BookingEngineController::class, 'publicLookup']);
    Route::post('/booking/{confirmationNo}/cancel', [BookingEngineController::class, 'publicCancel']);
});

// Hotel-Side Booking Engine Admin API
Route::middleware(['auth:sanctum'])->prefix('booking-engine/admin')->group(function () {
    Route::get('/overview', [BookingEngineController::class, 'adminOverview']);
    Route::post('/config', [BookingEngineController::class, 'adminSaveConfig']);
    Route::get('/offers', [BookingEngineController::class, 'adminOffers']);
    Route::post('/promos', [BookingEngineController::class, 'adminCreatePromo']);
    Route::get('/bookings', [BookingEngineController::class, 'adminBookings']);
    Route::get('/audit', [BookingEngineController::class, 'adminAudit']);
});

