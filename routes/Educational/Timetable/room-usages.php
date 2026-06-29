<?php

use App\Http\Controllers\Educational\timetable\RoomUsageController;
use Illuminate\Support\Facades\Route;

Route::middleware('permission:timetables.timetables.view')->group(function () {
    Route::get('/timetables/room-usage', [RoomUsageController::class, 'index'])->name('timetables.room-usage');
    Route::get('/timetables/room-usage/pdf', [RoomUsageController::class, 'pdf'])->name('timetables.room-usage.pdf');
});
