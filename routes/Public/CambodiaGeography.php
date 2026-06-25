<?php

use App\Http\Controllers\System\CambodiaGeographyController;
use Illuminate\Support\Facades\Route;

Route::prefix('geo')->group(function () {
    Route::get('/provinces', [CambodiaGeographyController::class, 'provinces']);
    Route::get('/districts/{province_code}', [CambodiaGeographyController::class, 'districts']);
    Route::get('/communes/{district_code}', [CambodiaGeographyController::class, 'communes']);
    Route::get('/villages/{commune_code}', [CambodiaGeographyController::class, 'villages']);
});
