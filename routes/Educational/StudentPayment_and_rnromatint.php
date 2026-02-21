
<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


// todo StudentPayment
Route::get('/studentpayments-report', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'report']);

Route::resource('studentpayments', \App\Http\Controllers\Educational\Student\StudentPaymentController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::put('student-payments/{id}/verify', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'verify'])->name('student-payments.verify');


// palyment
Route::get('/invoice', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'showInvoice']);
Route::get('/invoice/pdf', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'invoicePdf']);

// ទាញយកប្រវត្តិបង់ប្រាក់ទាំងអស់របស់សិស្សម្នាក់
Route::get('/student-full-history/pdf', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'studentFullHistoryPdf']);