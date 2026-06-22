<?php

use App\Http\Controllers\Educational\structure\MajorDegreeLevelController;
use Illuminate\Support\Facades\Route;

Route::get('educational/major-degree-levels-export-pdf', [MajorDegreeLevelController::class, 'pdf'])->name('major-degree-levels.pdf')->middleware('permission:academic.degreelevels.view');
Route::post('major-degree-levels/batch-destroy', [MajorDegreeLevelController::class, 'batchDestroy'])->name('major-degree-levels.batch-destroy')->middleware('permission:academic.degreelevels.view');
Route::resource('major-degree-levels', MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.degreelevels.view');
