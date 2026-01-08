<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\ProfileController;


Route::get('/profile', [ProfileController::class, 'Profile'])->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

Route::prefix('profile')->group(function () {
    // --- Render Pages ---
    Route::get('/user/page', function () {
    return Inertia::render('Profile/Edit');})->name('profile.dashboard');
});
Route::get('profile/show', [ProfileController::class, 'show']);

Route::post('updateProfile', [ProfileController::class, 'updateProfile'])->name('profile.update');


Route::get('/user-information/{id}', [ProfileController::class, 'showById']);
