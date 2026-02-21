<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Educational\Score\{MajorTotalScoreController,MajorGpaController,ScoreController,ScoreTypeController};


Route::resource('educational/score/score-types', ScoreTypeController::class);
// Score
Route::get('/educational/scores/json', [ScoreController::class, 'getScoreSheetJson'])->name('educational.scores.json');

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/scores/dashboard', [ScoreController::class, 'dashboard'])->name('scores.dashboard');
    Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
    Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');

    Route::get('/scores/major-total', [MajorTotalScoreController::class, 'index'])->name('scores.major-total.index');

    Route::get('/scores/major-total/pdf', [MajorTotalScoreController::class, 'pdf'])->name('scores.major-total.pdf');

    Route::post('/scores/major-total/upsert', [MajorTotalScoreController::class, 'upsert'])->name('scores.major-total.upsert');



    // 🔥 Major GPA (Year 1–4)
    Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');

    Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');

    Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');

});

Route::get( '/educational-score', fn() => Inertia::render('Educational/Score/Index'));
