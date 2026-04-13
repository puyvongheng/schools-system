<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\StudentLeaveRequestController;

Route::middleware(['auth'])->prefix('educational/student/leave')->name('educational.student.leave.')->group(function () {
    Route::get('/', [StudentLeaveRequestController::class, 'index'])->name('index');
    Route::get('/approval', [StudentLeaveRequestController::class, 'approvalIndex'])->name('approval');
    Route::post('/store', [StudentLeaveRequestController::class, 'store'])->name('store');
    Route::post('/{leaveRequest}/approve', [StudentLeaveRequestController::class, 'approve'])->name('approve');
    Route::delete('/{leaveRequest}', [StudentLeaveRequestController::class, 'destroy'])->name('destroy');
});
