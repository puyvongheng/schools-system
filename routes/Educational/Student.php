<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Educational\Student\{StudentRegistrationController,StudentController,StudentEnrollmentController,StudentEducationController,StudentDocumentController,StudentExplorerController};

Route::get('/students/register/{id}', [StudentRegistrationController::class, 'show']);


Route::middleware(['auth'])->group(function () {
    Route::get('/my_register', fn() => Inertia::render('Educational/Home_studen'))->name('student.home');
});



Route::get('/img/avatar/{filename}', [StudentController::class, 'avatar'])->name('image.avatar');

Route::get('/students/tree', [StudentController::class, 'getTreeData'])->middleware('permission:view_student');


Route::get('/students/{id}/profile-pdf',  [StudentController::class, 'studentProfilePdf'])->middleware('permission:view_student');
Route::get('/students/export/pdf', [StudentController::class, 'pdf'])->middleware('permission:view_student');
Route::get('/students/export/xls', [StudentController::class, 'xls'])->middleware('permission:view_student');
Route::get('/students/export/cards_pdf', [StudentController::class, 'cards_pdf'])->middleware('permission:view_student');


Route::get('/students/create', [StudentController::class, 'create'])->name('students.create')->middleware('permission:create_student');
Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit')->middleware('permission:edit_student');
Route::resource('students', StudentController::class)->middleware('permission:view_student');
Route::post('/students/{id}/verify-status', [StudentController::class, 'updateVerificationStatus'])->middleware('permission:edit_student');
Route::post('/students/parents/{user_information_id}/create-user', [StudentController::class, 'createParentUser'])->middleware('permission:edit_student');
Route::get('/students/{id}/json', [StudentController::class, 'showJson']);
Route::get('/students_show', [StudentController::class, 'show'])->middleware('permission:view_student');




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



Route::get('/students/{student}/education', [StudentEducationController::class, 'show'])->middleware('permission:view_student');
Route::put('/students/{student}/education', [StudentEducationController::class, 'update'])->middleware('permission:edit_student');
Route::get('/students/{student}/documents', [StudentDocumentController::class, 'show'])->middleware('permission:view_student');
Route::put('/students/{student}/documents', [StudentDocumentController::class, 'update'])->middleware('permission:edit_student');
Route::get('students_explorer', [StudentExplorerController::class, 'explorer'])->name('students.explorer')->middleware('permission:view_student');


