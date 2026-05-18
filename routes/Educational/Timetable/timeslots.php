<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\TimeSlotController;

Route::get('educational/timeslots-export-pdf', [TimeSlotController::class, 'pdf'])->name('timeslots.pdf')->middleware('permission:academic.timetables.view');
Route::resource('timeslots', TimeSlotController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('permission:academic.timetables.view');
