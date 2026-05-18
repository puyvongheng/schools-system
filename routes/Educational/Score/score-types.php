<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\ScoreType\ScoreTypeController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('score/score-types/export-pdf', [ScoreTypeController::class, 'pdf'])->name('score-types.pdf')->middleware('can:academic.scoressettings.view');
    Route::resource('score/score-types', ScoreTypeController::class)->middleware('can:academic.scoressettings.view');
});
