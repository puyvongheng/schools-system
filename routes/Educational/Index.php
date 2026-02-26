<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;



use App\Http\Controllers\Educational\Calendar\{AcademicYearController,SemesterController,CalendarDiagramController};
Route::middleware(['auth'])->group(function () {
    Route::resource('academic-years', AcademicYearController::class)->only(['index', 'show'])->middleware('permission:view_academic_years');
    Route::resource('academic-years', AcademicYearController::class) ->only(['create', 'store']) ->middleware('permission:create_academic_years');
    Route::resource('academic-years', AcademicYearController::class)->only(['edit', 'update']) ->middleware('permission:edit_academic_years');
    Route::resource('academic-years', AcademicYearController::class) ->only(['destroy'])->middleware('permission:delete_academic_years');
    Route::patch('academic-years/{id}/status', [AcademicYearController::class, 'updateStatus'])->name('academic-years.update-status')->middleware('permission:delete_academic_years');
});

Route::resource('semesters', SemesterController::class);
Route::patch('semesters/{id}/status', [SemesterController::class, 'updateStatus'])->name('semesters.update-status');


use App\Http\Controllers\Educational\structure\{FacultyController,DepartmentController,MajorController,MajorPricingController,StructureDiagramController };
Route::resource('faculties', FacultyController::class);
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool']);

Route::resource('departments', DepartmentController::class);
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty']);

Route::resource('majors', MajorController::class);
Route::get('/major-json', [MajorController::class, 'index_json']);


use App\Http\Controllers\Educational\SubjectController;
Route::resource('educational/subjects', SubjectController::class);
Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');

Route::resource('degree-levels', \App\Http\Controllers\Educational\structure\DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);
Route::resource('major-degree-levels', \App\Http\Controllers\Educational\Structure\MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy']);

Route::get('educational/structure-diagram', [\App\Http\Controllers\Educational\structure\StructureDiagramController::class, 'index'])->name('structure-diagram.index');

Route::get('educational/calendar-diagram', [\App\Http\Controllers\Educational\Calendar\CalendarDiagramController::class, 'index'])->name('calendar-diagram.index');








Route::prefix('major-pricings')->group(function () {
    Route::get('/latest-active', [MajorPricingController::class, 'latestActive']);
    Route::get('/filter', [MajorPricingController::class, 'filter']);
});
Route::resource('major-pricings', MajorPricingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
Route::patch('major-pricings/{majorPricing}/status', [MajorPricingController::class, 'updateStatus'])->name('major-pricings.update-status');

/// for ui 

use App\Http\Controllers\Educational\AnnouncementController;
Route::group(['middleware' => ['auth']], function () {
    Route::get('/announcements', [AnnouncementController::class, 'index']) ->middleware('permission:view_announcements')->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show']) ->middleware('permission:view_announcements')->name('announcements.show');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])->middleware('permission:create_announcements')->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('permission:create_announcements')->name('announcements.store');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->middleware('permission:edit_announcements')->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->middleware('permission:edit_announcements')->name('announcements.update');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']) ->middleware('permission:delete_announcements')->name('announcements.destroy');
});






