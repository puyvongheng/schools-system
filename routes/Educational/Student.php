<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'capacity'])->group(function () {
    Route::get('/my_register', fn() => Inertia::render('Educational/Home_studen'))->name('student.home');
});

Route::get('/students/register/{id}', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'show']);


Route::get('/img/avatar/{filename}', [\App\Http\Controllers\Educational\Student\StudentController::class, 'avatar'])->name('image.avatar');

Route::get('/students/tree', [\App\Http\Controllers\Educational\Student\StudentController::class, 'getTreeData']);


// export

Route::get('/students/{id}/profile-pdf',  [\App\Http\Controllers\Educational\Student\StudentController::class, 'studentProfilePdf']);
Route::get('/students/export/pdf', [\App\Http\Controllers\Educational\Student\StudentController::class, 'pdf']);
Route::get('/students/export/xls', [\App\Http\Controllers\Educational\Student\StudentController::class, 'xls']);
Route::get('/students/export/cards_pdf', [\App\Http\Controllers\Educational\Student\StudentController::class, 'cards_pdf']);



Route::get('/students_edit', [\App\Http\Controllers\Educational\Student\StudentController::class, 'edit']);


Route::resource('students', \App\Http\Controllers\Educational\Student\StudentController::class);
Route::post('/students/{id}/verify-status', [\App\Http\Controllers\Educational\Student\StudentController::class, 'updateVerificationStatus']);
Route::get('/students/{id}/json', [\App\Http\Controllers\Educational\Student\StudentController::class, 'showJson']);
Route::get('/students_show', [\App\Http\Controllers\Educational\Student\StudentController::class, 'show']);




Route::resource('enrollments', \App\Http\Controllers\Educational\Student\StudentEnrollmentController::class)->only(['index', 'store']);
Route::prefix('students')->controller(\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history', 'history');
    Route::post('enroll', 'enroll');
    Route::post('enrollWithPayment', 'enrollWithPayment');
    Route::post('enrollWithPaymentMultiple', 'enrollWithPaymentMultiple');
    Route::post('pay', 'pay');
});


Route::put('/student-enrollments/{id}/status', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'updateStatus']);
Route::put('/student-payments/{id}/verify', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'updateVerifyStatus']);
Route::delete('/student-payments/{id}', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'destroy_pay']);
Route::delete('/enrollments/{id}', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'deleteEnrollment'])->name('enrollments.delete');



Route::get('/students/{student}/education', [App\Http\Controllers\Educational\Student\StudentEducationController::class, 'show']);
Route::put('/students/{student}/education', [App\Http\Controllers\Educational\Student\StudentEducationController::class, 'update']);
Route::get('/students/{student}/documents', [App\Http\Controllers\Educational\Student\StudentDocumentController::class, 'show']);
Route::put('/students/{student}/documents', [App\Http\Controllers\Educational\Student\StudentDocumentController::class, 'update']);


