<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Applicants\Public\ApplicantRegisterController;

Route::get('/public-register', [ApplicantRegisterController::class, 'index'])->name('register.index');
Route::post('/public-register/save', [ApplicantRegisterController::class, 'save'])->name('register.save');
Route::post('/public-register/telegram-login', [ApplicantRegisterController::class, 'telegramLogin']);

Route::get(
    '/applicants/{applicant}/registration-form/pdf',
    [ApplicantRegisterController::class, 'downloadRegistrationPdf']
)->name('applicants.registration.pdf');
