<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\MajorDegreeLevelController;

Route::get('educational/major-degree-levels-export-pdf', [MajorDegreeLevelController::class, 'pdf'])->name('major-degree-levels.pdf')->middleware('permission:academic.structures.view');
Route::post('major-degree-levels/batch-destroy', [MajorDegreeLevelController::class, 'batchDestroy'])->name('major-degree-levels.batch-destroy')->middleware('permission:academic.structures.view');
Route::resource('major-degree-levels', MajorDegreeLevelController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.structures.view');
