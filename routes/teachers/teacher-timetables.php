<?php

use App\Http\Controllers\Educational\Teacher\TeacherTimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/myTimetables_teachers', [TeacherTimetableController::class, 'myTimetables'])->name('teacher.myTimetables');
