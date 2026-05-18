import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\Educational\Evaluation"

files = {
    'public-evaluations.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\PublicEvaluationController;

Route::prefix('evaluation')->group(function () {
    Route::get('/f/{slug}', [PublicEvaluationController::class, 'showCustomForm'])->name('evaluation.custom');
    Route::post('/public', [PublicEvaluationController::class, 'store'])->name('evaluation.store');
});
''',

    'evaluation-dashboards.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationDashboardController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [EvaluationDashboardController::class, 'dashboard'])->name('evaluation.dashboard');
    Route::get('/analytics', [EvaluationDashboardController::class, 'analytics'])->name('evaluation.analytics');
});
''',

    'evaluations.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [EvaluationController::class, 'index'])->name('evaluation.index');
});
''',

    'evaluation-criteria.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationCriteriaController;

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
});
''',

    'evaluation-forms.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationFormController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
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
});
''',

    'teacher-performances.php': '''<?php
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
''',

    'evaluation-reports.php': '''<?php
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
'''
}

for filename, content in files.items():
    filepath = os.path.join(base_dir, filename)
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Created {filename}")

web_file = os.path.join(base_dir, "web.php")
if os.path.exists(web_file):
    os.remove(web_file)
    print("Removed web.php")
