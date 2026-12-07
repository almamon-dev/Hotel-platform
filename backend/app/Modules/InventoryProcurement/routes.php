<?php

use App\Modules\InventoryProcurement\Controllers\InventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('inventory')->group(function () {
    Route::get('/overview', [InventoryController::class, 'overview']);
    Route::get('/items', [InventoryController::class, 'items']);
    Route::get('/stock', [InventoryController::class, 'stock']);
    Route::get('/requisitions', [InventoryController::class, 'requisitions']);
    Route::post('/requisitions/{id}/approve', [InventoryController::class, 'approveRequisition']);
    Route::get('/rfq-po', [InventoryController::class, 'rfqPo']);
    Route::post('/po/{id}/approve', [InventoryController::class, 'approvePo']);
    Route::get('/grn', [InventoryController::class, 'grn']);
    Route::post('/grn/receive-po/{poId}', [InventoryController::class, 'receivePo']);
    Route::get('/issue-transfer', [InventoryController::class, 'issueTransfer']);
    Route::post('/issue-fefo', [InventoryController::class, 'createFefoIssue']);
    Route::get('/counts-wastage', [InventoryController::class, 'countsWastage']);
    Route::get('/suppliers', [InventoryController::class, 'suppliers']);
    Route::get('/analytics', [InventoryController::class, 'analytics']);
});

