<?php

use App\Http\Controllers\Educational\Student\Registration\Enrollment\StudentEnrollmentController;
use Illuminate\Support\Facades\Route;

Route::resource('enrollments', StudentEnrollmentController::class)->only(['index', 'store']);
Route::prefix('students')->controller(StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history-log', 'history')->middleware('auth');
    Route::get('registration/{id}', 'showRegistration')->middleware('auth');
    Route::delete('registration/{id}', 'deleteRegistration')->middleware('auth');
    Route::post('enroll', 'enroll')->middleware('auth');
    Route::post('enrollWithPayment', 'enrollWithPayment')->middleware('auth');
    Route::post('enrollWithPaymentMultiple', 'enrollWithPaymentMultiple')->middleware('auth');
    Route::post('pay', 'pay')->middleware('auth');
    Route::post('bulk-remove-class', 'bulkRemoveClass')
        ->name('student.enrollments.bulk_remove')
        ->middleware('permission:academic.students.delete');
});
Route::put('/student-enrollments/{id}/status', [StudentEnrollmentController::class, 'updateStatus'])
    ->name('student.enrollments.status')
    ->middleware('permission:academic.students.edit');
Route::put('/student-enrollments/{id}/remarks', [StudentEnrollmentController::class, 'updateRemarks'])->middleware('auth');
Route::put('/student-payments/{id}/verify', [StudentEnrollmentController::class, 'updateVerifyStatus'])->middleware('permission:academic.students.edit');
Route::delete('/student-payments/{id}', [StudentEnrollmentController::class, 'destroy_pay'])->middleware('permission:academic.students.delete');

Route::delete('/student_enrollments/{id}', [StudentEnrollmentController::class, 'removeEnrollment'])
    ->name('student.enrollments.remove')
    ->middleware('permission:academic.students.delete');
