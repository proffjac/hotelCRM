<?php

use App\Domains\Room\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Room Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web'])->group(function () {
    // List rooms
    Route::get('/', [RoomController::class, 'index'])->name('rooms.index');
    
    // Create room
    Route::get('/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/', [RoomController::class, 'store'])->name('rooms.store');
    
    // View room
    Route::get('/{id}', [RoomController::class, 'show'])->name('rooms.show');
    
    // Edit room
    Route::get('/{id}/edit', [RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/{id}', [RoomController::class, 'update'])->name('rooms.update');
    
    // Delete room
    Route::delete('/{id}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    
    // Status management
    Route::patch('/{id}/status', [RoomController::class, 'updateStatus'])->name('rooms.status');
    
    // Maintenance
    Route::post('/{id}/maintenance', [RoomController::class, 'scheduleMaintenance'])->name('rooms.maintenance.schedule');
    Route::post('/maintenance/{maintenanceId}/complete', [RoomController::class, 'completeMaintenance'])->name('rooms.maintenance.complete');
    
    // API-like endpoints for AJAX
    Route::get('/stats', [RoomController::class, 'stats'])->name('rooms.stats');
    Route::get('/search', [RoomController::class, 'search'])->name('rooms.search');
    Route::get('/category/{categoryId}', [RoomController::class, 'byCategory'])->name('rooms.by-category');
    Route::get('/floor/{floor}', [RoomController::class, 'byFloor'])->name('rooms.by-floor');
});