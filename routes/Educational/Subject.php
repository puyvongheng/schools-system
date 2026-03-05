<?php
use App\Http\Controllers\Educational\Structure\SubjectController;
Route::resource('educational/subjects', SubjectController::class);
Route::post('educational/subjects/{subject}/assign-teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
