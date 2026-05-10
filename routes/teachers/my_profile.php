<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Teacher\TeacherTimetableController;

Route::get('/myTimetables_teachers', [TeacherTimetableController::class, 'myTimetables'])
    ->name('teacher.myTimetables');

Route::get('/myAttendance_teacher', [\App\Http\Controllers\Teacher\TeacherPortalController::class, 'myAttendance'])
    ->middleware(['auth', 'role:Teacher'])
    ->name('teacher.myAttendance');






