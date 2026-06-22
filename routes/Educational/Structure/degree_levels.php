<?php

use App\Http\Controllers\Educational\structure\DegreeLevelController;
use Illuminate\Support\Facades\Route;

Route::get('educational/degree-levels-export-pdf', [DegreeLevelController::class, 'pdf'])->name('degree-levels.pdf')->middleware('permission:academic.degree_levels.view');
Route::post('degree-levels/batch-destroy', [DegreeLevelController::class, 'batchDestroy'])->name('degree-levels.batch-destroy')->middleware('permission:academic.degree_levels.view');
Route::resource('degree-levels', DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.degree_levels.view');
