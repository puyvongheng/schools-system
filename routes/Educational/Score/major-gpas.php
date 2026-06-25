<?php

use App\Http\Controllers\Educational\Score\MajorGpaController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational')->name('educational.')->middleware(['auth', 'can:scores.scores.view'])->group(function () {
    Route::get('/scores/major-gpa', [MajorGpaController::class, 'index'])->name('scores.major-gpa.index');
    Route::get('/scores/major-gpa/pdf', [MajorGpaController::class, 'pdf'])->name('scores.major-gpa.pdf');
});
