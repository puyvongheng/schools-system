<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\PublicEvaluationController;

Route::prefix('evaluation')->group(function () {
    Route::get('/f/{slug}', [PublicEvaluationController::class, 'showCustomForm'])->name('evaluation.custom');
    Route::post('/public', [PublicEvaluationController::class, 'store'])->name('evaluation.store');
});
