<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Login;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Filament Routes
|--------------------------------------------------------------------------
|
| Здесь вы можете зарегистрировать маршруты Filament. Эти маршруты
| загружаются сервис-провайдером FilamentServiceProvider.
|
*/

Route::middleware(['web', 'auth'])->group(function () {
    // Dashboard
    Route::get('/', Dashboard::class)->name('dashboard');
});

Route::middleware(['web'])->group(function () {
    // Custom Login
    Route::get('/login', Login::class)->name('filament.auth.login');
});