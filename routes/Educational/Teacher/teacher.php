<?php
use App\Models\Educational\Timetable\{StudyShift, TimeSlot};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Teacher\{TeacherController, TeacherTeachingTimeController, TeacherSubjectController, TeacherUserController};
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
    Route::get('/teachers/subject', [TeacherController::class, 'subjectIndex'])->name('teachers.subject.index');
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
