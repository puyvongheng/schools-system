<?php
use App\Http\Controllers\Educational\Structure\SubjectController;

Route::middleware(['auth', 'role:Admin|Accountant', 'can:view_structure'])->group(function () {
    Route::get('educational/subjects-export-pdf', [SubjectController::class, 'pdf'])->name('subjects.pdf');
    Route::resource('educational/subjects', SubjectController::class);
    Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
});
