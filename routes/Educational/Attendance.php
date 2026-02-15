<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\StudentAttendanceController;

Route::prefix('educational/attendance')->name('educational.attendance.')->middleware(['auth'])->group(function () {
    Route::get('/', [StudentAttendanceController::class, 'index'])->name('index');
    Route::post('/store', [StudentAttendanceController::class, 'store'])->name('store');
});
