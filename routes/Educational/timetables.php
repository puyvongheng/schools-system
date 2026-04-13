<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\{StudyShiftController, TimeSlotController, TimetableController};
Route::resource('study-shifts', StudyShiftController::class)->middleware('permission:view_timetables');
Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:view_timetables');
Route::get('/timetables/export/pdf', [TimetableController::class, 'pdf'])->name('timetables.pdf')->middleware('permission:view_timetables');
Route::get('/timetables/export/excle', [TimetableController::class, 'excle'])->name('timetables.xls')->middleware('permission:view_timetables');
Route::get('/timetables/export/csv', [TimetableController::class, 'csv'])->name('timetables.csv')->middleware('permission:view_timetables');

// CRUD
Route::resource('timetables', TimetableController::class)->only([
    'index',
    'store',
    'update',
    'destroy'
])->middleware('permission:view_timetables');

