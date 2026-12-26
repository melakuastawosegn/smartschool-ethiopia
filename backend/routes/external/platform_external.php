<?php

use App\Http\Controllers\Api\V1\Platform\ExternalPlatformController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 1 External API Routes (/api/v1/platform/external/...)
|--------------------------------------------------------------------------
*/

Route::prefix('v1/platform/external')->group(function () {
    Route::get('/school-profile', [ExternalPlatformController::class, 'schoolProfile']);
    Route::get('/academic-years/current', [ExternalPlatformController::class, 'currentAcademicYear']);
    Route::get('/departments', [ExternalPlatformController::class, 'departments']);
    Route::get('/users/{id}', [ExternalPlatformController::class, 'userSummary']);
});
