<?php

use App\Modules\RevenueManagement\Controllers\PricingController;
use App\Modules\RevenueManagement\Controllers\RevenueController;
use Illuminate\Support\Facades\Route;

Route::get('/status', [PricingController::class, 'status']);
Route::post('/pricing/quote', [PricingController::class, 'quote']);

Route::middleware('auth:sanctum')->prefix('revenue')->group(function () {
    Route::get('/overview', [RevenueController::class, 'overview']);
    Route::get('/rate-calendar', [RevenueController::class, 'rateCalendar']);
    Route::patch('/rates/{id}', [RevenueController::class, 'updateRate']);
    Route::get('/rate-plans', [RevenueController::class, 'ratePlans']);
    Route::get('/restrictions', [RevenueController::class, 'restrictions']);
    Route::post('/restrictions/{id}/toggle-stop-sell', [RevenueController::class, 'toggleStopSell']);
    Route::get('/forecast-pace', [RevenueController::class, 'forecastPace']);
    Route::get('/competitors', [RevenueController::class, 'competitors']);
    Route::get('/pricing-engine', [RevenueController::class, 'pricingEngine']);
    Route::post('/pricing-engine/recommendations/{id}/decide', [RevenueController::class, 'decideRecommendation']);
    Route::get('/channels', [RevenueController::class, 'channels']);
    Route::get('/groups-promos', [RevenueController::class, 'groupsPromos']);
    Route::get('/audit-logs', [RevenueController::class, 'auditLogs']);
});
