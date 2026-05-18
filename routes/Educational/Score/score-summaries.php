<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\Summary\ScoreSummaryController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scoressettings.view'])->group(function () {
    Route::get('scores/settings/summaries', [ScoreSummaryController::class, 'index'])->name('scores.settings.summaries.index');
    Route::get('scores/settings/summaries/export-pdf', [ScoreSummaryController::class, 'pdf'])->name('scores.settings.summaries.pdf');
    Route::get('scores/settings/summaries/detail', [ScoreSummaryController::class, 'detail'])->name('scores.settings.summaries.detail');
    Route::post('scores/settings/summaries/recalculate', [ScoreSummaryController::class, 'recalculate'])->name('scores.settings.summaries.recalculate');
});
