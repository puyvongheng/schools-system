<?php
use App\Http\Controllers\Educational\Attendance\StudentAttendanceController;
Route::prefix('educational/attendance')->name('educational.attendance.')->middleware(['auth'])->group(function () {
    Route::get('/', [StudentAttendanceController::class, 'index'])->name('index');
    Route::get('/export/pdf', [StudentAttendanceController::class, 'pdf'])->name('pdf');
    Route::get('/export/zip', [StudentAttendanceController::class, 'downloadZip'])->name('zip');
    Route::get('/export/excel', [StudentAttendanceController::class, 'excel'])->name('xls');
    Route::get('/export/csv', [StudentAttendanceController::class, 'csv'])->name('csv');
    Route::post('/store', [StudentAttendanceController::class, 'store'])->name('store');
    Route::get('/show', [StudentAttendanceController::class, 'show'])->name('show');
    Route::get('/show/student', [StudentAttendanceController::class, 'showStudent'])->name('student-show');
});
