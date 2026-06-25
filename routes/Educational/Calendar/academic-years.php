<?php

use App\Http\Controllers\Educational\Calendar\AcademicYearController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('academic-years/export/pdf', [AcademicYearController::class, 'pdf'])->name('academic-years.pdf');
    Route::get('academic-years/export/excle', [AcademicYearController::class, 'excle'])->name('academic-years.xls');
    Route::get('academic-years/export/csv', [AcademicYearController::class, 'csv'])->name('academic-years.csv');
    Route::post('academic-years/import', [AcademicYearController::class, 'import'])->name('academic-years.import');
    Route::post('academic-years/batch-destroy', [AcademicYearController::class, 'batchDestroy'])->name('academic-years.batch-destroy');
    Route::resource('academic-years', AcademicYearController::class);
    Route::patch('academic-years/{id}/status', [AcademicYearController::class, 'updateStatus'])->name('academic-years.update-status');
    Route::post('academic-years/{id}/restore', [AcademicYearController::class, 'restore'])->name('academic-years.restore');
});
