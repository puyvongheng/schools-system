<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\MajorController;

Route::get('educational/majors-export-pdf', [MajorController::class, 'pdf'])->name('majors.pdf')->middleware('permission:academic.structures.view');
Route::post('majors/batch-destroy', [MajorController::class, 'batchDestroy'])->name('majors.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('majors/{id}/restore', [MajorController::class, 'restore'])->name('majors.restore')->middleware('permission:academic.structures.delete');
Route::resource('majors', MajorController::class)->middleware('permission:academic.structures.view');
Route::get('/major-json', [MajorController::class, 'index_json'])->middleware('permission:academic.structures.view');
