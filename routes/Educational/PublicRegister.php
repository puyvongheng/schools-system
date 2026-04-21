<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\PublicRegister\{AdminApplicantController,ApplicantRegisterController};
Route::get('/public-register', [ApplicantRegisterController::class, 'index'])->name('register.index');
Route::post('/public-register/save', [ApplicantRegisterController::class, 'save'])->name('register.save');
Route::post('/public-register/telegram-login', [ApplicantRegisterController::class, 'telegramLogin']);
Route::middleware(['auth', 'verified' /* Add 'admin' middleware here */])->prefix('admin/applicants')->name('admin.applicants.')->group(function () {
    Route::get('/', [AdminApplicantController::class, 'index'])->name('index');
    Route::get('/{id}', [AdminApplicantController::class, 'show'])->name('show');
    Route::put('/{id}', [AdminApplicantController::class, 'update'])->name('update');
    Route::post('/{id}/status', [AdminApplicantController::class, 'updateStatus'])->name('update-status');
    Route::delete('/{id}', [AdminApplicantController::class, 'destroy'])->name('destroy');
});

Route::get(
    '/applicants/{applicant}/registration-form/pdf',
    [ApplicantRegisterController::class, 'downloadRegistrationPdf']
)->name('applicants.registration.pdf');
