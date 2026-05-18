<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\FacultyController;

Route::get('educational/faculties-export-pdf', [FacultyController::class, 'pdf'])->name('faculties.pdf')->middleware('permission:academic.structures.view');
Route::post('faculties/batch-destroy', [FacultyController::class, 'batchDestroy'])->name('faculties.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('faculties/{id}/restore', [FacultyController::class, 'restore'])->name('faculties.restore')->middleware('permission:academic.structures.delete');
Route::resource('faculties', FacultyController::class)->middleware('permission:academic.structures.view');
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool'])->middleware('permission:academic.structures.view');
