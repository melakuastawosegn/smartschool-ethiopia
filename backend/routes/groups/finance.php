<?php

use App\Http\Controllers\Api\V1\Finance\FinanceController;
use App\Http\Controllers\Api\V1\Finance\GatewayWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 5 — Finance, Fees & Accounting Internal API (/api/v1/finance/...)
|--------------------------------------------------------------------------
*/

// Public signed webhook (HMAC SHA-256 verified)
Route::post('/gateway/webhook', [GatewayWebhookController::class, 'handle']);

// Read routes (school_auditor allowed strictly on GET)
Route::middleware('finance.role:cashier,accountant,finance_director,school_auditor')->group(function () {
    Route::get('/dashboard', [FinanceController::class, 'dashboard']);
    Route::get('/invoices', [FinanceController::class, 'invoices']);
    Route::get('/invoices/{id}', [FinanceController::class, 'showInvoice']);
    Route::get('/payments', [FinanceController::class, 'payments']);
    Route::get('/scholarships', [FinanceController::class, 'scholarships']);
    Route::get('/expenses', [FinanceController::class, 'expenses']);
    Route::get('/budgets', [FinanceController::class, 'budgets']);
    Route::get('/adjustments', [FinanceController::class, 'adjustments']);
    Route::get('/debts', [FinanceController::class, 'debts']);
});

Route::get('/fee-structures', [FinanceController::class, 'feeStructures'])
    ->middleware('finance.role:accountant,finance_director,school_auditor');

Route::get('/audit-logs', [FinanceController::class, 'auditLogs'])
    ->middleware('finance.role:finance_director,school_auditor');

// Write routes separated by role
Route::post('/payments', [FinanceController::class, 'storePayment'])
    ->middleware('finance.role:cashier,accountant');

Route::post('/fee-structures', [FinanceController::class, 'storeFeeStructure'])
    ->middleware('finance.role:accountant,finance_director');

Route::post('/invoices/batch-generate', [FinanceController::class, 'batchGenerateInvoices'])
    ->middleware('finance.role:accountant,finance_director');

Route::post('/expenses', [FinanceController::class, 'storeExpense'])
    ->middleware('finance.role:accountant,finance_director');

Route::post('/expenses/{id}/approve', [FinanceController::class, 'approveExpense'])
    ->middleware('finance.role:finance_director');

Route::post('/adjustments', [FinanceController::class, 'storeAdjustment'])
    ->middleware('finance.role:accountant,finance_director');
