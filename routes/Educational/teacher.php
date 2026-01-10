<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
//  for teacher 
Route::get('/teachers/{teacher}/subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'apiTeacherSubjects']);
Route::resource('teachers', \App\Http\Controllers\Educational\TeacherController::class);
Route::post('/teachers/{id}/assign-subjects', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSubjects'])->name('teachers.assign-subjects');
Route::post('/teachers/{teacher}/assign-schedule', [\App\Http\Controllers\Educational\TeacherController::class, 'assignSchedule'])->name('teachers.assign-schedule');
Route::post('/teachers/{teacher}/create-user', [\App\Http\Controllers\Educational\TeacherController::class, 'createUserLogin'])->name('teachers.create-user');
