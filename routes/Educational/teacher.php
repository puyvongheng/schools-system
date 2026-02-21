<?php

use App\Http\Controllers\Educational\Teacher\{TeacherController,TeacherTeachingTimeController};
use App\Models\Educational\TimeSlot;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('/teachers/bulk-delete', [TeacherController::class, 'bulkDestroy']) ->name('teachers.bulk-delete')->middleware('permission:delete_teacher');

    Route::get('/teachers/{teacher}/subjects', [TeacherController::class, 'apiTeacherSubjects']);
    
    Route::post('/teachers/{teacher}/create-user', [TeacherController::class, 'createUserLogin']) ->name('teachers.create-user')->middleware('permission:create_teacher');

    Route::post('/teachers/{teacher}/assign-schedule', [TeacherController::class, 'assignSchedule']) ->name('teachers.assign-schedule')->middleware('permission:create_teacher');
    Route::post('/teachers/{id}/assign-subjects', [TeacherController::class, 'assignSubjects'])->name('teachers.assign-subjects')->middleware('permission:create_teacher');
    Route::resource('teachers', TeacherController::class)->middleware('permission:view_teacher');
    Route::get('/teachers/{teacher}/teaching-time', [TeacherTeachingTimeController::class, 'index'])->middleware('permission:view_teacher');
    Route::post('/teachers/teaching-time/toggle', [TeacherTeachingTimeController::class, 'toggle'])->name('teachers.teaching-time.toggle')->middleware('permission:create_teacher');
});


Route::middleware('auth:sanctum')->get('/time-slots', function () {
    return TimeSlot::with('shift:id,name_kh')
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