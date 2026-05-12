<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\Payment\{
    StudentPaymentController,
    StudentDebtController,
    StudentPaymentReportController,
    StudentInvoiceController
};

Route::group(['prefix' => 'studentpayments', 'as' => 'studentpayments.'], function () {
    // Debts
    Route::get('/debts', [StudentDebtController::class, 'debts'])->name('debts');
    Route::get('/debts/pdf', [StudentDebtController::class, 'debtsPdf'])->name('debts.pdf');

    // General Exports
    Route::get('/export/pdf', [StudentPaymentController::class, 'pdf'])->name('pdf');
    Route::get('/export/excle', [StudentPaymentController::class, 'excle'])->name('excle');
    Route::get('/export/csv', [StudentPaymentController::class, 'csv'])->name('csv');

    // Specialized Reports
    Route::get('/export/summary-major', [StudentPaymentReportController::class, 'summaryMajorPdf'])->name('summary-major');
    Route::get('/export/tax-report', [StudentPaymentReportController::class, 'taxReport'])->name('tax-report');
    Route::get('/export/collection-report', [StudentPaymentReportController::class, 'collectionReport'])->name('collection-report');
    Route::get('/export/status-report', [StudentPaymentReportController::class, 'statusReport'])->name('status-report');
    Route::get('/export/semester-report', [StudentPaymentReportController::class, 'semesterReport'])->name('semester-report');
    Route::get('/export/overdue-report', [StudentPaymentReportController::class, 'overdueReport'])->name('overdue-report');
});

// Core CRUD
Route::resource('studentpayments', StudentPaymentController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::put('student-payments/{id}/verify', [StudentPaymentController::class, 'verify'])->name('student-payments.verify');

// Invoices & History
Route::get('/invoice', [StudentInvoiceController::class, 'showInvoice']);
Route::get('/invoice/pdf', [StudentInvoiceController::class, 'invoicePdf']);
Route::get('/student-full-history/pdf', [StudentInvoiceController::class, 'studentFullHistoryPdf']);
