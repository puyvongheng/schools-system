<?php

use App\Http\Controllers\Educational\Scholarship\ScholarshipController;
use App\Http\Controllers\Educational\Scholarship\StudentScholarshipController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational/scholarships')->name('educational.scholarships.')->middleware(['auth', 'can:academic.scholarships.view'])->group(function () {
    // Master data
    Route::get('settings/export-pdf', [ScholarshipController::class, 'pdf'])->name('settings.pdf');
    Route::resource('settings', ScholarshipController::class)->only(['index', 'store', 'update', 'destroy'])->parameters([
        'settings' => 'scholarship'
    ]);

    // Candidates (Pre-registered students)
    Route::get('candidates/export-pdf', [\App\Http\Controllers\Educational\Scholarship\ScholarshipCandidateController::class, 'exportPdf'])->name('candidates.pdf');
    Route::resource('candidates', \App\Http\Controllers\Educational\Scholarship\ScholarshipCandidateController::class);

    // Claims & Verification
    Route::get('claims/export-pdf', [StudentScholarshipController::class, 'exportPdf'])->name('claims.pdf');
    Route::resource('claims', StudentScholarshipController::class)->only(['index', 'store', 'destroy']);
    Route::post('/claims/{studentScholarship}/verify', [StudentScholarshipController::class, 'verify'])->name('verify');
});
