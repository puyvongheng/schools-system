<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\{StudentRegistrationController,StudentController,StudentEnrollmentController,StudentEducationController,StudentDocumentController,StudentExplorerController};
Route::resource('enrollments', StudentEnrollmentController::class)->only(['index', 'store']);
Route::prefix('students')->controller(StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history', 'history')->middleware('auth');
    Route::post('enroll', 'enroll')->middleware('auth');
    Route::post('enrollWithPayment', 'enrollWithPayment')->middleware('auth');
    Route::post('enrollWithPaymentMultiple', 'enrollWithPaymentMultiple')->middleware('auth');
    Route::post('pay', 'pay')->middleware('auth');
});
Route::put('/student-enrollments/{id}/status', [StudentEnrollmentController::class, 'updateStatus'])->middleware('permission:edit_student');
Route::put('/student-payments/{id}/verify', [StudentEnrollmentController::class, 'updateVerifyStatus'])->middleware('permission:edit_student');
Route::delete('/student-payments/{id}', [StudentEnrollmentController::class, 'destroy_pay'])->middleware('permission:delete_student');
Route::delete('/enrollments/{id}', [StudentEnrollmentController::class, 'deleteEnrollment'])->name('enrollments.delete')->middleware('permission:delete_student');

