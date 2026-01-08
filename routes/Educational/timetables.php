<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::resource('study-shifts', \App\Http\Controllers\Educational\timetable\StudyShiftController::class);
Route::resource('timeslots', \App\Http\Controllers\Educational\timetable\TimeSlotController::class)->only(['index', 'store', 'update', 'destroy']);



Route::get('/timetables/pdf', [\App\Http\Controllers\Educational\timetable\TimetableController::class, 'Pdf']);

// CRUD
Route::resource('timetables', \App\Http\Controllers\Educational\timetable\TimetableController::class)->only([
    'index',
    'store',
    'update',
    'destroy'
]);



Route::get(
    '/educational-score',
    fn() =>
    Inertia::render('Educational/Score/Index')
);
