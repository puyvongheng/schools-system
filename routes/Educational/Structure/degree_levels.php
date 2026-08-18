<?php

use App\Http\Controllers\Educational\structure\DegreeLevelController;
use Illuminate\Support\Facades\Route;

Route::post('degree-levels/batch-destroy', [DegreeLevelController::class, 'batchDestroy'])->name('degree-levels.batch-destroy')->middleware('permission:academic.degreelevels.view');
Route::resource('degree-levels', DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.degreelevels.view');
