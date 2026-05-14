<?php
use App\Http\Controllers\Educational\Structure\SubjectController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:Admin|Accountant', 'can:academic.structures.view'])->group(function () {
    Route::get('educational/subjects-export-pdf', [SubjectController::class, 'pdf'])->name('subjects.pdf');
    Route::post('educational/subjects/batch-destroy', [SubjectController::class, 'batchDestroy'])->name('subjects.batch-destroy');
    Route::resource('educational/subjects', SubjectController::class);
    Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
});
