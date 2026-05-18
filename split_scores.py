import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\Educational\Score"

files = {
    'score-types.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\ScoreType\ScoreTypeController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('score/score-types/export-pdf', [ScoreTypeController::class, 'pdf'])->name('score-types.pdf')->middleware('can:academic.scoressettings.view');
    Route::resource('score/score-types', ScoreTypeController::class)->middleware('can:academic.scoressettings.view');
});
''',

    'scores.php': '''<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\ScoreController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('scores/json', [ScoreController::class, 'getScoreSheetJson'])->name('scores.json')->middleware('can:academic.scores.view');
    
    Route::middleware(['can:academic.scores.view'])->group(function () {
        Route::get('/scores', [ScoreController::class, 'index'])->name('scores.index');
        Route::post('/scores/upsert', [ScoreController::class, 'upsert'])->name('scores.upsert');
        Route::get('/scores/pdf', [ScoreController::class, 'pdf'])->name('scores.pdf');
        Route::get('/scores/certificate/pdf', [ScoreController::class, 'certificatePdf'])->name('scores.certificate.pdf');
    });
});

Route::get('/educational-score', fn() => Inertia::render('Educational/Score/Index'));
''',

    'major-total-scores.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\MajorTotalScoreController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scores.view'])->group(function () {
    Route::get('/scores/major-total', [MajorTotalScoreController::class, 'index'])->name('scores.major-total.index');
    Route::get('/scores/major-total/by-class', [MajorTotalScoreController::class, 'byClassIndex'])->name('scores.major-total.by-class');
    Route::get('/scores/major-total/by-class/pdf', [MajorTotalScoreController::class, 'byClassPdf'])->name('scores.major-total.by-class.pdf');
    Route::get('/scores/major-total/yearly', [MajorTotalScoreController::class, 'yearlyIndex'])->name('scores.major-total.yearly');
    Route::get('/scores/major-total/yearly/all', [MajorTotalScoreController::class, 'yearlyAllIndex'])->name('scores.major-total.yearly.all');
    Route::get('/scores/major-total/yearly/pdf', [MajorTotalScoreController::class, 'yearlyPdf'])->name('scores.major-total.yearly.pdf');
    
    Route::get('/scores/major-total/all-years', [MajorTotalScoreController::class, 'allYearsIndex'])->name('scores.major-total.all-years');
    Route::get('/scores/major-total/pdf', [MajorTotalScoreController::class, 'pdf'])->name('scores.major-total.pdf');
    Route::get('/scores/major-total/zip', [MajorTotalScoreController::class, 'downloadZip'])->name('scores.major-total.zip');
    Route::post('/scores/major-total/upsert', [MajorTotalScoreController::class, 'upsert'])->name('scores.major-total.upsert');
    Route::post('/scores/major-total/save-summary', [MajorTotalScoreController::class, 'saveSummary'])->name('scores.major-total.save-summary');
});
''',

    'major-gpas.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\MajorGpaController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scores.view'])->group(function () {
    Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');
    Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');
});
''',

    'transcripts.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/transcript', [TranscriptController::class, 'index'])->name('transcript.index')->middleware('can:academic.scores.view');
    Route::get('/transcript/pdf', [TranscriptController::class, 'indexPdf'])->name('transcript.pdf')->middleware('can:academic.scores.view');
    Route::get('/transcript/{id}', [TranscriptController::class, 'show'])->name('transcript.show');
    Route::get('/transcript/{id}/pdf', [TranscriptController::class, 'showPdf'])->name('transcript.show.pdf');
    Route::get('/transcript/{id}/pdf/detail', [TranscriptController::class, 'showPdfDetail'])->name('transcript.show.pdf.detail');
    Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])->name('transcript.myTranscript');
});
''',

    'score-settings.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\ScoreSetting\ScoreSettingController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scoressettings.view'])->group(function () {
    Route::get('/scores/settings/Grade Settings', [ScoreSettingController::class, 'gradeSettingIndex'])->name('scores.settings.grade-settings');
    Route::get('/scores/settings/grades/export-pdf', [ScoreSettingController::class, 'gradePdf'])->name('scores.settings.grade-settings.pdf');
    Route::post('/scores/settings/grades', [ScoreSettingController::class, 'storeGrade'])->name('scores.settings.grades.store');
    Route::put('/scores/settings/grades/{scoreGradeSetting}', [ScoreSettingController::class, 'updateGrade'])->name('scores.settings.grades.update');
    Route::delete('/scores/settings/grades/{scoreGradeSetting}', [ScoreSettingController::class, 'destroyGrade'])->name('scores.settings.grades.destroy');
    Route::post('/scores/settings/grades/seed-defaults', [ScoreSettingController::class, 'seedDefaultGrades'])->name('scores.settings.grades.seed');
});
''',

    'score-summaries.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\ScoreSetting\ScoreSummaryController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scoressettings.view'])->group(function () {
    Route::get('scores/settings/summaries', [ScoreSummaryController::class, 'index'])->name('scores.settings.summaries.index');
    Route::get('scores/settings/summaries/export-pdf', [ScoreSummaryController::class, 'pdf'])->name('scores.settings.summaries.pdf');
    Route::get('scores/settings/summaries/detail', [ScoreSummaryController::class, 'detail'])->name('scores.settings.summaries.detail');
    Route::post('scores/settings/summaries/recalculate', [ScoreSummaryController::class, 'recalculate'])->name('scores.settings.summaries.recalculate');
});
'''
}

for filename, content in files.items():
    filepath = os.path.join(base_dir, filename)
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Created {filename}")

score_file = os.path.join(base_dir, "Score.php")
if os.path.exists(score_file):
    os.remove(score_file)
    print("Removed Score.php")
