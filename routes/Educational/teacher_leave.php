<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Teacher\TeacherLeaveRequestController;

Route::middleware(['auth'])->prefix('educational/teacher/leave')->name('educational.teacher.leave.')->group(function () {
    Route::get('/', [TeacherLeaveRequestController::class, 'index'])->name('index');
    Route::get('/approval', [TeacherLeaveRequestController::class, 'approvalIndex'])->name('approval');
    Route::post('/store', [TeacherLeaveRequestController::class, 'store'])->name('store');
    Route::post('/{leaveRequest}/approve', [TeacherLeaveRequestController::class, 'approve'])->name('approve');
    Route::delete('/{leaveRequest}', [TeacherLeaveRequestController::class, 'destroy'])->name('destroy');
});
