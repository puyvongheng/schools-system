<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\{StudyShiftController, TimeSlotController, TimetableController, RoomUsageController};
Route::get('educational/study-shifts-export-pdf', [StudyShiftController::class, 'pdf'])->name('study-shifts.pdf')->middleware('permission:academic.timetables.view');
Route::resource('study-shifts', StudyShiftController::class)->middleware('permission:academic.timetables.view');
Route::get('educational/timeslots-export-pdf', [TimeSlotController::class, 'pdf'])->name('timeslots.pdf')->middleware('permission:academic.timetables.view');
Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.timetables.view');
Route::get('/timetables/export/pdf', [TimetableController::class, 'pdf'])->name('timetables.pdf')->middleware('permission:academic.timetables.view');
Route::get('/timetables/export/excle', [TimetableController::class, 'excle'])->name('timetables.xls')->middleware('permission:academic.timetables.view');
Route::get('/timetables/export/csv', [TimetableController::class, 'csv'])->name('timetables.csv')->middleware('permission:academic.timetables.view');
Route::get('/timetables/export/zip', [TimetableController::class, 'downloadZip'])->name('timetables.zip')->middleware('permission:academic.timetables.view');

Route::get('/timetables/public', [TimetableController::class, 'publicIndex'])->name('timetables.public');
Route::post('/timetables/bulk-update', [TimetableController::class, 'bulkUpdate'])->name('timetables.bulk-update')->middleware('permission:academic.timetables.view');
Route::get('/timetables/room-usage', [RoomUsageController::class, 'index'])->name('timetables.room-usage')->middleware('permission:academic.timetables.view');
Route::get('/timetables/room-usage/pdf', [RoomUsageController::class, 'pdf'])->name('timetables.room-usage.pdf')->middleware('permission:academic.timetables.view');

Route::delete('/timetables/bulk-delete', [TimetableController::class, 'bulkDelete'])->name('timetables.bulk-delete')->middleware('permission:academic.timetables.view');



// CRUD
Route::resource('timetables', TimetableController::class)->only([
    'index',
    'store',
    'update',
    'destroy'
])->middleware('permission:academic.timetables.view');

