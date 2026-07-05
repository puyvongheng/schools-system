<?php

use App\Http\Controllers\Educational\Score\ScoreController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('scores/json', [ScoreController::class, 'getScoreSheetJson'])->name('scores.json')->middleware('can:scores.scores.view');

    Route::middleware(['can:scores.scores.view'])->group(function () {
        Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
        Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
        Route::post('/scores/import-preview', [ScoreController::class, 'importPreview'])->name('scores.import-preview');
        Route::post('/scores/import-final', [ScoreController::class, 'importFinal'])->name('scores.import-final');
        Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');
        Route::get('/scores/excel', [ScoreController::class, 'excel'])->name('scores.excel');
        Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');
    });
});

Route::get('/educational-score', fn () => Inertia::render('Educational/Score/Index'));
