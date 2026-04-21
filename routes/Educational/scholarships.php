<?php

use App\Http\Controllers\Educational\Scholarship\ScholarshipController;
use App\Http\Controllers\Educational\Scholarship\StudentScholarshipController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational/scholarships')->name('educational.scholarships.')->middleware(['auth', 'can:view_scholarships'])->group(function () {
    // Master data
    Route::resource('settings', ScholarshipController::class)->only(['index', 'store', 'update', 'destroy'])->parameters([
        'settings' => 'scholarship'
    ]);

    // Candidates (Pre-registered students)
    Route::resource('candidates', \App\Http\Controllers\Educational\Scholarship\ScholarshipCandidateController::class);

    // Claims & Verification
    Route::resource('claims', StudentScholarshipController::class)->only(['index', 'store', 'destroy']);
    Route::post('/claims/{studentScholarship}/verify', [StudentScholarshipController::class, 'verify'])->name('verify');
});
