<?php

use App\Http\Controllers\Api\V1\Platform\AuthController;
use App\Http\Controllers\Api\V1\Platform\PlatformController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 1 — Core Platform, Auth & Reference Data (/api/v1/platform/...)
|--------------------------------------------------------------------------
*/

// Public auth endpoints
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

// Authenticated Sanctum session & device routes (G1 Modules 1 & 8)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/sessions', [AuthController::class, 'sessions']);
    Route::delete('/sessions/{id}', [AuthController::class, 'revokeSession']);
});

// Reference data spine (G1 Modules 3, 4, 5 & 6)
Route::get('/school/profile', [PlatformController::class, 'schoolProfile'])
    ->middleware('permission:school:read,school:manage');

Route::get('/academic-years', [PlatformController::class, 'academicYears'])
    ->middleware('permission:school:read,year:manage');

Route::post('/academic-years', [PlatformController::class, 'storeAcademicYear'])
    ->middleware('permission:year:manage');

Route::get('/departments', [PlatformController::class, 'departments'])
    ->middleware('permission:school:read,school:manage,finance:read');

Route::get('/holidays', [PlatformController::class, 'holidays'])
    ->middleware('permission:school:read,year:manage');

Route::get('/roles', [PlatformController::class, 'roles'])
    ->middleware('permission:roles:manage,users:write');
