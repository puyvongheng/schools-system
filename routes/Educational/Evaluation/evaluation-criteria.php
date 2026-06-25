<?php

use App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController;
use Illuminate\Support\Facades\Route;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::prefix('criteria')->group(function () {
        Route::get('/', [EvaluationCriteriaController::class, 'index'])->name('evaluation.criteria.index');
        Route::post('/', [EvaluationCriteriaController::class, 'store'])->name('evaluation.criteria.store');
        Route::put('/{criteria}', [EvaluationCriteriaController::class, 'update'])->name('evaluation.criteria.update');
        Route::delete('/{criteria}', [EvaluationCriteriaController::class, 'destroy'])->name('evaluation.criteria.destroy');

        Route::get('/export', [EvaluationCriteriaController::class, 'export'])->name('evaluation.criteria.export');
        Route::get('/export-pdf', [EvaluationCriteriaController::class, 'exportPdf'])->name('evaluation.criteria.export.pdf');
        Route::post('/import', [EvaluationCriteriaController::class, 'import'])->name('evaluation.criteria.import');
    });

    // Template Management
    Route::post('/categories', [EvaluationCriteriaController::class, 'storeCategory'])->name('evaluation.categories.store');
    Route::put('/categories/{category}', [EvaluationCriteriaController::class, 'updateCategory'])->name('evaluation.categories.update');
    Route::delete('/categories/{category}', [EvaluationCriteriaController::class, 'destroyCategory'])->name('evaluation.categories.destroy');

    // Group Management
    Route::post('/groups', [EvaluationCriteriaController::class, 'storeGroup'])->name('evaluation.groups.store');
    Route::put('/groups/{group}', [EvaluationCriteriaController::class, 'updateGroup'])->name('evaluation.groups.update');
    Route::delete('/groups/{group}', [EvaluationCriteriaController::class, 'destroyGroup'])->name('evaluation.groups.destroy');
});
