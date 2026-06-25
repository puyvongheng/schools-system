<?php

use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/myAttendance', [StudentPortalController::class, 'myAttendance'])
    ->name('student.myAttendance');

