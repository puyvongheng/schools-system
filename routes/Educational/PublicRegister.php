<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Educational\Admin\AdminApplicantController;
use App\Http\Controllers\Educational\PublicRegister\ApplicantRegisterController;
Route::get('/public-register', [ApplicantRegisterController::class, 'index'])->name('register.index');
Route::post('/public-register/save', [ApplicantRegisterController::class, 'save'])->name('register.save');
Route::middleware(['auth', 'verified' /* Add 'admin' middleware here */])->prefix('admin/applicants')->name('admin.applicants.')->group(function () {
    Route::get('/', [AdminApplicantController::class, 'index'])->name('index');
    Route::get('/{id}', [AdminApplicantController::class, 'show'])->name('show');
    Route::post('/{id}/status', [AdminApplicantController::class, 'updateStatus'])->name('update-status');
    Route::delete('/{id}', [AdminApplicantController::class, 'destroy'])->name('destroy');
});

Route::get(
    '/applicants/{applicant}/registration-form/pdf',
    [ApplicantRegisterController::class, 'downloadRegistrationPdf']
)->name('applicants.registration.pdf');
