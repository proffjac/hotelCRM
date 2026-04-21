<?php

use App\Domains\Report\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Report API Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [ReportController::class, 'index'])->name('reports.index');
Route::post('/', [ReportController::class, 'store'])->name('reports.store');
Route::get('/{id}', [ReportController::class, 'show'])->name('reports.show');
Route::put('/{id}', [ReportController::class, 'update'])->name('reports.update');
Route::delete('/{id}', [ReportController::class, 'destroy'])->name('reports.destroy');

// Additional routes
Route::post('/generate', [ReportController::class, 'generate'])->name('reports.generate');
Route::post('/{id}/export', [ReportController::class, 'export'])->name('reports.export');
Route::post('/{id}/duplicate', [ReportController::class, 'duplicate'])->name('reports.duplicate');
Route::post('/bulk-delete', [ReportController::class, 'bulkDelete'])->name('reports.bulk-delete');
Route::get('/statistics', [ReportController::class, 'statistics'])->name('reports.statistics');
Route::get('/recent', [ReportController::class, 'recent'])->name('reports.recent');

// Dashboard stats
Route::get('/dashboard/stats', [ReportController::class, 'dashboardStats'])->name('reports.dashboard-stats');

// Forecast
Route::get('/forecast', [ReportController::class, 'forecast'])->name('reports.forecast');