<?php

use App\Domains\Communication\Http\Controllers\Web\CommunicationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Communication Web Routes
|--------------------------------------------------------------------------
*/

Route::prefix('communications')->name('communications.')->group(function () {
    // Communication CRUD
    Route::get('/', [CommunicationController::class, 'index'])->name('index');
    Route::get('/create', [CommunicationController::class, 'create'])->name('create');
    Route::post('/', [CommunicationController::class, 'store'])->name('store');
    Route::get('/{id}', [CommunicationController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [CommunicationController::class, 'edit'])->name('edit');
    Route::put('/{id}', [CommunicationController::class, 'update'])->name('update');
    Route::delete('/{id}', [CommunicationController::class, 'destroy'])->name('destroy');
    
    // Communication actions
    Route::get('/unread', [CommunicationController::class, 'unread'])->name('unread');
    Route::get('/statistics', [CommunicationController::class, 'statistics'])->name('statistics');
    
    // Guest communication history
    Route::get('/guest/{guestId}/history', [CommunicationController::class, 'history'])->name('history');
    
    // Template-based sending
    Route::post('/send-from-template', [CommunicationController::class, 'sendFromTemplate'])->name('send-from-template');
});

// Template management
Route::prefix('communication-templates')->name('communications.templates.')->group(function () {
    Route::get('/', [CommunicationController::class, 'templatesIndex'])->name('index');
    Route::get('/create', [CommunicationController::class, 'templatesCreate'])->name('create');
    Route::post('/', [CommunicationController::class, 'templatesStore'])->name('store');
    Route::get('/{id}', [CommunicationController::class, 'templatesShow'])->name('show');
    Route::get('/{id}/edit', [CommunicationController::class, 'templatesEdit'])->name('edit');
    Route::put('/{id}', [CommunicationController::class, 'templatesUpdate'])->name('update');
    Route::delete('/{id}', [CommunicationController::class, 'templatesDestroy'])->name('destroy');
    Route::get('/{id}/variables', [CommunicationController::class, 'templateVariables'])->name('variables');
});