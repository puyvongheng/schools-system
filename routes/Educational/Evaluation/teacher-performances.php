<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\TeacherPerformanceController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/reports', [TeacherPerformanceController::class, 'index'])->name('evaluation.reports.index');
    Route::get('/reports/export', [TeacherPerformanceController::class, 'export'])->name('evaluation.reports.export');
    Route::get('/reports/comparison', [TeacherPerformanceController::class, 'comparison'])->name('evaluation.reports.comparison');
    Route::get('/reports/comparison-export', [TeacherPerformanceController::class, 'exportComparison'])->name('evaluation.reports.exportComparison');
    Route::get('/reports/rankings', [TeacherPerformanceController::class, 'teacherRanking'])->name('evaluation.reports.rankings');
    Route::get('/reports/rankings-export', [TeacherPerformanceController::class, 'exportRanking'])->name('evaluation.reports.exportRanking');
    Route::get('/reports/teacher/{teacher}', [TeacherPerformanceController::class, 'teacherAnalysis'])->name('evaluation.reports.teacher');
});
