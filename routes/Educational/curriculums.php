<?php
use App\Http\Controllers\Educational\Structure\CurriculumController;
use App\Http\Controllers\Educational\MajorSubjectController;
Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/major-subjects', [MajorSubjectController::class, 'index'])->name('major-subjects.index');
    Route::post('/major-subjects', [MajorSubjectController::class, 'store'])->name('major-subjects.store');
    Route::put('/major-subjects/{subject}', [MajorSubjectController::class, 'update'])->name('major-subjects.update');
    Route::delete('/major-subjects/{id}', [MajorSubjectController::class, 'destroy'])->name('major-subjects.destroy');
    Route::post('/major-subjects/assign', [MajorSubjectController::class, 'assign'])->name('major-subjects.assign');
    Route::post('/major-subjects/unassign', [MajorSubjectController::class, 'unassign'])->name('major-subjects.unassign');
    Route::get('/curriculums/json', [CurriculumController::class, 'getJson'])->name('curriculums.json');
    Route::get('/curriculums/pdf', [CurriculumController::class, 'pdf'])->name('curriculums.pdf');
    Route::get('/curriculums/excel', [CurriculumController::class, 'excel'])->name('curriculums.excel');
    Route::get('/curriculums/zip', [CurriculumController::class, 'zip'])->name('curriculums.zip');
    Route::resource('curriculums', CurriculumController::class);
    Route::post('curriculums/{curriculum}/add-subject',    [CurriculumController::class, 'addSubject'])->name('curriculums.add-subject');
    Route::delete('curriculums/{curriculum}/remove-subject/{subjectId}', [CurriculumController::class, 'removeSubject'])->name('curriculums.remove-subject');
    // Clone / Duplicate a curriculum (with all its subjects)
    Route::post('curriculums/{curriculum}/clone',          [CurriculumController::class, 'clone'])->name('curriculums.clone');
    // Bulk Insert: create multiple curriculum blocks in a single form submission
    Route::post('curriculums/bulk',                        [CurriculumController::class, 'bulkStore'])->name('curriculums.bulk');

});