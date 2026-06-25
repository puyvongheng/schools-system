<?php

use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;
use Illuminate\Support\Facades\Route;

Route::get('/myTimetables', [StudentTimetableController::class, 'myTimetables'])
    ->name('student.myTimetables');
