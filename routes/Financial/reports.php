<?php
use App\Http\Controllers\Financial\FinancialReportController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth', 'verified'])->prefix('financial')->group(function () {
    Route::get('/reports', [FinancialReportController::class, 'index'])->name('financial.reports.index');
    Route::get('/reports/generate/{id}', [FinancialReportController::class, 'generate'])->name('financial.reports.generate');
});
