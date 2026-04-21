<?php

use App\Domains\Room\Http\Controllers\Api\RoomApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Room API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['api'])->group(function () {
    // CRUD
    Route::get('/', [RoomApiController::class, 'index']);
    Route::post('/', [RoomApiController::class, 'store']);
    Route::get('/{id}', [RoomApiController::class, 'show']);
    Route::put('/{id}', [RoomApiController::class, 'update']);
    Route::delete('/{id}', [RoomApiController::class, 'destroy']);

    // Availability search
    Route::get('/availability', [RoomApiController::class, 'availability']);

    // Statistics
    Route::get('/stats', [RoomApiController::class, 'stats']);

    // Status management
    Route::patch('/{id}/status', [RoomApiController::class, 'updateStatus']);

    // Maintenance
    Route::post('/{id}/maintenance', [RoomApiController::class, 'scheduleMaintenance']);
    Route::post('/maintenance/{maintenanceId}/complete', [RoomApiController::class, 'completeMaintenance']);

    // Filters
    Route::get('/category/{categoryId}', [RoomApiController::class, 'byCategory']);
    Route::get('/floor/{floor}', [RoomApiController::class, 'byFloor']);
});