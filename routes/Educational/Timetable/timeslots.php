<?php

use App\Http\Controllers\Educational\timetable\TimeSlotController;
use Illuminate\Support\Facades\Route;

Route::get('educational/timeslots-export-pdf', [TimeSlotController::class, 'pdf'])->name('timeslots.pdf')->middleware('permission:timetables.timetables.view');
Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:timetables.timetables.view');
