<?php

use App\Http\Controllers\Educational\structure\MajorController;
use Illuminate\Support\Facades\Route;

Route::get('educational/majors-export-pdf', [MajorController::class, 'pdf'])->name('majors.pdf')->middleware('permission:academic.majors.view');
Route::post('majors/batch-destroy', [MajorController::class, 'batchDestroy'])->name('majors.batch-destroy')->middleware('permission:academic.majors.view');
Route::post('majors/{id}/restore', [MajorController::class, 'restore'])->name('majors.restore')->middleware('permission:academic.majors.delete');
Route::resource('majors', MajorController::class)->middleware('permission:academic.majors.view');
Route::get('/major-json', [MajorController::class, 'index_json'])->middleware('permission:academic.majors.view');
