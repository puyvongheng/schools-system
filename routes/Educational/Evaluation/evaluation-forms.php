<?php

use App\Http\Controllers\Educational\Evaluation\EvaluationFormController;
use App\Http\Controllers\Educational\Evaluation\FakeEvaluationController;
use Illuminate\Support\Facades\Route;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::prefix('forms')->group(function () {
        Route::get('/', [EvaluationFormController::class, 'index'])->name('evaluation.forms.index');
        Route::get('/create', [EvaluationFormController::class, 'create'])->name('evaluation.forms.create');
        Route::post('/', [EvaluationFormController::class, 'store'])->name('evaluation.forms.store');
        Route::post('/auto-create', [EvaluationFormController::class, 'autoCreate'])->name('evaluation.forms.auto-create');
        Route::post('/auto-create-management', [EvaluationFormController::class, 'autoCreateManagement'])->name('evaluation.forms.auto-create-management');
        Route::get('/curriculum-data', [EvaluationFormController::class, 'getCurriculumData'])->name('evaluation.forms.curriculum-data');
        Route::get('/export', [EvaluationFormController::class, 'export'])->name('evaluation.forms.export');
        Route::get('/{form}/edit', [EvaluationFormController::class, 'edit'])->name('evaluation.forms.edit');

        Route::get('/{form}/results', [EvaluationFormController::class, 'results'])->name('evaluation.forms.results');
        Route::get('/{form}/export-results', [EvaluationFormController::class, 'exportResults'])->name('evaluation.forms.export-results');
        Route::post('/{form}/notify', [EvaluationFormController::class, 'notifyStudents'])->name('evaluation.forms.notify');
        Route::patch('/{form}/toggle-status', [EvaluationFormController::class, 'toggleStatus'])->name('evaluation.forms.toggle-status');
        Route::patch('/{form}/toggle-login', [EvaluationFormController::class, 'toggleLogin'])->name('evaluation.forms.toggle-login');
        Route::put('/{form}', [EvaluationFormController::class, 'update'])->name('evaluation.forms.update');
        Route::delete('/{form}', [EvaluationFormController::class, 'destroy'])->name('evaluation.forms.destroy');

        // ── Fake / Test Data (Dev only) ──────────────────────────────────────
        Route::post('/{form}/fake-generate', [FakeEvaluationController::class, 'generate'])->name('evaluation.forms.fake-generate');
        Route::delete('/{form}/fake-clear', [FakeEvaluationController::class, 'clear'])->name('evaluation.forms.fake-clear');
        Route::delete('/bulk-delete-by-year/{academicYearId}', [EvaluationFormController::class, 'deleteByAcademicYear'])->name('evaluation.forms.delete-by-year');
    });
});
