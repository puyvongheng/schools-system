<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Educational\Score\MajorTotalScoreController;
use App\Http\Controllers\Educational\Score\MajorGpaController;




Route::resource('educational/score/score-types', \App\Http\Controllers\Educational\Score\ScoreTypeController::class);
// Score
use App\Http\Controllers\Educational\Score\ScoreController;


Route::get('/educational/scores/json', [App\Http\Controllers\Educational\Score\ScoreController::class, 'getScoreSheetJson'])
    ->name('educational.scores.json');

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
    Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');

    Route::get(
        '/scores/major-total',
        [MajorTotalScoreController::class, 'index']
    )->name('scores.major-total.index');


    Route::get(
        '/scores/major-total/pdf',
        [MajorTotalScoreController::class, 'pdf']
    )->name('scores.major-total.pdf');





    // 🔥 Major GPA (Year 1–4)
    Route::get(
        '/scores/major-gpa',
        [MajorGpaController::class, 'index']
    )->name('scores.major-gpa.index');

    Route::get(
        '/scores/major-gpa/pdf',
        [MajorGpaController::class, 'pdf']
    )->name('scores.major-gpa.pdf');

});


