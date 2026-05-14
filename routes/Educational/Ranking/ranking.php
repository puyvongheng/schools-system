<?php

use App\Http\Controllers\Educational\Ranking\RankingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/educational/ranking/students', [RankingController::class, 'topStudents'])->name('educational.ranking.students');
    Route::get('/educational/ranking/students/export', [RankingController::class, 'exportStudents'])->name('educational.ranking.students.export');
    Route::get('/educational/ranking/teachers', [RankingController::class, 'topTeachers'])->name('educational.ranking.teachers');
});
