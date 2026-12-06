<?php

use App\Http\Controllers\Api\PricingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/status', [PricingController::class, 'status']);
    Route::post('/pricing/quote', [PricingController::class, 'quote']);
});

