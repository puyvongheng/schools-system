<?php

use App\Http\Controllers\Educational\timetable\StudyShiftController;
use Illuminate\Support\Facades\Route;

Route::get('educational/study-shifts-export-pdf', [StudyShiftController::class, 'pdf'])->name('study-shifts.pdf');
Route::resource('study-shifts', StudyShiftController::class);
