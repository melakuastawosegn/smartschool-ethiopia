<?php

use App\Http\Controllers\Api\V1\Students\ExternalStudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 2 External API Routes (/api/v1/students/external/...)
|--------------------------------------------------------------------------
| Child protection rule: health and discipline records are NEVER exposed here.
*/

Route::prefix('v1/students/external')->group(function () {
    Route::get('/students', [ExternalStudentController::class, 'students']);
    Route::get('/guardians/{userId}/students', [ExternalStudentController::class, 'guardianStudents']);
});
