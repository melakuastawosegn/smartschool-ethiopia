<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SmartSchool Ethiopia SMIS — Shared API Route Mounts (/api/v1/{group})
|--------------------------------------------------------------------------
| Each group edits ONLY its own route file under routes/groups/
| and exposes read-only inter-group APIs under routes/external/.
*/

Route::prefix('v1/platform')->group(base_path('routes/groups/platform.php'));
Route::prefix('v1/students')->group(base_path('routes/groups/students.php'));
Route::prefix('v1/academics')->group(base_path('routes/groups/academics.php'));
Route::prefix('v1/hr')->group(base_path('routes/groups/hr.php'));
Route::prefix('v1/finance')->group(base_path('routes/groups/finance.php'));
Route::prefix('v1/portals')->group(base_path('routes/groups/portals.php'));
Route::prefix('v1/operations')->group(base_path('routes/groups/operations.php'));
Route::prefix('v1/tech')->group(base_path('routes/groups/tech.php'));

// Load isolated external APIs exposed between groups
foreach (glob(__DIR__ . '/external/*.php') as $externalRouteFile) {
    require $externalRouteFile;
}
