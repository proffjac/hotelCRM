<?php

use App\Domains\Staff\Http\Controllers\Web\StaffController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Staff Web Routes
|--------------------------------------------------------------------------
*/

Route::prefix('staff')->group(function () {
    // Main CRUD
    Route::get('/', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/{id}', [StaffController::class, 'show'])->name('staff.show');
    Route::get('/{id}/edit', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/{id}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/{id}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Schedule management
    Route::get('/{id}/schedule/assign', [StaffController::class, 'assignScheduleForm'])->name('staff.schedule.assign-form');
    Route::post('/{id}/schedule', [StaffController::class, 'assignSchedule'])->name('staff.schedule.assign');
    Route::post('/{id}/checkin', [StaffController::class, 'checkIn'])->name('staff.checkin');
    Route::post('/{id}/checkout', [StaffController::class, 'checkOut'])->name('staff.checkout');

    // API-like JSON endpoints
    Route::get('/{id}/schedule/today', [StaffController::class, 'todaySchedule'])->name('staff.schedule.today');
    Route::get('/{id}/schedule/weekly', [StaffController::class, 'weeklySchedule'])->name('staff.schedule.weekly');
    Route::get('/{id}/stats', [StaffController::class, 'stats'])->name('staff.stats');
    Route::get('/department/{department}', [StaffController::class, 'byDepartment'])->name('staff.by-department');
});