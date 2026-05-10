<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Room\RoomController;

Route::middleware(['auth'])->group(function () {
    Route::get('/rooms-export-pdf', [RoomController::class, 'pdf'])->name('rooms.pdf')->middleware('permission:view_rooms');
    Route::post('rooms/batch-destroy', [RoomController::class, 'batchDestroy'])->name('rooms.batch-destroy')->middleware('permission:view_rooms');
    Route::resource('rooms', RoomController::class)->middleware('permission:view_rooms');
});
