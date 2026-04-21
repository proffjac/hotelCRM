<?php

use App\Domains\Guest\Http\Controllers\Api\GuestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['api'])->group(function () {
    // CRUD
    Route::get('/', [GuestController::class, 'index']);
    Route::post('/', [GuestController::class, 'store']);
    Route::get('/{id}', [GuestController::class, 'show']);
    Route::put('/{id}', [GuestController::class, 'update']);
    Route::delete('/{id}', [GuestController::class, 'destroy']);

    // Search
    Route::get('/search', [GuestController::class, 'search']);

    // History and statistics
    Route::get('/{id}/history', [GuestController::class, 'history']);
    Route::get('/{id}/stats', [GuestController::class, 'stats']);

    // Merge
    Route::post('/merge', [GuestController::class, 'merge']);

    // Preferences
    Route::post('/{id}/preferences', [GuestController::class, 'addPreference']);

    // Allergies
    Route::post('/{id}/allergies', [GuestController::class, 'addAllergy']);

    // Loyalty points
    Route::post('/{id}/loyalty-points', [GuestController::class, 'addLoyaltyPoints']);

    // Blacklist management
    Route::post('/{id}/blacklist', [GuestController::class, 'blacklist']);
    Route::delete('/{id}/blacklist', [GuestController::class, 'removeFromBlacklist']);

    // Filters
    Route::get('/vip', [GuestController::class, 'vip']);
    Route::get('/loyalty/{level}', [GuestController::class, 'byLoyaltyLevel']);
    Route::get('/with-allergies', [GuestController::class, 'withAllergies']);
    Route::get('/with-preferences', [GuestController::class, 'withPreferences']);

    // Overview statistics
    Route::get('/overview/stats', [GuestController::class, 'overview']);
});