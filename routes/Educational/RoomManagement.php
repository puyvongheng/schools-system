<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\RoomManagement\RoomController;

Route::middleware(['auth'])->group(function () {
    Route::resource('rooms', RoomController::class)->middleware('permission:view_rooms');
});
