<?php

use App\Http\Controllers\Student\StudentLeaderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:Student'])->group(function () {
    Route::get('/student/leader', [StudentLeaderController::class, 'index'])->name('student.leader');
    Route::get('/student/leader/score', [StudentLeaderController::class, 'scores'])->name('student.leader.scores');
    Route::get('/student/leader/Timetables', [StudentLeaderController::class, 'timetables'])->name('student.leader.timetables');
    Route::get('/student/leader/teacher/attendance', [StudentLeaderController::class, 'teacherAttendance'])->name('student.leader.teacher_attendance');
    Route::post('/student/leader/teacher/attendance', [StudentLeaderController::class, 'storeTeacherAttendance'])->name('student.leader.teacher_attendance.store');
    Route::get('/student/leader/student/attendance', [StudentLeaderController::class, 'studentAttendance'])->name('student.leader.student_attendance');
    Route::get('/student/leader/student', [StudentLeaderController::class, 'students'])->name('student.leader.students');
});
