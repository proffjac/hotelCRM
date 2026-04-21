<?php

use App\Domains\Guest\Http\Controllers\Web\GuestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web'])->group(function () {
    // List guests
    Route::get('/', [GuestController::class, 'index'])->name('guests.index');
    
    // Create guest
    Route::get('/create', [GuestController::class, 'create'])->name('guests.create');
    Route::post('/', [GuestController::class, 'store'])->name('guests.store');
    
    // View guest
    Route::get('/{id}', [GuestController::class, 'show'])->name('guests.show');
    
    // Edit guest
    Route::get('/{id}/edit', [GuestController::class, 'edit'])->name('guests.edit');
    Route::put('/{id}', [GuestController::class, 'update'])->name('guests.update');
    
    // Delete guest
    Route::delete('/{id}', [GuestController::class, 'destroy'])->name('guests.destroy');
    
    // Merge guests
    Route::post('/merge', [GuestController::class, 'merge'])->name('guests.merge');
    
    // Preferences
    Route::post('/{id}/preferences', [GuestController::class, 'addPreference'])->name('guests.preferences.add');
    
    // Allergies
    Route::post('/{id}/allergies', [GuestController::class, 'addAllergy'])->name('guests.allergies.add');
    
    // Loyalty points
    Route::post('/{id}/loyalty-points', [GuestController::class, 'addLoyaltyPoints'])->name('guests.loyalty-points.add');
    
    // Blacklist management
    Route::post('/{id}/blacklist', [GuestController::class, 'blacklist'])->name('guests.blacklist');
    Route::delete('/{id}/blacklist', [GuestController::class, 'removeFromBlacklist'])->name('guests.blacklist.remove');
    
    // API-like endpoints for AJAX
    Route::get('/{id}/stats', [GuestController::class, 'stats'])->name('guests.stats');
    Route::get('/{id}/history', [GuestController::class, 'history'])->name('guests.history');
});