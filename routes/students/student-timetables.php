<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;

Route::get('/myTimetables', [StudentTimetableController::class, 'myTimetables'])
    ->name('student.myTimetables');
