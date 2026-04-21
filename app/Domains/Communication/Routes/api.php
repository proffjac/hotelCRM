<?php

use App\Domains\Communication\Http\Controllers\Api\CommunicationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Communication API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('communications')->group(function () {
    // Communication CRUD
    Route::get('/', [CommunicationController::class, 'index']);
    Route::post('/', [CommunicationController::class, 'store']);
    Route::get('/{id}', [CommunicationController::class, 'show']);
    Route::put('/{id}', [CommunicationController::class, 'update']);
    Route::delete('/{id}', [CommunicationController::class, 'destroy']);
    
    // Communication actions
    Route::get('/unread', [CommunicationController::class, 'unread']);
    Route::post('/{id}/mark-as-read', [CommunicationController::class, 'markAsRead']);
    Route::post('/{id}/resend', [CommunicationController::class, 'resend']);
    Route::get('/statistics', [CommunicationController::class, 'statistics']);
    
    // Guest communication history
    Route::get('/guest/{guestId}/history', [CommunicationController::class, 'history']);
    
    // Template-based sending
    Route::post('/send-from-template', [CommunicationController::class, 'sendFromTemplate']);
});

// Template management
Route::prefix('communication-templates')->group(function () {
    Route::get('/', [CommunicationController::class, 'templatesIndex']);
    Route::post('/', [CommunicationController::class, 'templatesStore']);
    Route::get('/{id}', [CommunicationController::class, 'templatesShow']);
    Route::put('/{id}', [CommunicationController::class, 'templatesUpdate']);
    Route::delete('/{id}', [CommunicationController::class, 'templatesDestroy']);
    Route::get('/{id}/variables', [CommunicationController::class, 'templateVariables']);
});