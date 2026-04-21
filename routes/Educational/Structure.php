<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\{FacultyController, DepartmentController, MajorController, StructureDiagramController};
Route::resource('faculties', FacultyController::class)->middleware('permission:view_structure');
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool'])->middleware('permission:view_structure');
Route::resource('departments', DepartmentController::class)->middleware('permission:view_structure');
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty'])->middleware('permission:view_structure');
Route::resource('majors', MajorController::class)->middleware('permission:view_structure');
Route::get('/major-json', [MajorController::class, 'index_json'])->middleware('permission:view_structure');
Route::resource('degree-levels', \App\Http\Controllers\Educational\structure\DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_structure');
Route::resource('major-degree-levels', \App\Http\Controllers\Educational\Structure\MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_structure');
Route::get('educational/structure-diagram', [\App\Http\Controllers\Educational\structure\StructureDiagramController::class, 'index'])->name('structure-diagram.index')->middleware('permission:view_structure');
Route::get('educational/calendar-diagram', [\App\Http\Controllers\Educational\Calendar\CalendarDiagramController::class, 'index'])->name('calendar-diagram.index')->middleware('permission:view_structure');








