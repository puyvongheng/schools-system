<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;
use App\Http\Controllers\Educational\Attendance\StudentAttendanceController;
use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;
use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::get('/myTranscript', [TranscriptController::class, 'apiMyTranscript'])
    ->name('api.transcript.myTranscript');

Route::get('/myAttendance', [StudentPortalController::class, 'apiMyAttendance'])
    ->name('api.student.myAttendance');

Route::get('/myTimetables', [StudentTimetableController::class, 'apiMyTimetables'])
    ->name('api.student.myTimetables');

Route::get('/timetable/pdf', [StudentTimetableController::class, 'apiDownloadPdf'])
    ->name('api.student.timetable.pdf');

Route::get('/myPayment', [StudentPortalController::class, 'apiMyPayment'])
    ->name('api.student.myPayment');



