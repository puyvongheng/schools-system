<?php

use App\Http\Controllers\Educational\timetable\TimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/timetables/public', [TimetableController::class, 'publicIndex'])->name('timetables.public');

Route::middleware('permission:timetables.timetables.view')->group(function () {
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
        'destroy',
    ]);
});
