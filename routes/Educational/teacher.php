<?php

use App\Http\Controllers\Educational\TeacherController;
use App\Http\Controllers\Educational\TeacherTeachingTimeController;
use App\Models\Educational\TimeSlot;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher Management Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    // 1. Bulk Delete (Must be before resource to avoid conflict with {id})
    Route::post('/teachers/bulk-delete', [TeacherController::class, 'bulkDestroy'])
        ->name('teachers.bulk-delete');

    // 2. Extra Teacher Actions
    Route::get('/teachers/{teacher}/subjects', [TeacherController::class, 'apiTeacherSubjects']);
    
    Route::post('/teachers/{teacher}/create-user', [TeacherController::class, 'createUserLogin'])
        ->name('teachers.create-user');

    Route::post('/teachers/{teacher}/assign-schedule', [TeacherController::class, 'assignSchedule'])
        ->name('teachers.assign-schedule');

    Route::post('/teachers/{id}/assign-subjects', [TeacherController::class, 'assignSubjects'])
        ->name('teachers.assign-subjects');

    // 3. Main Resource Route (Index, Store, Show, Update, Destroy)
    Route::resource('teachers', TeacherController::class);

    // 4. Teaching Time (Availability)
    Route::get('/teachers/{teacher}/teaching-time', [TeacherTeachingTimeController::class, 'index']);
    Route::post('/teachers/teaching-time/toggle', [TeacherTeachingTimeController::class, 'toggle'])
        ->name('teachers.teaching-time.toggle');
});

/*
|--------------------------------------------------------------------------
| API / Helper Routes
|--------------------------------------------------------------------------
*/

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