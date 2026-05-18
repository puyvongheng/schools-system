<?php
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
