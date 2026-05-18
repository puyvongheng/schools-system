<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\MajorGpaController;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:academic.scores.view'])->group(function () {
    Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');
    Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');
});
