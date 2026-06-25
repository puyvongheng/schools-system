<?php

use App\Http\Controllers\System\UserDemographicController;
use Illuminate\Support\Facades\Route;

Route::get('/system/demographics', [UserDemographicController::class, 'index'])->name('system.demographics.index');
Route::get('/system/demographics/map', [UserDemographicController::class, 'map'])->name('system.demographics.map');
