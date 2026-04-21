<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\{StudentRegistrationController, StudentController, StudentEnrollmentController, StudentEducationController, StudentDocumentController, StudentExplorerController};
Route::get('/students/register/{id}', [StudentRegistrationController::class, 'show']);
Route::post('/educational/student-registration', [StudentRegistrationController::class, 'createFinancialRegistration']);
Route::post('/educational/student-payment', [StudentRegistrationController::class, 'createFinancialPayment']);
Route::get('/educational/tuition-fees/lookup', [StudentRegistrationController::class, 'lookupTuitionFee']);
Route::get('/educational/registrations', [StudentRegistrationController::class, 'viewRegistrations'])->name('educational.registrations.index');
Route::get('/educational/api/registrations', [StudentRegistrationController::class, 'getRegistrationsJson']);
Route::get('/educational/api/registration-dependencies', [StudentRegistrationController::class, 'getRegistrationDependencies']);
Route::put('/educational/api/registrations/{id}', [StudentRegistrationController::class, 'updateRegistration']);
Route::delete('/educational/api/registrations/{id}', [StudentRegistrationController::class, 'deleteRegistration']);
Route::post('/educational/api/payments/{id}', [StudentRegistrationController::class, 'updatePayment']);
Route::post('/educational/api/enroll-student', [StudentRegistrationController::class, 'enrollStudent']);
Route::post('/educational/api/bulk-enroll', [StudentRegistrationController::class, 'bulkEnrollStudents']);
Route::post('/educational/api/bulk-register', [StudentRegistrationController::class, 'bulkRegisterStudents']);
Route::delete('/educational/api/enrollments/{id}', [StudentRegistrationController::class, 'removeEnrollment']);
Route::get('/educational/api/classes/available', [StudentRegistrationController::class, 'getAvailableClasses']);

Route::middleware(['auth'])->group(function () {
    Route::get('/my_register', [StudentController::class, 'studentHome'])->name('student.home');
});

Route::get('/img/avatar/{filename}', [StudentController::class, 'avatar'])->name('image.avatar');
Route::get('/students/tree', [StudentController::class, 'getTreeData'])->middleware('permission:view_student');
Route::get('/students/{id}/profile-pdf', [StudentController::class, 'studentProfilePdf'])->middleware('permission:view_student');
Route::get('/students/export/pdf', [StudentController::class, 'pdf'])->middleware('permission:view_student');
Route::get('/students/export/xls', [StudentController::class, 'xls'])->middleware('permission:view_student');
Route::get('/students/export/cards_pdf', [StudentController::class, 'cards_pdf'])->middleware('permission:view_student');
Route::get('/students/search-by-code', [StudentController::class, 'searchByCode'])->middleware('permission:view_student');
Route::get('/students/create', [StudentController::class, 'create'])->name('students.create')->middleware('permission:create_student');
Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit')->middleware('permission:edit_student');
Route::resource('students', StudentController::class)->middleware('permission:view_student');
Route::post('/students/{id}/verify-status', [StudentController::class, 'updateVerificationStatus'])->middleware('permission:edit_student');
Route::post('/students/parents/{user_information_id}/create-user', [StudentController::class, 'createParentUser'])->middleware('permission:edit_student');
Route::post('/students/{user_information_id}/create-user', [StudentController::class, 'createStudentUser'])->middleware('permission:edit_student');
Route::get('/students/{id}/json', [StudentController::class, 'showJson']);
Route::get('/students_show', [StudentController::class, 'show'])->middleware('permission:view_student');

Route::get('/students/{student}/education', [StudentEducationController::class, 'show'])->middleware('permission:view_student');
Route::put('/students/{student}/education', [StudentEducationController::class, 'update'])->middleware('permission:edit_student');
Route::get('/students/{student}/documents', [StudentDocumentController::class, 'show'])->middleware('permission:view_student');
Route::put('/students/{student}/documents', [StudentDocumentController::class, 'update'])->middleware('permission:edit_student');
Route::get('students_explorer', [StudentExplorerController::class, 'explorer'])->name('students.explorer')->middleware('permission:view_student');

// Student Scholarships
Route::post('/students/{student}/scholarships', [\App\Http\Controllers\Educational\Student\StudentScholarshipController::class, 'store'])->name('educational.student-scholarships.store')->middleware('permission:edit_student');
Route::put('/student-scholarships/{studentScholarship}', [\App\Http\Controllers\Educational\Student\StudentScholarshipController::class, 'update'])->name('educational.student-scholarships.update')->middleware('permission:edit_student');
Route::delete('/student-scholarships/{studentScholarship}', [\App\Http\Controllers\Educational\Student\StudentScholarshipController::class, 'destroy'])->name('educational.student-scholarships.destroy')->middleware('permission:edit_student');

// Student Promotion
Route::get('/educational/student-promotion', [\App\Http\Controllers\Educational\Student\StudentPromotionController::class, 'index'])->name('educational.student-promotion.index')->middleware('permission:edit_student');
Route::post('/educational/student-promotion/promote', [\App\Http\Controllers\Educational\Student\StudentPromotionController::class, 'promote'])->name('educational.student-promotion.promote')->middleware('permission:edit_student');
Route::get('/educational/student-promotion/progress', [\App\Http\Controllers\Educational\Student\StudentPromotionController::class, 'getProgress'])->name('educational.student-promotion.progress')->middleware('permission:edit_student');



