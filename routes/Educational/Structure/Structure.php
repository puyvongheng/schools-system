<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\{FacultyController, DepartmentController, MajorController, DegreeLevelController, MajorDegreeLevelController};
Route::get('educational/faculties-export-pdf', [FacultyController::class, 'pdf'])->name('faculties.pdf')->middleware('permission:academic.structures.view');
Route::post('faculties/batch-destroy', [FacultyController::class, 'batchDestroy'])->name('faculties.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('faculties/{id}/restore', [FacultyController::class, 'restore'])->name('faculties.restore')->middleware('permission:academic.structures.delete');
Route::resource('faculties', FacultyController::class)->middleware('permission:academic.structures.view');
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool'])->middleware('permission:academic.structures.view');

Route::get('educational/departments-export-pdf', [DepartmentController::class, 'pdf'])->name('departments.pdf')->middleware('permission:academic.structures.view');
Route::post('departments/batch-destroy', [DepartmentController::class, 'batchDestroy'])->name('departments.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('departments/{id}/restore', [DepartmentController::class, 'restore'])->name('departments.restore')->middleware('permission:academic.structures.delete');
Route::resource('departments', DepartmentController::class)->middleware('permission:academic.structures.view');
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty'])->middleware('permission:academic.structures.view');

Route::get('educational/majors-export-pdf', [MajorController::class, 'pdf'])->name('majors.pdf')->middleware('permission:academic.structures.view');
Route::post('majors/batch-destroy', [MajorController::class, 'batchDestroy'])->name('majors.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('majors/{id}/restore', [MajorController::class, 'restore'])->name('majors.restore')->middleware('permission:academic.structures.delete');
Route::resource('majors', MajorController::class)->middleware('permission:academic.structures.view');
Route::get('/major-json', [MajorController::class, 'index_json'])->middleware('permission:academic.structures.view');
Route::get('educational/degree-levels-export-pdf', [DegreeLevelController::class, 'pdf'])->name('degree-levels.pdf')->middleware('permission:academic.structures.view');
Route::post('degree-levels/batch-destroy', [DegreeLevelController::class, 'batchDestroy'])->name('degree-levels.batch-destroy')->middleware('permission:academic.structures.view');
Route::resource('degree-levels', DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.structures.view');
Route::get('educational/major-degree-levels-export-pdf', [MajorDegreeLevelController::class, 'pdf'])->name('major-degree-levels.pdf')->middleware('permission:academic.structures.view');
Route::post('major-degree-levels/batch-destroy', [MajorDegreeLevelController::class, 'batchDestroy'])->name('major-degree-levels.batch-destroy')->middleware('permission:academic.structures.view');
Route::resource('major-degree-levels', MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.structures.view');
