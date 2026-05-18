<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\timetable\StudyShiftController;

Route::get('educational/study-shifts-export-pdf', [StudyShiftController::class, 'pdf'])->name('study-shifts.pdf')->middleware('permission:academic.timetables.view');
Route::resource('study-shifts', StudyShiftController::class)->middleware('permission:academic.timetables.view');
