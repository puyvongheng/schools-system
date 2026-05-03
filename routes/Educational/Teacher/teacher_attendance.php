<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Attendance\TeacherAttendanceController;

Route::middleware(['auth'])->prefix('educational/teacher/attendance')->name('educational.teacher.attendance.')->group(function () {
    Route::get('/', [TeacherAttendanceController::class, 'index'])->name('index');
    Route::post('/store', [TeacherAttendanceController::class, 'store'])->name('store');
    Route::put('/{attendance}', [TeacherAttendanceController::class, 'update'])->name('update');
    Route::delete('/{attendance}', [TeacherAttendanceController::class, 'destroy'])->name('destroy');
    Route::get('/pdf', [TeacherAttendanceController::class, 'pdf'])->name('pdf');
});
