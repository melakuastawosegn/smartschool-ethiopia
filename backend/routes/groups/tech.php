<?php

use App\Http\Controllers\Api\V1\TechOps\AuditTrailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 8 — Reporting, Security & Tech Ops (/api/v1/tech/...)
|--------------------------------------------------------------------------
*/

// Public liveness probe vs DB readiness check
Route::get('/ops/health', [AuditTrailController::class, 'health']);
Route::get('/ops/ready', [AuditTrailController::class, 'ready']);

// Append-only cross-system audit trail viewer (NO update or delete endpoints)
Route::get('/audit-logs', [AuditTrailController::class, 'index'])
    ->middleware('permission:audit:read');
