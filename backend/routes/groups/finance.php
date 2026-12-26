<?php

use App\Http\Controllers\Api\V1\Finance\FinanceController;
use App\Http\Controllers\Api\V1\Finance\GatewayWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 5 — Finance, Fees & Accounting Internal API (/api/v1/finance/...)
|--------------------------------------------------------------------------
| Enforces documented G5 permissions:
|   finance:read, finance:invoice, finance:collect, finance:expense,
|   finance:report, finance:refund (+ finance:approve / finance:audit for SoD).
| school_auditor holds read/report/audit permissions ONLY (403 on all mutations).
*/

// Public signed webhook (HMAC SHA-256 verified)
Route::post('/gateway/webhook', [GatewayWebhookController::class, 'handle']);

// Read routes
Route::middleware('permission:finance:read')->group(function () {
    Route::get('/dashboard', [FinanceController::class, 'dashboard']);
    Route::get('/invoices', [FinanceController::class, 'invoices']);
    Route::get('/invoices/{id}', [FinanceController::class, 'showInvoice']);
    Route::get('/payments', [FinanceController::class, 'payments']);
    Route::get('/receipts/{receiptNo}', [FinanceController::class, 'receipt']);
    Route::get('/scholarships', [FinanceController::class, 'scholarships']);
    Route::get('/expenses', [FinanceController::class, 'expenses']);
    Route::get('/budgets', [FinanceController::class, 'budgets']);
    Route::get('/adjustments', [FinanceController::class, 'adjustments']);
    Route::get('/debts', [FinanceController::class, 'debts']);
    Route::get('/payment-plans', [FinanceController::class, 'paymentPlans']);
    Route::get('/reconciliations', [FinanceController::class, 'reconciliations']);
    Route::get('/fee-structures', [FinanceController::class, 'feeStructures']);
    Route::get('/students', [FinanceController::class, 'studentsLookup']);
    Route::get('/departments', [FinanceController::class, 'departmentsLookup']);
});

// Reports strictly require finance:report
Route::middleware('permission:finance:report')->group(function () {
    Route::get('/reports/summary', [FinanceController::class, 'reportsSummary']);
    Route::get('/reports/cashbook', [FinanceController::class, 'reportsCashbook']);
});

Route::get('/audit-logs', [FinanceController::class, 'auditLogs'])
    ->middleware('permission:finance:audit,audit:read');

// Write routes separated by least-privilege permissions
Route::post('/payments', [FinanceController::class, 'storePayment'])
    ->middleware('permission:finance:collect');

Route::post('/reconciliations/close-day', [FinanceController::class, 'closeDay'])
    ->middleware('permission:finance:collect');

Route::post('/fee-structures', [FinanceController::class, 'storeFeeStructure'])
    ->middleware('permission:finance:invoice');

Route::post('/fee-structures/{id}/toggle-status', [FinanceController::class, 'toggleFeeStructureStatus'])
    ->middleware('permission:finance:invoice');

Route::post('/invoices/batch-generate', [FinanceController::class, 'batchGenerateInvoices'])
    ->middleware('permission:finance:invoice');

Route::post('/invoices/{id}/void', [FinanceController::class, 'voidInvoice'])
    ->middleware('permission:finance:invoice');

Route::post('/scholarships', [FinanceController::class, 'storeScholarship'])
    ->middleware('permission:finance:invoice');

Route::post('/scholarships/{id}/decide', [FinanceController::class, 'decideScholarship'])
    ->middleware('permission:finance:approve');

Route::post('/payment-plans', [FinanceController::class, 'storePaymentPlan'])
    ->middleware('permission:finance:invoice');

Route::post('/expenses', [FinanceController::class, 'storeExpense'])
    ->middleware('permission:finance:expense');

Route::post('/expenses/{id}/approve', [FinanceController::class, 'approveExpense'])
    ->middleware('permission:finance:approve');

Route::post('/expenses/{id}/reject', [FinanceController::class, 'rejectExpense'])
    ->middleware('permission:finance:approve');

Route::put('/budgets', [FinanceController::class, 'updateBudget'])
    ->middleware('permission:finance:approve');

Route::put('/budgets/{id}', [FinanceController::class, 'updateBudget'])
    ->middleware('permission:finance:approve');

Route::post('/adjustments', [FinanceController::class, 'storeAdjustment'])
    ->middleware('permission:finance:refund');

Route::post('/adjustments/{id}/decide', [FinanceController::class, 'decideAdjustment'])
    ->middleware('permission:finance:refund,finance:approve');
