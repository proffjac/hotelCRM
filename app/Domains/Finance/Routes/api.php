<?php

use App\Domains\Finance\Http\Controllers\Api\FinanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Finance API Routes
|--------------------------------------------------------------------------
*/

// Finance CRUD
Route::get('/', [FinanceController::class, 'index'])->name('api.finance.index');
Route::post('/', [FinanceController::class, 'store'])->name('api.finance.store');
Route::get('/{id}', [FinanceController::class, 'show'])->name('api.finance.show');
Route::put('/{id}', [FinanceController::class, 'update'])->name('api.finance.update');
Route::delete('/{id}', [FinanceController::class, 'destroy'])->name('api.finance.destroy');

// Payment operations
Route::post('/payment', [FinanceController::class, 'processPayment'])->name('api.finance.payment');
Route::post('/{id}/refund', [FinanceController::class, 'refund'])->name('api.finance.refund');
Route::get('/pending', [FinanceController::class, 'pending'])->name('api.finance.pending');

// Invoice routes
Route::prefix('invoices')->name('api.invoices.')->group(function () {
    Route::get('/', [FinanceController::class, 'invoices'])->name('index');
    Route::post('/', [FinanceController::class, 'generateInvoice'])->name('store');
    Route::get('/{id}', [FinanceController::class, 'showInvoice'])->name('show');
    Route::post('/{id}/pay', [FinanceController::class, 'markInvoicePaid'])->name('pay');
    Route::post('/{id}/issue', [FinanceController::class, 'issueInvoice'])->name('issue');
    Route::post('/{id}/cancel', [FinanceController::class, 'cancelInvoice'])->name('cancel');
    Route::get('/overdue', [FinanceController::class, 'overdueInvoices'])->name('overdue');
});

// Reports
Route::prefix('reports')->name('api.finance.reports.')->group(function () {
    Route::get('/revenue', [FinanceController::class, 'revenueReport'])->name('revenue');
    Route::get('/daily', [FinanceController::class, 'dailyStats'])->name('daily');
    Route::get('/occupancy-cost/{bookingId}', [FinanceController::class, 'occupancyCost'])->name('occupancy-cost');
});