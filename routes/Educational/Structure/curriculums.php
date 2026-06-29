<?php

use App\Http\Controllers\Educational\Score\MajorSubjectController;
use App\Http\Controllers\Educational\structure\Curriculum\CurriculumController;
use App\Http\Controllers\Educational\structure\Curriculum\CurriculumSubjectController;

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
    Route::get('/curriculums/export-data', [CurriculumController::class, 'exportData'])->name('curriculums.export-data');
    Route::post('/curriculums/import', [CurriculumController::class, 'import'])->name('curriculums.import');
    Route::post('/curriculums/import-preview', [CurriculumController::class, 'importPreview'])->name('curriculums.import-preview');
    Route::post('/curriculums/import-check', [CurriculumController::class, 'importCheck'])->name('curriculums.import-check');
    Route::post('/curriculums/import-final', [CurriculumController::class, 'importFinal'])->name('curriculums.import-final');
    Route::get('/curriculums/export-template', [CurriculumController::class, 'exportTemplate'])->name('curriculums.export-template');
    Route::get('/curriculums/zip', [CurriculumController::class, 'zip'])->name('curriculums.zip');
    Route::post('/curriculums/batch-destroy', [CurriculumController::class, 'batchDestroy'])->name('curriculums.batch-destroy');
    Route::resource('curriculums', CurriculumController::class);
    Route::post('curriculums/{curriculum}/add-subject', [CurriculumSubjectController::class, 'addSubject'])->name('curriculums.add-subject');
    Route::put('curriculums/{curriculum}/update-subject/{subjectId}', [CurriculumSubjectController::class, 'updateSubject'])->name('curriculums.update-subject');
    Route::delete('curriculums/{curriculum}/remove-subject/{subjectId}', [CurriculumSubjectController::class, 'removeSubject'])->name('curriculums.remove-subject');
    // Clone / Duplicate a curriculum (with all its subjects)
    Route::post('curriculums/{curriculum}/clone', [CurriculumController::class, 'clone'])->name('curriculums.clone');
    // Bulk Insert: create multiple curriculum blocks in a single form submission
    Route::post('curriculums/bulk', [CurriculumController::class, 'bulkStore'])->name('curriculums.bulk');

    // Curriculum Leaders
    Route::post('curriculums/{curriculum}/leaders', [\App\Http\Controllers\Educational\Structure\Curriculum\CurriculumLeaderController::class, 'store'])->name('curriculums.leaders.store');
    Route::delete('curriculums/leaders/{leader}', [\App\Http\Controllers\Educational\Structure\Curriculum\CurriculumLeaderController::class, 'destroy'])->name('curriculums.leaders.destroy');
    Route::put('curriculums/leaders/{leader}/toggle', [\App\Http\Controllers\Educational\Structure\Curriculum\CurriculumLeaderController::class, 'toggleStatus'])->name('curriculums.leaders.toggle');

    // Batch Enrollment
    Route::get('batch-enrollment', [\App\Http\Controllers\Educational\Student\Registration\Enrollment\BatchEnrollmentController::class, 'index'])->name('batch-enrollment.index');
    Route::get('batch-enrollment/eligible/{curriculum}', [\App\Http\Controllers\Educational\Student\Registration\Enrollment\BatchEnrollmentController::class, 'getEligibleStudents']);
    Route::post('batch-enrollment/store', [\App\Http\Controllers\Educational\Student\Registration\Enrollment\BatchEnrollmentController::class, 'storeEnrollment']);
});
