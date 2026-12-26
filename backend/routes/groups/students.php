<?php

use App\Http\Controllers\Api\V1\Students\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Group 2 — Student Lifecycle & Welfare (/api/v1/students/...)
|--------------------------------------------------------------------------
| Child-protection rule: health and discipline endpoints require `students:sensitive`.
*/

Route::get('/profiles', [StudentController::class, 'index'])
    ->middleware('permission:students:read,students:write');

Route::get('/profiles/{id}', [StudentController::class, 'show'])
    ->middleware('permission:students:read,students:write');

// Strictly restricted sensitive child-protection endpoints
Route::get('/health/{studentId}', [StudentController::class, 'healthRecord'])
    ->middleware('permission:students:sensitive');

Route::get('/discipline/{studentId}', [StudentController::class, 'disciplineIncidents'])
    ->middleware('permission:students:sensitive');
