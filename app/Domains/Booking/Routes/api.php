<?php

use App\Domains\Booking\Http\Controllers\Api\BookingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Booking API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->middleware(['api'])->group(function () {
    // CRUD
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    Route::put('/bookings/{id}', [BookingController::class, 'update']);
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);

    // Status actions
    Route::post('/bookings/{id}/confirm', [BookingController::class, 'confirm']);
    Route::post('/bookings/{id}/check-in', [BookingController::class, 'checkIn']);
    Route::post('/bookings/{id}/check-out', [BookingController::class, 'checkOut']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

    // Availability search
    Route::get('/bookings/availability', [BookingController::class, 'availability']);

    // Calendar
    Route::get('/bookings/calendar', [BookingController::class, 'calendar']);
});