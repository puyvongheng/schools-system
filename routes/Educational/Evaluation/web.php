<?php

use App\Http\Controllers\Educational\Evaluation\EvaluationController;
use App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController;
use App\Http\Controllers\Educational\Evaluation\EvaluationFormController;
use App\Http\Controllers\Educational\Evaluation\EvaluationReportController;
use App\Http\Controllers\Educational\Evaluation\EvaluationDashboardController;
use App\Http\Controllers\Educational\Evaluation\PublicEvaluationController;
use Illuminate\Support\Facades\Route;

Route::prefix('evaluation')->group(function () {
    // Public evaluation form (Old way - all criteria) - DISABLED
    // Route::get('/public', [PublicEvaluationController::class, 'publicForm'])->name('evaluation.public');

    // Custom Public Form (By Slug)
    Route::get('/f/{slug}', [PublicEvaluationController::class, 'showCustomForm'])->name('evaluation.custom');

    Route::post('/public', [PublicEvaluationController::class, 'store'])->name('evaluation.store');

    // Admin/Staff routes
    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/dashboard', [EvaluationDashboardController::class, 'dashboard'])->name('evaluation.dashboard');
        Route::get('/analytics', [EvaluationDashboardController::class, 'analytics'])->name('evaluation.analytics');
        Route::get('/', [EvaluationController::class, 'index'])->name('evaluation.index');
        // Criteria Management
        Route::prefix('criteria')->group(function () {
            Route::get('/', [EvaluationCriteriaController::class, 'index'])->name('evaluation.criteria.index');
            Route::post('/', [EvaluationCriteriaController::class, 'store'])->name('evaluation.criteria.store');
            Route::put('/{criteria}', [EvaluationCriteriaController::class, 'update'])->name('evaluation.criteria.update');
            Route::delete('/{criteria}', [EvaluationCriteriaController::class, 'destroy'])->name('evaluation.criteria.destroy');

            // Export & Import
            Route::get('/export', [EvaluationCriteriaController::class, 'export'])->name('evaluation.criteria.export');
            Route::get('/export-pdf', [EvaluationCriteriaController::class, 'exportPdf'])->name('evaluation.criteria.export.pdf');
            Route::post('/import', [EvaluationCriteriaController::class, 'import'])->name('evaluation.criteria.import');
        });

        // Form Builder
        Route::prefix('forms')->group(function () {
            Route::get('/', [EvaluationFormController::class, 'index'])->name('evaluation.forms.index');
            Route::get('/create', [EvaluationFormController::class, 'create'])->name('evaluation.forms.create');
            Route::post('/', [EvaluationFormController::class, 'store'])->name('evaluation.forms.store');
            Route::post('/auto-create', [EvaluationFormController::class, 'autoCreate'])->name('evaluation.forms.auto-create');
            Route::get('/curriculum-data', [EvaluationFormController::class, 'getCurriculumData'])->name('evaluation.forms.curriculum-data');
            Route::get('/export', [EvaluationFormController::class, 'export'])->name('evaluation.forms.export');
            Route::get('/{form}/edit', [EvaluationFormController::class, 'edit'])->name('evaluation.forms.edit');
            Route::get('/{form}/results', [EvaluationFormController::class, 'results'])->name('evaluation.forms.results');
            Route::get('/{form}/export-results', [EvaluationFormController::class, 'exportResults'])->name('evaluation.forms.export-results');
            Route::patch('/{form}/toggle-status', [EvaluationFormController::class, 'toggleStatus'])->name('evaluation.forms.toggle-status');
            Route::put('/{form}', [EvaluationFormController::class, 'update'])->name('evaluation.forms.update');
            Route::delete('/{form}', [EvaluationFormController::class, 'destroy'])->name('evaluation.forms.destroy');
        });

        // Evaluation Criteria & Template Management
        Route::get('/criteria', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'index'])->name('evaluation.criteria.index');
        Route::post('/criteria', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'store'])->name('evaluation.criteria.store');
        Route::put('/criteria/{criteria}', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'update'])->name('evaluation.criteria.update');
        Route::delete('/criteria/{criteria}', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'destroy'])->name('evaluation.criteria.destroy');
        
        // Template Management
        Route::post('/categories', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'storeCategory'])->name('evaluation.categories.store');
        Route::put('/categories/{category}', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'updateCategory'])->name('evaluation.categories.update');
        Route::delete('/categories/{category}', [App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController::class, 'destroyCategory'])->name('evaluation.categories.destroy');

        // Teacher Performance Reports
        Route::get('/reports', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'index'])->name('evaluation.reports.index');
        Route::get('/reports/export', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'export'])->name('evaluation.reports.export');
        Route::get('/reports/comparison', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'comparison'])->name('evaluation.reports.comparison');
        Route::get('/reports/comparison-export', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'exportComparison'])->name('evaluation.reports.exportComparison');
        Route::get('/reports/rankings', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'teacherRanking'])->name('evaluation.reports.rankings');
        Route::get('/reports/rankings-export', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'exportRanking'])->name('evaluation.reports.exportRanking');
        Route::get('/reports/teacher/{teacher}', [App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController::class, 'teacherAnalysis'])->name('evaluation.reports.teacher');

        // Admin Issues/Feedback Management (Previously named reports)
        Route::prefix('admin/issues')->group(function () {
            Route::get('/', [EvaluationReportController::class, 'index'])->name('evaluation.issues.index');
            Route::get('/export', [EvaluationReportController::class, 'export'])->name('evaluation.issues.export');
            Route::patch('/{report}/status', [EvaluationReportController::class, 'updateStatus'])->name('evaluation.issues.update-status');
            Route::delete('/{report}', [EvaluationReportController::class, 'destroy'])->name('evaluation.issues.destroy');
        });
    });

    // Public Issue Reporting
    Route::get('/report-issue', [EvaluationReportController::class, 'publicCreate'])->name('evaluation.issues.public-create');
    Route::post('/reports', [EvaluationReportController::class, 'store'])->name('evaluation.issues.store');
});
