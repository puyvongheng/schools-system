<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Educational\timetable\{StudyShiftController,TimeSlotController,TimetableController};

Route::resource('study-shifts', StudyShiftController::class)->middleware('permission:view_timetables');



Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_timetables');

Route::get('/timetables/pdf', [TimetableController::class, 'Pdf'])->middleware('permission:view_timetables');

// CRUD
Route::resource('timetables', TimetableController::class)->only([
    'index',
    'store',
    'update',
    'destroy'
])->middleware('permission:view_timetables');

