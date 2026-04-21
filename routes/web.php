<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group.
|
*/

Route::get('/', function () {
    return response()->json([
        'name' => 'Hotel CRM',
        'version' => '1.0.0',
        'description' => 'Hotel CRM System API'
    ]);
});

// Booking domain routes
Route::prefix('bookings')->group(base_path('app/Domains/Booking/Routes/web.php'));

// Room domain routes
Route::prefix('rooms')->group(base_path('app/Domains/Room/Routes/web.php'));

// Guest domain routes
Route::prefix('guests')->group(base_path('app/Domains/Guest/Routes/web.php'));

// Finance domain routes
Route::prefix('finance')->group(base_path('app/Domains/Finance/Routes/web.php'));

// Staff domain routes
Route::prefix('staff')->group(base_path('app/Domains/Staff/Routes/web.php'));

// Report domain routes
Route::prefix('reports')->group(base_path('app/Domains/Report/Routes/web.php'));

// Communication domain routes
Route::prefix('communications')->group(base_path('app/Domains/Communication/Routes/web.php'));