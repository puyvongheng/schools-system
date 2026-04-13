<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserInformation\ProfileController as p;
Route::middleware('auth')->group(function () {
    Route::get('/profile', [p::class, 'Profile'])->name('profile.edit');
    Route::get('/profile/security', [p::class, 'Security'])->name('profile.security');
    Route::get('/profile/telegram', [p::class, 'Telegram'])->name('profile.telegram');
    Route::patch('/profile', [p::class, 'update'])->name('profile.update');
    Route::delete('/profile', [p::class, 'destroy'])->name('profile.destroy');
});
Route::get('profile/show', [p::class, 'show']);
Route::post('updateProfile', [p::class, 'updateProfile'])->name('profile.update');
Route::get('/user-information/{id}', [p::class, 'showById']);
