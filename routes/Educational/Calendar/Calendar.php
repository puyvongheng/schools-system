<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Calendar\{AcademicYearController, SemesterController, CalendarDiagramController};
Route::middleware(['auth'])->group(function () {
    Route::get('academic-years/export/pdf', [AcademicYearController::class, 'pdf'])->name('academic-years.pdf');
    Route::get('academic-years/export/excle', [AcademicYearController::class, 'excle'])->name('academic-years.xls');
    Route::get('academic-years/export/csv', [AcademicYearController::class, 'csv'])->name('academic-years.csv');
    Route::post('academic-years/import', [AcademicYearController::class, 'import'])->name('academic-years.import');
    Route::post('academic-years/batch-destroy', [AcademicYearController::class, 'batchDestroy'])->name('academic-years.batch-destroy')->middleware('permission:delete_academic_years');
    Route::resource('academic-years', AcademicYearController::class)->only(['index', 'show'])->middleware('permission:view_academic_years');
    Route::resource('academic-years', AcademicYearController::class)->only(['create', 'store'])->middleware('permission:create_academic_years');
    Route::resource('academic-years', AcademicYearController::class)->only(['edit', 'update'])->middleware('permission:edit_academic_years');
    Route::resource('academic-years', AcademicYearController::class)->only(['destroy'])->middleware('permission:delete_academic_years');
    Route::patch('academic-years/{id}/status', [AcademicYearController::class, 'updateStatus'])->name('academic-years.update-status')->middleware('permission:delete_academic_years');
    Route::post('academic-years/{id}/restore', [AcademicYearController::class, 'restore'])->name('academic-years.restore')->middleware('permission:delete_academic_years');
});
Route::middleware(['auth'])->group(function () {
    Route::get('semesters/export/pdf', [SemesterController::class, 'pdf'])->name('semesters.pdf');
    Route::get('semesters/export/excle', [SemesterController::class, 'excle'])->name('semesters.xls');
    Route::get('semesters/export/csv', [SemesterController::class, 'csv'])->name('semesters.csv');
    Route::post('semesters/import', [SemesterController::class, 'import'])->name('semesters.import');
    Route::post('semesters/batch-destroy', [SemesterController::class, 'batchDestroy'])->name('semesters.batch-destroy');
    Route::resource('semesters', SemesterController::class);
    Route::patch('semesters/{id}/status', [SemesterController::class, 'updateStatus'])->name('semesters.update-status');
});
