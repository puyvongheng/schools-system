<?php

use App\Http\Controllers\UserInformation\ProfileController as p;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [p::class, 'Profile'])->name('profile.edit');
    Route::get('/profile/security', [p::class, 'Security'])->name('profile.security');
    Route::get('/profile/sessions', [p::class, 'Sessions'])->name('profile.sessions');
    Route::get('/profile/danger', [p::class, 'DangerZone'])->name('profile.danger');
    Route::get('/profile/telegram', [p::class, 'Telegram'])->name('profile.telegram');
    Route::post('/profile/telegram/test', [p::class, 'testTelegram'])->name('profile.telegram.test');
    Route::patch('/profile', [p::class, 'update'])->name('profile.update');
    Route::delete('/profile', [p::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/toggle-2fa', [p::class, 'toggleTwoFactor'])->name('profile.2fa.toggle');
    Route::post('/profile/avatar', [p::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::get('/profile/notifications', [p::class, 'Notifications'])->name('profile.notifications');
    Route::patch('/profile/notifications', [p::class, 'updateNotifications'])->name('profile.notifications.update');
});
Route::get('profile/show', [p::class, 'show']);
Route::post('updateProfile', [p::class, 'updateProfile'])->name('profile.updateProfile');
Route::get('/user-information/{id}', [p::class, 'showById']);
