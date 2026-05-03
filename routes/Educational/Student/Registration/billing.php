<?php

use App\Http\Controllers\Educational\Student\Registration\StudentBillingController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational/billing')->name('educational.billing.')->middleware(['auth', 'role:Admin|Accountant'])->group(function () {
    Route::get('/', [StudentBillingController::class, 'index'])->name('index');
    Route::get('/fee', [StudentBillingController::class, 'getTuitionFee'])->name('fee');
    Route::post('/enroll', [StudentBillingController::class, 'enroll'])->name('enroll');
    Route::post('/pay', [StudentBillingController::class, 'pay'])->name('pay');
});
