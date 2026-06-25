<?php

use App\Http\Controllers\Educational\Evaluation\EvaluationDashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [EvaluationDashboardController::class, 'dashboard'])->name('evaluation.dashboard');
    Route::get('/analytics', [EvaluationDashboardController::class, 'analytics'])->name('evaluation.analytics');
});
