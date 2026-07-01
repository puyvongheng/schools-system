<?php

use App\Http\Controllers\Educational\Teacher\Timetable\TeacherTimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/myTimetables_teachers', [TeacherTimetableController::class, 'myTimetables'])->name('teacher.myTimetables');
