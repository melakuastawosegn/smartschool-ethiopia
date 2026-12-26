<?php

use App\Http\Controllers\Api\V1\Finance\ExternalFinanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 5 External API Routes (for OTHER groups requesting data from us)
|--------------------------------------------------------------------------
| Prefix: /api/v1/finance/external
| Read-only, role-scoped endpoints so other teams never touch our DB tables.
*/

Route::prefix('v1/finance/external')->group(function () {
    Route::get('/dashboard-summary', [ExternalFinanceController::class, 'dashboardSummary']);
    Route::get('/students/{studentId}/clearance', [ExternalFinanceController::class, 'studentClearance']);
    Route::get('/students/{studentId}/statement', [ExternalFinanceController::class, 'studentStatement'])
        ->middleware('finance.role:cashier,accountant,finance_director,school_auditor,student,parent,student_parent');
    Route::get('/receipts/{receiptNo}', [ExternalFinanceController::class, 'receipt']);
    Route::get('/payroll-expenses/{runId}', [ExternalFinanceController::class, 'payrollExpenseStatus']);
    Route::get('/items/{sourceRefId}/status', [ExternalFinanceController::class, 'externalItemStatus']);
    Route::get('/reports/summary', [ExternalFinanceController::class, 'reportsSummary']);
});
