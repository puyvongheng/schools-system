<?php

use App\Http\Controllers\Educational\Timetable\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/rooms-export-pdf', [RoomController::class, 'pdf'])->name('rooms.pdf');
    Route::post('rooms/batch-destroy', [RoomController::class, 'batchDestroy'])->name('rooms.batch-destroy');
    Route::resource('rooms', RoomController::class);
});
