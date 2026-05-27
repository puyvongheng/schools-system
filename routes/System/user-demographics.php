<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\UserDemographicController;

Route::get('/system/demographics', [UserDemographicController::class, 'index'])->name('system.demographics.index');
Route::get('/system/demographics/map', [UserDemographicController::class, 'map'])->name('system.demographics.map');
