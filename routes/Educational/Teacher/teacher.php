<?php

use App\Http\Controllers\Educational\Teacher\TeacherController;
use App\Http\Controllers\Educational\Teacher\TeacherSubjectController;
use App\Http\Controllers\Educational\Teacher\TeacherTeachingTimeController;
use App\Http\Controllers\Educational\Teacher\TeacherUserController;
use App\Models\Educational\Timetable\TimeSlot;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('/teachers/bulk-delete', [TeacherController::class, 'bulkDestroy'])->name('teachers.bulk-delete')->middleware('permission:academic.teachers.delete');
    Route::get('/teachers-subjects-list/{teacher}', [TeacherSubjectController::class, 'index']);
    Route::get('/teachers-teaching-classes/{teacher}', [TeacherSubjectController::class, 'teachingClasses']);
    Route::post('/teachers-subjects-assign/{teacher}', [TeacherSubjectController::class, 'store'])->name('teachers.assign-subjects-api')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/{teacher}/create-user', [TeacherUserController::class, 'createUserLogin'])->name('teachers.create-user')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/{teacher}/assign-schedule', [TeacherController::class, 'assignSchedule'])->name('teachers.assign-schedule')->middleware('permission:academic.teachers.create');
    Route::get('/teachers/export/pdf', [TeacherController::class, 'pdf'])->name('teachers.pdf');
    Route::get('/teachers/export/excle', [TeacherController::class, 'excle'])->name('teachers.xls');
    Route::get('/teachers/export/csv', [TeacherController::class, 'csv'])->name('teachers.csv');
    Route::get('/teachers/export-template', [TeacherController::class, 'exportTemplate'])->name('teachers.export.template')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/import', [TeacherController::class, 'importExcel'])->name('teachers.import')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/import-preview', [TeacherController::class, 'importPreview'])->name('teachers.import-preview')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/import-check', [TeacherController::class, 'importCheck'])->name('teachers.import-check')->middleware('permission:academic.teachers.create');
    Route::post('/teachers/import-final', [TeacherController::class, 'importFinal'])->name('teachers.import-final')->middleware('permission:academic.teachers.create');
    Route::get('/teachers/subject', [TeacherController::class, 'subjectIndex'])->name('teachers.subject.index');
    Route::post('/teachers/{id}/update-position', [TeacherController::class, 'updatePosition'])->name('teachers.update-position')->middleware('permission:academic.teachers.edit');
    Route::post('/teachers/{id}/update-faculty', [TeacherController::class, 'updateFaculty'])->name('teachers.update-faculty')->middleware('permission:academic.teachers.edit');
    Route::post('/teachers/{id}/update-department', [TeacherController::class, 'updateDepartment'])->name('teachers.update-department')->middleware('permission:academic.teachers.edit');
    Route::get('/teachers/TeacherTeachingTime', [TeacherController::class, 'teachingTimeIndex'])->name('teachers.teaching-time.index');
    Route::resource('teachers', TeacherController::class)->middleware('permission:academic.teachers.view');
    Route::get('/teachers/{teacher}/teaching-time', [TeacherTeachingTimeController::class, 'index'])->middleware('permission:academic.teachers.view');
    Route::post('/teachers/teaching-time/toggle', [TeacherTeachingTimeController::class, 'toggle'])->name('teachers.teaching-time.toggle')->middleware('permission:academic.teachers.create');
});
Route::middleware('auth:sanctum')->get('/time-slots', function () {
    return TimeSlot::with('shift:id,name')
        ->select(
            'id',
            'session_day',
            'session_time_start',
            'session_time_end',
            'shift_id'
        )
        ->orderBy('session_time_start')
        ->get();
});
