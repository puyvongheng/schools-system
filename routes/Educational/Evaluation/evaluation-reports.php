<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationReportController;

Route::prefix('evaluation')->group(function () {
    Route::middleware(['auth', 'verified'])->group(function () {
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
