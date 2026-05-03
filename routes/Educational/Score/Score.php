<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\{MajorTotalScoreController, MajorGpaController, ScoreController, TranscriptController, ScoreFormulaController};
use App\Http\Controllers\Educational\Score\ScoreType\ScoreTypeController;
use App\Http\Controllers\Educational\Score\ScoreSetting\ScoreSettingController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    
    // Score Types (Settings)
    Route::get('score/score-types/export-pdf', [ScoreTypeController::class, 'pdf'])->name('score-types.pdf')->middleware('can:view_scoressettings');
    Route::resource('score/score-types', ScoreTypeController::class)->middleware('can:view_scoressettings');

    // Score Sheets JSON
    Route::get('scores/json', [ScoreController::class, 'getScoreSheetJson'])->name('scores.json')->middleware('can:view_scores');

    // Main Score Management
    Route::middleware(['can:view_scores'])->group(function () {
        Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
        Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
        Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');

        // Major Total Scores
        Route::get('/scores/major-total', [MajorTotalScoreController::class, 'index'])->name('scores.major-total.index');
        Route::get('/scores/major-total/by-class', [MajorTotalScoreController::class, 'byClassIndex'])->name('scores.major-total.by-class');
        Route::get('/scores/major-total/by-class/pdf', [MajorTotalScoreController::class, 'byClassPdf'])->name('scores.major-total.by-class.pdf');
        Route::get('/scores/major-total/yearly', [MajorTotalScoreController::class, 'yearlyIndex'])->name('scores.major-total.yearly');
        Route::get('/scores/major-total/yearly/all', [MajorTotalScoreController::class, 'yearlyAllIndex'])->name('scores.major-total.yearly.all');
        Route::get('/scores/major-total/yearly/pdf', [MajorTotalScoreController::class, 'yearlyPdf'])->name('scores.major-total.yearly.pdf');
        
        // Multi-year summary
        Route::get('/scores/major-total/all-years', [MajorTotalScoreController::class, 'allYearsIndex'])->name('scores.major-total.all-years');
        Route::get('/scores/major-total/pdf', [MajorTotalScoreController::class, 'pdf'])->name('scores.major-total.pdf');
        Route::get('/scores/major-total/zip', [MajorTotalScoreController::class, 'downloadZip'])->name('scores.major-total.zip');
        Route::post('/scores/major-total/upsert', [MajorTotalScoreController::class, 'upsert'])->name('scores.major-total.upsert');

        // Major GPA
        Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');
        Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');

        // Certificates
        Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');

        // Transcript
        Route::get('/transcript', [TranscriptController::class, 'index'])->name('transcript.index');
        Route::get('/transcript/pdf', [TranscriptController::class, 'indexPdf'])->name('transcript.pdf');
        Route::get('/transcript/{id}', [TranscriptController::class, 'show'])->name('transcript.show');
        Route::get('/transcript/{id}/pdf', [TranscriptController::class, 'showPdf'])->name('transcript.show.pdf');
        Route::get('/transcript/{id}/pdf/detail', [TranscriptController::class, 'showPdfDetail'])->name('transcript.show.pdf.detail');
        Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])->name('transcript.myTranscript');
    });

    // Score Settings (Academic Rules + Grade Settings)
    Route::middleware(['can:view_scoressettings'])->group(function () {
        Route::get('/scores/settings/Academic Rules', [ScoreSettingController::class, 'academicRuleIndex'])->name('scores.settings.academic-rules');
        Route::get('/scores/settings/Grade Settings', [ScoreSettingController::class, 'gradeSettingIndex'])->name('scores.settings.grade-settings');
        Route::get('/scores/settings/grades/export-pdf', [ScoreSettingController::class, 'gradePdf'])->name('scores.settings.grade-settings.pdf');
        Route::get('/scores/settings/academic-rules/export-pdf', [ScoreSettingController::class, 'academicRulePdf'])->name('scores.settings.academic-rules.pdf');

        // Score Periods
        Route::get('/scores/settings/periods', [ScoreSettingController::class, 'periodIndex'])->name('scores.settings.periods.index');
        Route::post('/scores/settings/periods', [ScoreSettingController::class, 'storePeriod'])->name('scores.settings.periods.store');
        Route::put('/scores/settings/periods/{period}', [ScoreSettingController::class, 'updatePeriod'])->name('scores.settings.periods.update');
        Route::delete('/scores/settings/periods/{period}', [ScoreSettingController::class, 'destroyPeriod'])->name('scores.settings.periods.destroy');

        // Score Summaries
        Route::get('/scores/settings/summaries', [ScoreSettingController::class, 'summaryIndex'])->name('scores.settings.summaries.index');
        Route::post('/scores/settings/summaries/recalculate', [ScoreSettingController::class, 'recalculateSummary'])->name('scores.settings.summaries.recalculate');

        // Academic Rules
        Route::post('/scores/settings/rules', [ScoreSettingController::class, 'storeRule'])->name('scores.settings.rules.store');
        Route::put('/scores/settings/rules/{scoreAcademicRule}', [ScoreSettingController::class, 'updateRule'])->name('scores.settings.rules.update');
        Route::delete('/scores/settings/rules/{scoreAcademicRule}', [ScoreSettingController::class, 'destroyRule'])->name('scores.settings.rules.destroy');

        // Grade Settings
        Route::post('/scores/settings/grades', [ScoreSettingController::class, 'storeGrade'])->name('scores.settings.grades.store');
        Route::put('/scores/settings/grades/{scoreGradeSetting}', [ScoreSettingController::class, 'updateGrade'])->name('scores.settings.grades.update');
        Route::delete('/scores/settings/grades/{scoreGradeSetting}', [ScoreSettingController::class, 'destroyGrade'])->name('scores.settings.grades.destroy');
        Route::post('/scores/settings/grades/seed-defaults', [ScoreSettingController::class, 'seedDefaultGrades'])->name('scores.settings.grades.seed');

        // Score Formulas
        Route::get('/scores/settings/formulas', [ScoreFormulaController::class, 'index'])->name('scores.formulas.index');
        Route::post('/scores/settings/formulas', [ScoreFormulaController::class, 'store'])->name('scores.formulas.store');
        Route::put('/scores/settings/formulas/{formula}', [ScoreFormulaController::class, 'update'])->name('scores.formulas.update');
        Route::delete('/scores/settings/formulas/{formula}', [ScoreFormulaController::class, 'destroy'])->name('scores.formulas.destroy');
    });
});

Route::get('/educational-score', fn() => Inertia::render('Educational/Score/Index'));
