<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\{StudentController, StudentEducationController, StudentDocumentController, StudentUserController, StudentExportController};
use App\Http\Controllers\Educational\Student\Registration\StudentRegistrationController;
use App\Http\Controllers\Educational\Student\Registration\Enrollment\StudentEnrollmentController;
use App\Http\Controllers\Educational\Student\Registration\StudentPromotionController;
use App\Http\Controllers\Educational\Student\Payment\StudentPaymentController;
Route::get('/students/register/{id}', [StudentRegistrationController::class, 'show']);
Route::post('/educational/student-registration', [StudentRegistrationController::class, 'createFinancialRegistration']);
Route::post('/educational/student-payment', [StudentRegistrationController::class, 'createFinancialPayment']);
Route::get('/educational/tuition-fees/lookup', [StudentRegistrationController::class, 'lookupTuitionFee']);
Route::get('/educational/registrations', [StudentRegistrationController::class, 'viewRegistrations'])->name('educational.registrations.index');
Route::get('/educational/api/registrations', [StudentRegistrationController::class, 'getRegistrationsJson']);
Route::get('/educational/api/registration-dependencies', [StudentRegistrationController::class, 'getRegistrationDependencies']);
Route::put('/educational/api/registrations/{id}', [StudentRegistrationController::class, 'updateRegistration']);
Route::delete('/educational/api/registrations/{id}', [StudentRegistrationController::class, 'deleteRegistration']);
Route::post('/educational/api/payments/{id}', [StudentPaymentController::class, 'updatePayment']);
Route::post('/educational/api/enroll-student', [StudentEnrollmentController::class, 'enrollStudent']);
Route::post('/educational/api/bulk-enroll', [StudentRegistrationController::class, 'bulkEnrollStudents']);
Route::post('/educational/api/bulk-register', [StudentRegistrationController::class, 'bulkRegisterStudents']);
Route::delete('/educational/api/enrollments/{id}', [StudentEnrollmentController::class, 'removeEnrollment']);
Route::get('/educational/api/classes/available', [StudentRegistrationController::class, 'getAvailableClasses']);
Route::get('/educational/registration/{id}/pdf', [StudentRegistrationController::class, 'registrationPdf'])->name('educational.registration.pdf')->middleware('permission:academic.students.view');

use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::middleware(['auth'])->group(function () {
    Route::get('/my_register', [StudentPortalController::class, 'studentHome'])->name('student.home');
});

Route::get('/img/avatar/{filename}', [StudentController::class, 'avatar'])->name('image.avatar');
Route::get('/students/tree', [StudentController::class, 'getTreeData'])->middleware('permission:academic.students.view');
Route::get('/students/{id}/profile-pdf', [StudentExportController::class, 'studentProfilePdf'])->middleware('permission:academic.students.view');
Route::get('/students/id-card', [StudentExportController::class, 'idCard'])->middleware('permission:academic.students.view');
Route::get('/students/export/pdf', [StudentController::class, 'pdf'])->middleware('permission:academic.students.view');
Route::get('/students/export/xls', [StudentController::class, 'xls'])->middleware('permission:academic.students.view');
Route::get('/students/export/cards_pdf', [StudentController::class, 'cards_pdf'])->middleware('permission:academic.students.view');
Route::get('/students/search-by-code', [StudentController::class, 'searchByCode'])->middleware('permission:academic.students.view');
Route::get('/students/create', [StudentController::class, 'create'])->name('students.create')->middleware('permission:academic.students.create');
Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit')->middleware('permission:academic.students.edit');
Route::resource('students', StudentController::class)->middleware('permission:academic.students.view');
Route::post('/students/{id}/verify-status', [StudentController::class, 'updateVerificationStatus'])->middleware('permission:academic.students.edit');

// Bulk Actions
Route::post('/students/bulk/upgrade', [StudentController::class, 'bulkUpgrade'])->name('students.bulk.upgrade')->middleware('permission:academic.students.edit');

// Import / Export Template
Route::get('/students/export-template', [StudentController::class, 'exportTemplate'])->name('students.export.template')->middleware('permission:academic.students.create');
Route::post('/students/import', [StudentController::class, 'importExcel'])->name('students.import')->middleware('permission:academic.students.create');
Route::post('/students/parents/{user_information_id}/create-user', [StudentUserController::class, 'createParentUser'])->middleware('permission:academic.students.edit');
Route::post('/students/{user_information_id}/create-user', [StudentUserController::class, 'createStudentUser'])->middleware('permission:academic.students.edit');
Route::get('/students/{id}/json', [StudentController::class, 'showJson']);
Route::get('/students/{student}/Registration&Scholarship', [StudentController::class, 'registrationScholarship'])->name('students.registration-scholarship')->middleware('permission:academic.students.view');
Route::get('/students_show', [StudentController::class, 'show'])->middleware('permission:academic.students.view');

Route::get('/students/{student}/education', [StudentEducationController::class, 'show'])->middleware('permission:academic.students.view');
Route::put('/students/{student}/education', [StudentEducationController::class, 'update'])->middleware('permission:academic.students.edit');
Route::get('/students/{student}/documents', [StudentDocumentController::class, 'show'])->middleware('permission:academic.students.view');
Route::match(['put', 'post'], '/students/{student}/documents', [StudentDocumentController::class, 'update'])->middleware('permission:academic.students.edit');

// Student Scholarships
Route::post('/students/{student}/scholarships', [\App\Http\Controllers\Educational\Student\Scholarships\StudentScholarshipController::class, 'store'])->name('educational.student-scholarships.store')->middleware('permission:academic.students.edit');
Route::put('/student-scholarships/{studentScholarship}', [\App\Http\Controllers\Educational\Student\Scholarships\StudentScholarshipController::class, 'update'])->name('educational.student-scholarships.update')->middleware('permission:academic.students.edit');
Route::delete('/student-scholarships/{studentScholarship}', [\App\Http\Controllers\Educational\Student\Scholarships\StudentScholarshipController::class, 'destroy'])->name('educational.student-scholarships.destroy')->middleware('permission:academic.students.edit');

// Student Promotion
Route::get('/educational/student-promotion', [StudentPromotionController::class, 'index'])->name('educational.student-promotion.index')->middleware('permission:academic.students.edit');
Route::post('/educational/student-promotion/promote', [StudentPromotionController::class, 'promote'])->name('educational.student-promotion.promote')->middleware('permission:academic.students.edit');
Route::get('/educational/student-promotion/progress', [StudentPromotionController::class, 'getProgress'])->name('educational.student-promotion.progress')->middleware('permission:academic.students.edit');



