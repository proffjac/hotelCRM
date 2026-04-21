<?php

use App\Domains\Report\Http\Controllers\Web\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Report Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
Route::get('/reports/{id}', [ReportController::class, 'show'])->name('reports.show');
Route::get('/reports/{id}/edit', [ReportController::class, 'edit'])->name('reports.edit');
Route::put('/reports/{id}', [ReportController::class, 'update'])->name('reports.update');
Route::delete('/reports/{id}', [ReportController::class, 'destroy'])->name('reports.destroy');

// Additional routes
Route::post('/reports/generate', [ReportController::class, 'generate'])->name('reports.generate');
Route::get('/reports/{id}/export/{format}', [ReportController::class, 'export'])->name('reports.export');
Route::post('/reports/{id}/duplicate', [ReportController::class, 'duplicate'])->name('reports.duplicate');
Route::post('/reports/bulk-delete', [ReportController::class, 'bulkDelete'])->name('reports.bulk-delete');

// Dashboard
Route::get('/reports/dashboard/stats', [ReportController::class, 'dashboard'])->name('reports.dashboard');