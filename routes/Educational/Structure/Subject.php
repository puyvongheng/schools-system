<?php

use App\Http\Controllers\Educational\structure\SubjectController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('educational/subjects-export-pdf', [SubjectController::class, 'pdf'])->name('subjects.pdf');
    Route::get('educational/subjects/export-template', [SubjectController::class, 'exportTemplate'])->name('subjects.export.template')->middleware('permission:academic.subjects.create');
    Route::post('educational/subjects/import', [SubjectController::class, 'importExcel'])->name('subjects.import')->middleware('permission:academic.subjects.create');
    Route::post('educational/subjects/import-preview', [SubjectController::class, 'importPreview'])->name('subjects.import-preview')->middleware('permission:academic.subjects.create');
    Route::post('educational/subjects/import-check', [SubjectController::class, 'importCheck'])->name('subjects.import-check')->middleware('permission:academic.subjects.create');
    Route::post('educational/subjects/import-final', [SubjectController::class, 'importFinal'])->name('subjects.import-final')->middleware('permission:academic.subjects.create');
    Route::post('educational/subjects/batch-destroy', [SubjectController::class, 'batchDestroy'])->name('subjects.batch-destroy');
    Route::resource('educational/subjects', SubjectController::class);
    Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
});
