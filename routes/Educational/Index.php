<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


use App\Http\Controllers\Educational\PublicRegister\ApplicantController;
use App\Http\Controllers\Educational\Admin\AdminApplicantController;

// --- PUBLIC ROUTES ---
use App\Http\Controllers\Educational\PublicRegister\ApplicantRegisterController;



Route::get('/public-register', [ApplicantRegisterController::class, 'index'])->name('register.index');
Route::post('/public-register/save', [ApplicantRegisterController::class, 'save'])->name('register.save');

// --- ADMIN ROUTES (Protected) ---
Route::middleware(['auth', 'verified' /* Add 'admin' middleware here */]) ->prefix('admin/applicants')  ->name('admin.applicants.') ->group(function () {
        Route::get('/', [AdminApplicantController::class, 'index'])->name('index');
        Route::get('/{id}', [AdminApplicantController::class, 'show'])->name('show');
        Route::post('/{id}/status', [AdminApplicantController::class, 'updateStatus'])->name('update-status');
        Route::delete('/{id}', [AdminApplicantController::class, 'destroy'])->name('destroy');

}); 




Route::resource('schools', \App\Http\Controllers\Educational\SchoolController::class);
Route::resource('academic-years', \App\Http\Controllers\Educational\Calendar\AcademicYearController::class);
Route::resource('semesters', \App\Http\Controllers\Educational\Calendar\SemesterController::class);
Route::resource('terms', \App\Http\Controllers\Educational\Calendar\TermController::class);
Route::resource('education-levels', \App\Http\Controllers\Educational\structure\EducationLevelController::class);
Route::resource('faculties', \App\Http\Controllers\Educational\structure\FacultyController::class);
Route::resource('departments', \App\Http\Controllers\Educational\structure\DepartmentController::class);
Route::resource('majors', \App\Http\Controllers\Educational\structure\MajorController::class);
Route::get('/teachers/{teacher}/subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'apiTeacherSubjects']);

Route::resource('teachers', \App\Http\Controllers\Educational\TeacherController::class);
Route::post('/teachers/{id}/assign-subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSubjects'])->name('teachers.assign-subjects');
Route::post('/teachers/{teacher}/assign-schedule', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSchedule'])->name('teachers.assign-schedule');


Route::resource('educational/subjects', \App\Http\Controllers\Educational\SubjectController::class);
Route::resource('enrollments', \App\Http\Controllers\Educational\Student\StudentEnrollmentController::class)->only(['index', 'store']);
Route::resource('degree-levels', \App\Http\Controllers\Educational\structure\DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('major-degree-levels', \App\Http\Controllers\Educational\Structure\MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);



Route::prefix('major-pricings')->group(function () {
    Route::get('/latest-active', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'latestActive']);
    Route::get('/filter', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'filter']);
});


Route::resource('major-pricings', \App\Http\Controllers\Educational\structure\MajorPricingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);




// todo StudentEnrollment
// Route::prefix('students')->group(function () {
//     Route::get('/{id}/history', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'history']);
//     Route::post('/enrollWithPayment', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'enrollWithPayment']);
//     Route::post('/enroll', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'enroll']);
//     Route::post('/pay', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'pay']);
// });
Route::prefix('students')->controller(\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class)->group(function () {
    Route::get('{id}/history', 'history');
    Route::post('enroll', 'enroll');
    Route::post('enrollWithPayment', 'enrollWithPayment');
    Route::post('enrollWithPaymentMultiple', 'enrollWithPaymentMultiple');
    Route::post('pay', 'pay');

 });

Route::put('/student-enrollments/{id}/status', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'updateStatus']);


Route::get('/students/analysis/province', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'analyzeProvinceDistribution']);


Route::put('/student-payments/{id}/verify', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'updateVerifyStatus']);
Route::delete('/student-payments/{id}', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'destroy_pay']);
Route::delete('/enrollments/{id}', [\App\Http\Controllers\Educational\Student\StudentEnrollmentController::class, 'deleteEnrollment'])->name('enrollments.delete');



Route::get('/students/tree', [\App\Http\Controllers\Educational\Student\StudentController::class, 'getTreeData']);

// todo StudentPayment
Route::get('/studentpayments-report', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'report']);

Route::resource('studentpayments', \App\Http\Controllers\Educational\Student\StudentPaymentController::class)->only(['index', 'store', 'update', 'destroy']);



Route::get('/students/{id}/profile-pdf',  [\App\Http\Controllers\Educational\Student\StudentController::class, 'studentProfilePdf']);


// todo StudentController
Route::get('/img/avatar/{filename}', [\App\Http\Controllers\Educational\Student\StudentController::class, 'avatar'])->name('image.avatar');

Route::get('/studentspage/{id}', fn($id) => Inertia::render('Educational/Student/Show', ['id' => (int) $id,]));
Route::get('/students/export/pdf', [\App\Http\Controllers\Educational\Student\StudentController::class, 'pdf']);
Route::get('/students/export/xls', [\App\Http\Controllers\Educational\Student\StudentController::class, 'xls']);
Route::get('/students/export/xls', [\App\Http\Controllers\Educational\Student\StudentController::class, 'xls']);



Route::get('/students/export/cards_pdf', [\App\Http\Controllers\Educational\Student\StudentController::class, 'cards_pdf']);
Route::resource('students', \App\Http\Controllers\Educational\Student\StudentController::class);
Route::post('/students/{id}/verify-status', [\App\Http\Controllers\Educational\Student\StudentController::class, 'updateVerificationStatus']);
Route::get('/students/{id}/json', [\App\Http\Controllers\Educational\Student\StudentController::class, 'showJson']);




Route::get('/students_show', [\App\Http\Controllers\Educational\Student\StudentController::class, 'show']);









Route::prefix('filters')->group(function () {
    Route::get('/academic-years/{school_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getAcademicYears']);
    Route::get('/degree-levels', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getDegreeLevels']);
    Route::get('/faculties/{school_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getFaculties']);
    Route::get('/departments/{faculty_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getDepartments']);
    Route::get('/major-degree-levels/{major_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajorDegreeLevels']);
    Route::get('/majors/{department_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajors']);
    Route::get('/major-pricing', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajorPricing']);
});








Route::get('faculties/school/{school}', [\App\Http\Controllers\Educational\structure\FacultyController::class, 'facultiesBySchool']);
Route::get('departments/faculty/{faculty}', [\App\Http\Controllers\Educational\structure\DepartmentController::class, 'departmentsByFaculty']);
Route::get('/major-json', [\App\Http\Controllers\Educational\structure\MajorController::class, 'index_json']);
Route::post('/teachers/{teacher}/create-user', [\App\Http\Controllers\Educational\TeacherController::class, 'createUserLogin']) ->name('teachers.create-user');



Route::get('/RegisterNewStudent',fn() =>Inertia::render('Educational/StudentRegister'));
//  for create new studen not register major for public create user studnt 
Route::get('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'index']);
Route::get('/students/register/{id}', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'show']);
Route::post('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'store']);


//  for pdf and for expot data 
Route::get('/invoice', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'showInvoice']) ;
Route::get('/invoice/pdf', [\App\Http\Controllers\Educational\Student\StudentPaymentController::class, 'invoicePdf']);






use App\Http\Controllers\Educational\Student\StudentExplorerController;



Route::get('students_explorer', [StudentExplorerController::class, 'explorer'])->name('students.explorer');
  