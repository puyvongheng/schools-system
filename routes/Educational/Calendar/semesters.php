<?php

use App\Http\Controllers\Educational\Calendar\SemesterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('semesters/export/pdf', [SemesterController::class, 'pdf'])->name('semesters.pdf');
    Route::get('semesters/export/excle', [SemesterController::class, 'excle'])->name('semesters.xls');
    Route::get('semesters/export/csv', [SemesterController::class, 'csv'])->name('semesters.csv');
    Route::post('semesters/import', [SemesterController::class, 'import'])->name('semesters.import');
    Route::post('semesters/batch-destroy', [SemesterController::class, 'batchDestroy'])->name('semesters.batch-destroy');
    Route::resource('semesters', SemesterController::class);
    Route::patch('semesters/{id}/status', [SemesterController::class, 'updateStatus'])->name('semesters.update-status');
});
