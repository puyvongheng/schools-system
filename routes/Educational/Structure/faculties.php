<?php

use App\Http\Controllers\Educational\structure\FacultyController;
use Illuminate\Support\Facades\Route;

Route::get('educational/faculties-export-pdf', [FacultyController::class, 'pdf'])->name('faculties.pdf')->middleware('permission:academic.faculties.view');
Route::post('faculties/batch-destroy', [FacultyController::class, 'batchDestroy'])->name('faculties.batch-destroy')->middleware('permission:academic.faculties.view');
Route::post('faculties/{id}/restore', [FacultyController::class, 'restore'])->name('faculties.restore')->middleware('permission:academic.faculties.delete');
Route::resource('faculties', FacultyController::class)->middleware('permission:academic.faculties.view');
Route::get('faculties/school/{school}', [FacultyController::class, 'facultiesBySchool'])->middleware('permission:academic.faculties.view');
