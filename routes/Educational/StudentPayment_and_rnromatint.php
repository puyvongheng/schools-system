
<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Educational\Student\StudentPaymentController;
// todo StudentPayment
Route::get('/studentpayments-report', [StudentPaymentController::class, 'report']);
Route::resource('studentpayments', StudentPaymentController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::put('student-payments/{id}/verify', [StudentPaymentController::class, 'verify'])->name('student-payments.verify');
// palyment
Route::get('/invoice', [StudentPaymentController::class, 'showInvoice']);
Route::get('/invoice/pdf', [StudentPaymentController::class, 'invoicePdf']);
// ទាញយកប្រវត្តិបង់ប្រាក់ទាំងអស់របស់សិស្សម្នាក់
Route::get('/student-full-history/pdf', [StudentPaymentController::class, 'studentFullHistoryPdf']);