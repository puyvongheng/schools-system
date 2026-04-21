<?php
use App\Http\Controllers\Educational\Student\StudentAttendanceController;
Route::prefix('educational/attendance')->name('educational.attendance.')->middleware(['auth'])->group(function () {
    Route::get('/', [StudentAttendanceController::class, 'index'])->name('index');
    Route::get('/export/pdf', [StudentAttendanceController::class, 'pdf'])->name('pdf');
    Route::get('/export/zip', [StudentAttendanceController::class, 'downloadZip'])->name('zip');
    Route::get('/export/excle', [StudentAttendanceController::class, 'excle'])->name('xls');
    Route::get('/export/csv', [StudentAttendanceController::class, 'csv'])->name('csv');
    Route::post('/store', [StudentAttendanceController::class, 'store'])->name('store');
});
