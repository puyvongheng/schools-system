<?php

use App\Http\Controllers\Educational\Score\ScoreType\ScoreTypeController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('score/score-types/export-pdf', [ScoreTypeController::class, 'pdf'])->name('score-types.pdf')->middleware('can:scores.scoressettings.view');
    Route::resource('score/score-types', ScoreTypeController::class)->middleware('can:scores.scoressettings.view');
});
