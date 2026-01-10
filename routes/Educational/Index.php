<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::resource('schools', \App\Http\Controllers\Educational\SchoolController::class);
Route::resource('academic-years', \App\Http\Controllers\Educational\Calendar\AcademicYearController::class);
Route::resource('semesters', \App\Http\Controllers\Educational\Calendar\SemesterController::class);
Route::resource('terms', \App\Http\Controllers\Educational\Calendar\TermController::class);
Route::resource('education-levels', \App\Http\Controllers\Educational\structure\EducationLevelController::class);
Route::resource('faculties', \App\Http\Controllers\Educational\structure\FacultyController::class);
Route::resource('departments', \App\Http\Controllers\Educational\structure\DepartmentController::class);
Route::resource('majors', \App\Http\Controllers\Educational\structure\MajorController::class);
Route::resource('educational/subjects', \App\Http\Controllers\Educational\SubjectController::class);
Route::resource('degree-levels', \App\Http\Controllers\Educational\structure\DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('major-degree-levels', \App\Http\Controllers\Educational\Structure\MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);

Route::prefix('major-pricings')->group(function () {
    Route::get('/latest-active', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'latestActive']);
    Route::get('/filter', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'filter']);
});

Route::resource('major-pricings', \App\Http\Controllers\Educational\structure\MajorPricingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

Route::get('faculties/school/{school}', [\App\Http\Controllers\Educational\structure\FacultyController::class, 'facultiesBySchool']);
Route::get('departments/faculty/{faculty}', [\App\Http\Controllers\Educational\structure\DepartmentController::class, 'departmentsByFaculty']);
Route::get('/major-json', [\App\Http\Controllers\Educational\structure\MajorController::class, 'index_json']);

/// for ui 

Route::get('students_explorer', [\App\Http\Controllers\Educational\Student\StudentExplorerController::class, 'explorer'])->name('students.explorer');













// for register but olde can delet it noting ----------------------
Route::get('/RegisterNewStudent', fn() => Inertia::render('Educational/StudentRegister'));
Route::get('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'index']);
Route::get('/students/register/{id}', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'show']);
Route::post('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'store']);



Route::get('/students/analysis/province', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'analyzeProvinceDistribution']);




Route::prefix('filters')->group(function () {
    Route::get('/academic-years/{school_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getAcademicYears']);
    Route::get('/degree-levels', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getDegreeLevels']);
    Route::get('/faculties/{school_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getFaculties']);
    Route::get('/departments/{faculty_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getDepartments']);
    Route::get('/major-degree-levels/{major_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajorDegreeLevels']);
    Route::get('/majors/{department_id}', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajors']);
    Route::get('/major-pricing', [\App\Http\Controllers\Educational\structure\FilterController::class, 'getMajorPricing']);
});
