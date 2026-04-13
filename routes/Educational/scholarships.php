<?php

use App\Http\Controllers\Educational\ScholarshipController;
use App\Http\Controllers\Educational\StudentScholarshipController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational/scholarships')->name('educational.scholarships.')->middleware(['auth', 'role:Admin|Accountant'])->group(function () {
    // Master data
    Route::resource('settings', ScholarshipController::class)->only(['index', 'store', 'update', 'destroy']);
    
    // Claims & Verification
    Route::resource('claims', StudentScholarshipController::class)->only(['index', 'store', 'destroy']);
    Route::post('/claims/{studentScholarship}/verify', [StudentScholarshipController::class, 'verify'])->name('verify');
});
