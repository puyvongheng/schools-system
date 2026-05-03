<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Applicants\AdminApplicantController;

Route::prefix('admin/applicants')->name('admin.applicants.')->group(function () {
    Route::get('/', [AdminApplicantController::class, 'index'])->name('index');
    Route::get('/export-pdf', [AdminApplicantController::class, 'pdf'])->name('pdf');
    Route::get('/{id}', [AdminApplicantController::class, 'show'])->name('show');
    Route::put('/{id}', [AdminApplicantController::class, 'update'])->name('update');
    Route::post('/{id}/status', [AdminApplicantController::class, 'updateStatus'])->name('update-status');
    Route::delete('/{id}', [AdminApplicantController::class, 'destroy'])->name('destroy');
});
