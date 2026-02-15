<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Educational\CurriculumController;
use App\Http\Controllers\Educational\Score\MajorTotalScoreController;
use App\Http\Controllers\Educational\Score\MajorGpaController;
use App\Http\Controllers\Educational\Score\MajorSubjectController;


Route::resource('educational/score/score-types', \App\Http\Controllers\Educational\Score\ScoreTypeController::class);
// Score
use App\Http\Controllers\Educational\Score\ScoreController;


Route::get('/educational/scores/json', [App\Http\Controllers\Educational\Score\ScoreController::class, 'getScoreSheetJson'])
    ->name('educational.scores.json');

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/scores/dashboard', [ScoreController::class, 'dashboard'])->name('scores.dashboard');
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

    Route::post(
        '/scores/major-total/upsert',
        [MajorTotalScoreController::class, 'upsert']
    )->name('scores.major-total.upsert');





    // 🔥 Major GPA (Year 1–4)
    Route::get(
        '/scores/major-gpa',
        [MajorGpaController::class, 'index']
    )->name('scores.major-gpa.index');

    Route::get(
        '/scores/major-gpa/pdf',
        [MajorGpaController::class, 'pdf']
    )->name('scores.major-gpa.pdf');

    Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');

    Route::get('/major-subjects', [MajorSubjectController::class, 'index'])->name('major-subjects.index');
    Route::post('/major-subjects', [MajorSubjectController::class, 'store'])->name('major-subjects.store');
    Route::put('/major-subjects/{subject}', [MajorSubjectController::class, 'update'])->name('major-subjects.update');
    Route::delete('/major-subjects/{id}', [MajorSubjectController::class, 'destroy'])->name('major-subjects.destroy');
    Route::post('/major-subjects/assign', [MajorSubjectController::class, 'assign'])->name('major-subjects.assign');
    Route::post('/major-subjects/unassign', [MajorSubjectController::class, 'unassign'])->name('major-subjects.unassign');

    Route::resource('curriculums', CurriculumController::class);
    Route::post('curriculums/{curriculum}/add-subject', [CurriculumController::class, 'addSubject'])->name('curriculums.add-subject');
    Route::delete('curriculums/{curriculum}/remove-subject/{subjectId}', [CurriculumController::class, 'removeSubject'])->name('curriculums.remove-subject');

});


