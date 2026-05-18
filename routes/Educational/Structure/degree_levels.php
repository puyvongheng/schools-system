<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\DegreeLevelController;

Route::get('educational/degree-levels-export-pdf', [DegreeLevelController::class, 'pdf'])->name('degree-levels.pdf')->middleware('permission:academic.structures.view');
Route::post('degree-levels/batch-destroy', [DegreeLevelController::class, 'batchDestroy'])->name('degree-levels.batch-destroy')->middleware('permission:academic.structures.view');
Route::resource('degree-levels', DegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.structures.view');
