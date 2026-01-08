<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;




// excam
Route::resource('educational/score/exams', \App\Http\Controllers\Educational\Score\ExamController::class);
// type
Route::resource('educational/score/score-types', \App\Http\Controllers\Educational\Score\ScoreTypeController::class);
// Score
use App\Http\Controllers\Educational\Score\ScoreController;

Route::get('educational/scores/sheet', [
    ScoreController::class,
    'sheet'
])->name('educational.scores.sheet');



Route::get('/educational/scores/json', [App\Http\Controllers\Educational\Score\ScoreController::class, 'getScoreSheetJson'])
    ->name('educational.scores.json');

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
});

use App\Http\Controllers\Educational\Score\TranscriptController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    // List / Rankings
    Route::get('/transcript', [TranscriptController::class, 'index'])->name('transcript.index');
    // PDF Export Route
    Route::get('/transcript/pdf', [TranscriptController::class, 'indexPdf'])->name('transcript.pdf');
    // Detail / Show
    Route::get('/transcript/{student_id}', [TranscriptController::class, 'show'])->name('transcript.show');
});

