<?php

use App\Http\Controllers\Educational\TeacherController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
//  for teacher 
Route::get('/teachers/{teacher}/subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'apiTeacherSubjects']);
Route::resource('teachers', \App\Http\Controllers\Educational\TeacherController::class);
// Route::post('/teachers/{id}/assign-subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSubjects'])->name('teachers.assign-subjects');
Route::post('/teachers/{teacher}/assign-schedule', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSchedule'])->name('teachers.assign-schedule');
Route::post('/teachers/{teacher}/create-user', [\App\Http\Controllers\Educational\TeacherController::class, 'createUserLogin'])->name('teachers.create-user');

Route::post(
    '/teachers/{id}/assign-subjects',
    [TeacherController::class, 'assignSubjects']
)->name('teachers.assign-subjects');


use App\Http\Controllers\Educational\TeacherTeachingTimeController;
use App\Models\Educational\TimeSlot;

Route::middleware(['auth'])->group(function () {

    Route::get(
        '/teachers/{teacher}/teaching-time',
        [TeacherTeachingTimeController::class, 'index']
    );

    Route::post(
        '/teachers/teaching-time/toggle',
        [TeacherTeachingTimeController::class, 'toggle']
    )->name('teachers.teaching-time.toggle');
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