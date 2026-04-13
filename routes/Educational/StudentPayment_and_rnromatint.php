<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\StudentPaymentController;
Route::group(['prefix' => 'studentpayments', 'as' => 'studentpayments.'], function () {
    Route::get('/debts', [StudentPaymentController::class, 'debts'])->name('debts');
    Route::get('/export/pdf', [StudentPaymentController::class, 'pdf'])->name('pdf');
    Route::get('/export/excle', [StudentPaymentController::class, 'excle'])->name('excle');
    Route::get('/export/csv', [StudentPaymentController::class, 'csv'])->name('csv');
    Route::get('/export/summary-major', [StudentPaymentController::class, 'summaryMajorPdf'])->name('summary-major');
    Route::get('/export/tax-report', [StudentPaymentController::class, 'taxReport'])->name('tax-report');
    Route::get('/export/collection-report', [StudentPaymentController::class, 'collectionReport'])->name('collection-report');
    Route::get('/export/status-report', [StudentPaymentController::class, 'statusReport'])->name('status-report');
    Route::get('/export/semester-report', [StudentPaymentController::class, 'semesterReport'])->name('semester-report');
    Route::get('/export/overdue-report', [StudentPaymentController::class, 'overdueReport'])->name('overdue-report');
});
Route::resource('studentpayments', StudentPaymentController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::put('student-payments/{id}/verify', [StudentPaymentController::class, 'verify'])->name('student-payments.verify');
Route::get('/invoice', [StudentPaymentController::class, 'showInvoice']);
Route::get('/invoice/pdf', [StudentPaymentController::class, 'invoicePdf']);
Route::get('/student-full-history/pdf', [StudentPaymentController::class, 'studentFullHistoryPdf']);