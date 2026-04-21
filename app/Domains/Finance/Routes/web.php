<?php

use App\Domains\Finance\Http\Controllers\Web\FinanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Finance Web Routes
|--------------------------------------------------------------------------
*/

// Finance entries
Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
Route::get('/finance/create', [FinanceController::class, 'create'])->name('finance.create');
Route::post('/finance', [FinanceController::class, 'store'])->name('finance.store');
Route::get('/finance/{id}', [FinanceController::class, 'show'])->name('finance.show');
Route::get('/finance/{id}/edit', [FinanceController::class, 'edit'])->name('finance.edit');
Route::put('/finance/{id}', [FinanceController::class, 'update'])->name('finance.update');
Route::delete('/finance/{id}', [FinanceController::class, 'destroy'])->name('finance.destroy');

// Payment processing
Route::post('/finance/payment', [FinanceController::class, 'processPayment'])->name('finance.payment.process');
Route::post('/finance/{id}/refund', [FinanceController::class, 'refund'])->name('finance.refund');

// Invoice routes
Route::get('/invoices', [FinanceController::class, 'invoices'])->name('invoices.index');
Route::get('/invoices/create', [FinanceController::class, 'generateInvoice'])->name('invoices.create');
Route::post('/invoices', [FinanceController::class, 'storeInvoice'])->name('invoices.store');
Route::get('/invoices/{id}', [FinanceController::class, 'showInvoice'])->name('invoices.show');
Route::post('/invoices/{id}/pay', [FinanceController::class, 'markInvoicePaid'])->name('invoices.pay');

// Reports
Route::get('/finance/reports/revenue', [FinanceController::class, 'revenueReport'])->name('finance.reports.revenue');
Route::get('/finance/reports/daily', [FinanceController::class, 'dailyStats'])->name('finance.reports.daily');
Route::get('/finance/reports/occupancy-cost/{bookingId}', [FinanceController::class, 'occupancyCost'])->name('finance.reports.occupancy-cost');