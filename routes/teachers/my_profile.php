<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Teacher\TeacherTimetableController;

Route::get('/myTimetables_teachers', [TeacherTimetableController::class, 'myTimetables'])
    ->name('teacher.myTimetables');






