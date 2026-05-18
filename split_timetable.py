import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\Educational\Timetable"

files = {
    'study-shifts.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\StudyShiftController;

Route::get('educational/study-shifts-export-pdf', [StudyShiftController::class, 'pdf'])->name('study-shifts.pdf')->middleware('permission:academic.timetables.view');
Route::resource('study-shifts', StudyShiftController::class)->middleware('permission:academic.timetables.view');
''',

    'timeslots.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\TimeSlotController;

Route::get('educational/timeslots-export-pdf', [TimeSlotController::class, 'pdf'])->name('timeslots.pdf')->middleware('permission:academic.timetables.view');
Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.timetables.view');
''',

    'timetables.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\TimetableController;

Route::get('/timetables/public', [TimetableController::class, 'publicIndex'])->name('timetables.public');

Route::middleware('permission:academic.timetables.view')->group(function () {
    Route::get('/timetables/export/pdf', [TimetableController::class, 'pdf'])->name('timetables.pdf');
    Route::get('/timetables/export/excle', [TimetableController::class, 'excle'])->name('timetables.xls');
    Route::get('/timetables/export/csv', [TimetableController::class, 'csv'])->name('timetables.csv');
    Route::get('/timetables/export/zip', [TimetableController::class, 'downloadZip'])->name('timetables.zip');
    Route::post('/timetables/bulk-update', [TimetableController::class, 'bulkUpdate'])->name('timetables.bulk-update');
    Route::delete('/timetables/bulk-delete', [TimetableController::class, 'bulkDelete'])->name('timetables.bulk-delete');
    
    Route::resource('timetables', TimetableController::class)->only([
        'index',
        'store',
        'update',
        'destroy'
    ]);
});
''',

    'room-usages.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\RoomUsageController;

Route::middleware('permission:academic.timetables.view')->group(function () {
    Route::get('/timetables/room-usage', [RoomUsageController::class, 'index'])->name('timetables.room-usage');
    Route::get('/timetables/room-usage/pdf', [RoomUsageController::class, 'pdf'])->name('timetables.room-usage.pdf');
});
'''
}

for filename, content in files.items():
    filepath = os.path.join(base_dir, filename)
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Created/Updated {filename}")
