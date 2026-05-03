<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;
use App\Http\Controllers\Educational\Attendance\StudentAttendanceController;
use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;
use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])
    ->name('transcript.myTranscript');

Route::get('/myAttendance', [StudentPortalController::class, 'myAttendance'])
    ->name('student.myAttendance');

Route::get('/myTimetables', [StudentTimetableController::class, 'myTimetables'])
    ->name('student.myTimetables');

Route::get('/myPayment', [StudentPortalController::class, 'myPayment'])
    ->name('student.myPayment');
