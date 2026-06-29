<?php

use App\Http\Controllers\Educational\Student\Registration\Enrollment\StudentEnrollmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('students')->controller(StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history-log', 'history')->middleware('auth');
    Route::post('bulk-remove-class', 'bulkRemoveClass')
        ->name('student.enrollments.bulk_remove')
        ->middleware('permission:academic.students.delete');
});

Route::put('/student-enrollments/{id}/status', [StudentEnrollmentController::class, 'updateStatus'])
    ->name('student.enrollments.status')
    ->middleware('permission:academic.students.edit');

Route::put('/student-enrollments/{id}/remarks', [StudentEnrollmentController::class, 'updateRemarks'])
    ->middleware('auth');

Route::delete('/student_enrollments/{id}', [StudentEnrollmentController::class, 'removeEnrollment'])
    ->name('student.enrollments.remove')
    ->middleware('permission:academic.students.delete');
