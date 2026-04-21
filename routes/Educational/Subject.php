<?php
use App\Http\Controllers\Educational\Structure\SubjectController;

Route::prefix('educational/structure')->name('educational.structure.')->middleware(['auth', 'role:Admin|Accountant', 'can:view_structure'])->group(function () {
    Route::resource('educational/subjects', SubjectController::class);
    Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
});
