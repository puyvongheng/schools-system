<?php

use App\Http\Controllers\Teacher\TeacherPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/teacher-portal/dashboard', [TeacherPortalController::class, 'index'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.dashboard');

Route::get('/teacher-portal/students', [TeacherPortalController::class, 'students'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students');

Route::get('/teacher-portal/students/export', [TeacherPortalController::class, 'exportStudents'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students.export');

Route::get('/teacher-portal/students/score', [TeacherPortalController::class, 'scores'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students.score');

Route::post('/teacher-portal/students/score', [TeacherPortalController::class, 'storeScores'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students.score.store');

Route::get('/teacher-portal/students/score/export', [TeacherPortalController::class, 'exportScores'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students.score.export');

Route::get('/teacher-portal/students/attendance', [TeacherPortalController::class, 'attendance'])
    ->middleware(['role:Teacher|Admin|Super-Admin'])
    ->name('teachers.students.attendance');

Route::get('/myAttendance_teacher', [TeacherPortalController::class, 'myAttendance'])
    ->middleware(['auth', 'role:Teacher'])
    ->name('teacher.myAttendance');
