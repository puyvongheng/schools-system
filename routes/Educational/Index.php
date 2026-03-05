<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Educational\structure\{FacultyController,DepartmentController,MajorController,MajorPricingController,StructureDiagramController };
Route::resource('faculties', FacultyController::class);
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool']);
Route::resource('departments', DepartmentController::class);
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty']);
Route::resource('majors', MajorController::class);
Route::get('/major-json', [MajorController::class, 'index_json']);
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






