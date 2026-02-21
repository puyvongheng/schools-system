<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


use App\Http\Controllers\Educational\Calendar\AcademicYearController;

Route::middleware(['auth'])->group(function () {

    // ១. សម្រាប់អ្នកមានសិទ្ធិមើល (Index, Show)
    Route::resource('academic-years', AcademicYearController::class)
        ->only(['index', 'show'])
        ->middleware('permission:view_academic_years');

    // ២. សម្រាប់អ្នកមានសិទ្ធិបង្កើត (Create, Store)
    Route::resource('academic-years', AcademicYearController::class)
        ->only(['create', 'store'])
        ->middleware('permission:create_academic_years');
    // ៣. សម្រាប់អ្នកមានសិទ្ធិកែប្រែ (Edit, Update)
    Route::resource('academic-years', AcademicYearController::class)
        ->only(['edit', 'update'])
        ->middleware('permission:edit_academic_years');
    // ៤. សម្រាប់អ្នកមានសិទ្ធិលុប (Destroy)
    Route::resource('academic-years', AcademicYearController::class)
        ->only(['destroy'])
        ->middleware('permission:delete_academic_years');

    Route::patch('academic-years/{id}/status', [\App\Http\Controllers\Educational\Calendar\AcademicYearController::class, 'updateStatus'])->name('academic-years.update-status')->middleware('permission:delete_academic_years');
});







// ឆមាស
Route::resource('semesters', \App\Http\Controllers\Educational\Calendar\SemesterController::class);
Route::patch('semesters/{id}/status', [\App\Http\Controllers\Educational\Calendar\SemesterController::class, 'updateStatus'])->name('semesters.update-status');



//មហាវិទ្យាល័យ
Route::resource('faculties', \App\Http\Controllers\Educational\structure\FacultyController::class);
Route::get('faculties/school/{school}', [\App\Http\Controllers\Educational\structure\FacultyController::class, 'facultiesBySchool']);



//ដេបាទេម់ង
Route::resource('departments', \App\Http\Controllers\Educational\structure\DepartmentController::class);
Route::get('departments/faculty/{faculty}', [\App\Http\Controllers\Educational\structure\DepartmentController::class, 'departmentsByFaculty']);

//ជំនាញ
Route::resource('majors', \App\Http\Controllers\Educational\structure\MajorController::class);
Route::get('/major-json', [\App\Http\Controllers\Educational\structure\MajorController::class, 'index_json']);


//មមុខវិជ្ជា
Route::resource('educational/subjects', \App\Http\Controllers\Educational\SubjectController::class);
Route::post('educational/subjects/{subject}/assign-teachers', [\App\Http\Controllers\Educational\SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');

//ដេបាទេម់ង
Route::resource('degree-levels', \App\Http\Controllers\Educational\structure\DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);
//ជំនាញ នែដេបាទេម់ង
Route::resource('major-degree-levels', \App\Http\Controllers\Educational\Structure\MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);

// Structure Diagram
Route::get('educational/structure-diagram', [\App\Http\Controllers\Educational\structure\StructureDiagramController::class, 'index'])->name('structure-diagram.index');

// Calendar Diagram
Route::get('educational/calendar-diagram', [\App\Http\Controllers\Educational\Calendar\CalendarDiagramController::class, 'index'])->name('calendar-diagram.index');



//មុខជំនាញដែលដដាក អោយចុះឈ្មោះ
Route::prefix('major-pricings')->group(function () {
    Route::get('/latest-active', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'latestActive']);
    Route::get('/filter', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'filter']);
});

Route::resource('major-pricings', \App\Http\Controllers\Educational\structure\MajorPricingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

Route::patch('major-pricings/{majorPricing}/status', [\App\Http\Controllers\Educational\structure\MajorPricingController::class, 'updateStatus'])->name('major-pricings.update-status');





/// for ui 

Route::get('students_explorer', [\App\Http\Controllers\Educational\Student\StudentExplorerController::class, 'explorer'])->name('students.explorer');










use App\Http\Controllers\Educational\AnnouncementController;
Route::group(['middleware' => ['auth']], function () {
    // បញ្ជី និងមើលលម្អិត
    Route::get('/announcements', [AnnouncementController::class, 'index'])
        ->middleware('permission:view_announcements')->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])
        ->middleware('permission:view_announcements')->name('announcements.show');

    // បង្កើត
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])
        ->middleware('permission:create_announcements')->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])
        ->middleware('permission:create_announcements')->name('announcements.store');

    // កែប្រែ
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])
        ->middleware('permission:edit_announcements')->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
        ->middleware('permission:edit_announcements')->name('announcements.update');
    // លុប
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
        ->middleware('permission:delete_announcements')->name('announcements.destroy');
});








// for register but olde can delet it noting ----------------------
// Route::get('/RegisterNewStudent', fn() => Inertia::render('Educational/StudentRegister'));
// Route::get('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'index']);
// Route::get('/students/register/{id}', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'show']);
// Route::post('/students/register', [\App\Http\Controllers\Educational\Student\StudentRegistrationController::class, 'store']);
// Route::get('/students/analysis/province', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'analyzeProvinceDistribution']);




// show