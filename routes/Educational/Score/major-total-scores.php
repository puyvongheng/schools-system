<?php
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
