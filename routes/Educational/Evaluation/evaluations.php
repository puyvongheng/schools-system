<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Evaluation\EvaluationController;

Route::prefix('evaluation')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [EvaluationController::class, 'index'])->name('evaluation.index');
});
