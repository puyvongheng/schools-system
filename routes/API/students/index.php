<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;
use App\Http\Controllers\Educational\Attendance\StudentAttendanceController;
use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;
use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::get('/myTranscript', [TranscriptController::class, 'apiMyTranscript'])
    ->name('transcript.myTranscript');

Route::get('/myAttendance', [StudentPortalController::class, 'apiMyAttendance'])
    ->name('student.myAttendance');

Route::get('/myTimetables', [StudentTimetableController::class, 'apiMyTimetables'])
    ->name('student.myTimetables');

Route::get('/timetable/pdf', [StudentTimetableController::class, 'apiDownloadPdf'])
    ->name('student.timetable.pdf');

Route::get('/myPayment', [StudentPortalController::class, 'apiMyPayment'])
    ->name('student.myPayment');



