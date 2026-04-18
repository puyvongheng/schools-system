<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\{MajorTotalScoreController,MajorGpaController,ScoreController,ScoreTypeController,ScoreSettingController,TranscriptController};
Route::resource('educational/score/score-types', ScoreTypeController::class);
// Score
Route::get('/educational/scores/json', [ScoreController::class, 'getScoreSheetJson'])->name('educational.scores.json');

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
    Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');

    Route::get('/scores/major-total', [MajorTotalScoreController::class, 'index'])->name('scores.major-total.index');

    Route::get('/scores/major-total/yearly', [MajorTotalScoreController::class, 'yearlyIndex'])->name('scores.major-total.yearly');
    Route::get('/scores/major-total/yearly/all', [MajorTotalScoreController::class, 'yearlyAllIndex'])->name('scores.major-total.yearly.all');
    Route::get('/scores/major-total/yearly/pdf', [MajorTotalScoreController::class, 'yearlyPdf'])->name('scores.major-total.yearly.pdf');

    // 🌟 Multi-year summary (Year 1, 2, 3, 4 compare)
    Route::get('/scores/major-total/all-years', [MajorTotalScoreController::class, 'allYearsIndex'])->name('scores.major-total.all-years');

    Route::get('/scores/major-total/pdf', [MajorTotalScoreController::class, 'pdf'])->name('scores.major-total.pdf');

    Route::post('/scores/major-total/upsert', [MajorTotalScoreController::class, 'upsert'])->name('scores.major-total.upsert');
    // 🔥 Major GPA (Year 1–4)
    Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');

    Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');

    Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');


    
    // ── Transcript ────────────────────────────────────────────
    Route::get('/transcript', [TranscriptController::class, 'index'])->name('transcript.index');
    Route::get('/transcript/pdf', [TranscriptController::class, 'indexPdf'])->name('transcript.pdf');
    Route::get('/transcript/{id}', [TranscriptController::class, 'show'])->name('transcript.show');
    Route::get('/transcript/{id}/pdf', [TranscriptController::class, 'showPdf'])->name('transcript.show.pdf');
    Route::get('/transcript/{id}/pdf/detail', [TranscriptController::class, 'showPdfDetail'])->name('transcript.show.pdf.detail');
    Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])->name('transcript.myTranscript');

    


    
    
    // ── Score Settings (Academic Rules + Grade Settings) ──────────────
    Route::get('/scores/settings/Academic Rules', [ScoreSettingController::class, 'academicRuleIndex'])->name('scores.settings.academic-rules');
    Route::get('/scores/settings/Grade Settings', [ScoreSettingController::class, 'gradeSettingIndex'])->name('scores.settings.grade-settings');



    // Academic Rules
    Route::post('/scores/settings/rules',           [ScoreSettingController::class, 'storeRule'])->name('scores.settings.rules.store');
    Route::put('/scores/settings/rules/{scoreAcademicRule}',   [ScoreSettingController::class, 'updateRule'])->name('scores.settings.rules.update');
    Route::delete('/scores/settings/rules/{scoreAcademicRule}',[ScoreSettingController::class, 'destroyRule'])->name('scores.settings.rules.destroy');



    // Grade Settings
    Route::post('/scores/settings/grades',              [ScoreSettingController::class, 'storeGrade'])->name('scores.settings.grades.store');
    Route::put('/scores/settings/grades/{scoreGradeSetting}',   [ScoreSettingController::class, 'updateGrade'])->name('scores.settings.grades.update');
    Route::delete('/scores/settings/grades/{scoreGradeSetting}',[ScoreSettingController::class, 'destroyGrade'])->name('scores.settings.grades.destroy');
    Route::post('/scores/settings/grades/seed-defaults',[ScoreSettingController::class, 'seedDefaultGrades'])->name('scores.settings.grades.seed');

});

Route::get( '/educational-score', fn() => Inertia::render('Educational/Score/Index'));
