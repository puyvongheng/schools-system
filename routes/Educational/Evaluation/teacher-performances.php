<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\Reports\TeacherReportController;
use App\Http\Controllers\Educational\Evaluation\Reports\ComparisonReportController;
use App\Http\Controllers\Educational\Evaluation\Reports\TeacherRankingReportController;
use App\Http\Controllers\Educational\Evaluation\Reports\TeacherAnalysisReportController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/reports', [TeacherReportController::class, 'index'])->name('evaluation.reports.index');
    Route::get('/reports/export', [TeacherReportController::class, 'export'])->name('evaluation.reports.export');
    
    Route::get('/reports/comparison', [ComparisonReportController::class, 'comparison'])->name('evaluation.reports.comparison');
    Route::get('/reports/comparison-export', [ComparisonReportController::class, 'exportComparison'])->name('evaluation.reports.exportComparison');
    
    Route::get('/reports/rankings', [TeacherRankingReportController::class, 'teacherRanking'])->name('evaluation.reports.rankings');
    Route::get('/reports/rankings-export', [TeacherRankingReportController::class, 'exportRanking'])->name('evaluation.reports.exportRanking');
    Route::get('/reports/teacher/{teacher}', [TeacherAnalysisReportController::class, 'teacherAnalysis'])->name('evaluation.reports.teacher');
    Route::get('/reports/teacher/{teacher}/export', [TeacherAnalysisReportController::class, 'exportAnalysis'])->name('evaluation.reports.teacher.export');
    Route::get('/reports/teacher/{teacher}/chart', [TeacherAnalysisReportController::class, 'teacherChart'])->name('evaluation.reports.teacherChart');
});
