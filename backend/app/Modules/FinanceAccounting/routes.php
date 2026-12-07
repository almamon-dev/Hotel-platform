<?php

use App\Modules\FinanceAccounting\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('finance')->group(function () {
    Route::get('/overview', [FinanceController::class, 'overview']);
    Route::get('/night-audit', [FinanceController::class, 'nightAudit']);
    Route::post('/night-audit/steps/{id}/run', [FinanceController::class, 'runNightAuditStep']);
    Route::patch('/night-audit/exceptions/{id}/resolve', [FinanceController::class, 'resolveException']);
    Route::post('/night-audit/rollback', [FinanceController::class, 'rollbackNightAudit']);
    Route::get('/daily-revenue', [FinanceController::class, 'dailyRevenue']);
    Route::get('/gl', [FinanceController::class, 'generalLedger']);
    Route::post('/gl/journals', [FinanceController::class, 'createJournal']);
    Route::post('/gl/journals/{id}/reverse', [FinanceController::class, 'reverseJournal']);
    Route::get('/ar-ap', [FinanceController::class, 'arAp']);
    Route::post('/ap/bills/{id}/pay', [FinanceController::class, 'payApBill']);
    Route::get('/cash-bank', [FinanceController::class, 'cashBank']);
    Route::post('/cash-bank/transactions/{id}/reconcile', [FinanceController::class, 'reconcileTransaction']);
    Route::get('/vat-mushak', [FinanceController::class, 'vatMushak']);
    Route::get('/budget-assets', [FinanceController::class, 'budgetAssets']);
    Route::get('/statements', [FinanceController::class, 'statements']);
    Route::get('/approvals', [FinanceController::class, 'approvals']);
    Route::post('/approvals/{id}/decide', [FinanceController::class, 'decideApproval']);
    Route::get('/audit-logs', [FinanceController::class, 'auditLogs']);
});

