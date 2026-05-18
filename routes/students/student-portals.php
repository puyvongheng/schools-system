<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::get('/myAttendance', [StudentPortalController::class, 'myAttendance'])
    ->name('student.myAttendance');

Route::get('/myPayment', [StudentPortalController::class, 'myPayment'])
    ->name('student.myPayment');
