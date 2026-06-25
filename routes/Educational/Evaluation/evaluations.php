<?php

use App\Http\Controllers\Educational\Evaluation\EvaluationController;
use Illuminate\Support\Facades\Route;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [EvaluationController::class, 'index'])->name('evaluation.index');
});
