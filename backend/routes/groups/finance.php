<?php

use App\Http\Controllers\Api\V1\Finance\FinanceController;
use App\Http\Controllers\Api\V1\Finance\GatewayWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 5 — Finance, Fees & Accounting Internal API (/api/v1/finance/...)
|--------------------------------------------------------------------------
| Protected by general RBAC permission middleware (plt_roles -> plt_permissions).
*/

// Public signed webhook (HMAC SHA-256 verified)
Route::post('/gateway/webhook', [GatewayWebhookController::class, 'handle']);

// Read routes (school_auditor holds finance:read & finance:audit, never write permissions)
Route::middleware('permission:finance:read')->group(function () {
    Route::get('/dashboard', [FinanceController::class, 'dashboard']);
    Route::get('/invoices', [FinanceController::class, 'invoices']);
    Route::get('/invoices/{id}', [FinanceController::class, 'showInvoice']);
    Route::get('/payments', [FinanceController::class, 'payments']);
    Route::get('/scholarships', [FinanceController::class, 'scholarships']);
    Route::get('/expenses', [FinanceController::class, 'expenses']);
    Route::get('/budgets', [FinanceController::class, 'budgets']);
    Route::get('/adjustments', [FinanceController::class, 'adjustments']);
    Route::get('/debts', [FinanceController::class, 'debts']);
    Route::get('/fee-structures', [FinanceController::class, 'feeStructures']);
    Route::get('/students', [FinanceController::class, 'studentsLookup']);
    Route::get('/departments', [FinanceController::class, 'departmentsLookup']);
});

Route::get('/audit-logs', [FinanceController::class, 'auditLogs'])
    ->middleware('permission:finance:audit,audit:read');

// Write routes separated by least-privilege permissions
Route::post('/payments', [FinanceController::class, 'storePayment'])
    ->middleware('permission:finance:collect');

Route::post('/fee-structures', [FinanceController::class, 'storeFeeStructure'])
    ->middleware('permission:finance:invoice,finance:write');

Route::post('/invoices/batch-generate', [FinanceController::class, 'batchGenerateInvoices'])
    ->middleware('permission:finance:invoice,finance:write');

Route::post('/expenses', [FinanceController::class, 'storeExpense'])
    ->middleware('permission:finance:expense,finance:write');

Route::post('/expenses/{id}/approve', [FinanceController::class, 'approveExpense'])
    ->middleware('permission:finance:approve');

Route::post('/adjustments', [FinanceController::class, 'storeAdjustment'])
    ->middleware('permission:finance:refund,finance:write');
