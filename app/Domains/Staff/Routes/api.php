<?php

use App\Domains\Staff\Http\Controllers\Api\StaffController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Staff API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('staff')->group(function () {
    // Main CRUD
    Route::get('/', [StaffController::class, 'index']);
    Route::post('/', [StaffController::class, 'store']);
    Route::get('/{id}', [StaffController::class, 'show']);
    Route::put('/{id}', [StaffController::class, 'update']);
    Route::delete('/{id}', [StaffController::class, 'destroy']);

    // Schedule management
    Route::post('/{id}/schedule', [StaffController::class, 'assignSchedule']);
    Route::get('/{id}/schedule/today', [StaffController::class, 'todaySchedule']);
    Route::get('/{id}/schedule/weekly', [StaffController::class, 'weeklySchedule']);
    Route::get('/{id}/schedules', [StaffController::class, 'schedules']);

    // Check in/out
    Route::post('/{id}/checkin', [StaffController::class, 'checkIn']);
    Route::post('/{id}/checkout', [StaffController::class, 'checkOut']);

    // Staff filtering and stats
    Route::get('/{id}/stats', [StaffController::class, 'stats']);
    Route::get('/department/{department}', [StaffController::class, 'byDepartment']);
    Route::get('/position/{position}', [StaffController::class, 'byPosition']);
    Route::get('/active', [StaffController::class, 'active']);
    Route::get('/overview', [StaffController::class, 'overview']);
});