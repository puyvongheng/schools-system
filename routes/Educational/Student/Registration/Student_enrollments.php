<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\{StudentController, StudentEducationController, StudentDocumentController};
use App\Http\Controllers\Educational\Student\Registration\StudentRegistrationController;
use App\Http\Controllers\Educational\Student\Registration\Enrollment\StudentEnrollmentController;
Route::resource('enrollments', StudentEnrollmentController::class)->only(['index', 'store']);
Route::prefix('students')->controller(StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history-log', 'history')->middleware('auth');
    Route::get('registration/{id}', 'showRegistration')->middleware('auth');
    Route::delete('registration/{id}', 'deleteRegistration')->middleware('auth');
    Route::post('enroll', 'enroll')->middleware('auth');
    Route::post('enrollWithPayment', 'enrollWithPayment')->middleware('auth');
    Route::post('enrollWithPaymentMultiple', 'enrollWithPaymentMultiple')->middleware('auth');
    Route::post('pay', 'pay')->middleware('auth');
});
Route::put('/student-enrollments/{id}/status', [StudentEnrollmentController::class, 'updateStatus'])->middleware('permission:academic.students.edit');
Route::put('/student-enrollments/{id}/remarks', [StudentEnrollmentController::class, 'updateRemarks'])->middleware('auth');
Route::put('/student-payments/{id}/verify', [StudentEnrollmentController::class, 'updateVerifyStatus'])->middleware('permission:academic.students.edit');
Route::delete('/student-payments/{id}', [StudentEnrollmentController::class, 'destroy_pay'])->middleware('permission:academic.students.delete');
Route::delete('/student-enrollments/{id}', [StudentEnrollmentController::class, 'deleteEnrollment'])->middleware('permission:academic.students.delete');
