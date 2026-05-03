<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\{FacultyController, DepartmentController, MajorController, DegreeLevelController, MajorDegreeLevelController};
Route::get('educational/faculties-export-pdf', [FacultyController::class, 'pdf'])->name('faculties.pdf')->middleware('permission:view_structure');
Route::resource('faculties', FacultyController::class)->middleware('permission:view_structure');
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool'])->middleware('permission:view_structure');
Route::get('educational/departments-export-pdf', [DepartmentController::class, 'pdf'])->name('departments.pdf')->middleware('permission:view_structure');
Route::resource('departments', DepartmentController::class)->middleware('permission:view_structure');
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty'])->middleware('permission:view_structure');
Route::get('educational/majors-export-pdf', [MajorController::class, 'pdf'])->name('majors.pdf')->middleware('permission:view_structure');
Route::resource('majors', MajorController::class)->middleware('permission:view_structure');
Route::get('/major-json', [MajorController::class, 'index_json'])->middleware('permission:view_structure');
Route::get('educational/degree-levels-export-pdf', [DegreeLevelController::class, 'pdf'])->name('degree-levels.pdf')->middleware('permission:view_structure');
Route::resource('degree-levels', DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_structure');
Route::get('educational/major-degree-levels-export-pdf', [MajorDegreeLevelController::class, 'pdf'])->name('major-degree-levels.pdf')->middleware('permission:view_structure');
Route::resource('major-degree-levels', MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_structure');




