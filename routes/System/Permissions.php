<?php

use App\Http\Controllers\Permissions\PermissionController;
use App\Http\Controllers\Permissions\RoleController;
use App\Http\Controllers\Permissions\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('roles', RoleController::class)->except(['create', 'edit', 'show']);
    Route::resource('permissions', PermissionController::class)->except(['create', 'edit', 'show']);
    Route::resource('users', UserController::class)->except(['create', 'edit']);
    Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.updateRoles');
    Route::post('users/{user}/verify-email', [UserController::class, 'verifyEmail'])->name('users.verifyEmail');
    Route::delete('users/{user}/login-history', [UserController::class, 'clearLoginHistory'])->name('users.clearLoginHistory');
    Route::post('users/{user}/assign-profile', [UserController::class, 'assignProfile'])->name('users.assignProfile');
    Route::delete('activities/{activity}', [UserController::class, 'destroyActivity'])->name('activities.destroy');
    Route::get('system/activities', [\App\Http\Controllers\System\ActivityLogController::class, 'index'])->name('system.activities.index');
    Route::get('telegram-chats', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'index'])->name('telegram-chats.index');
    Route::post('telegram-chats', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'store'])->name('telegram-chats.store');
    Route::put('telegram-chats/{telegramChat}', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'update'])->name('telegram-chats.update');
    Route::delete('telegram-chats/{telegramChat}', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'destroy'])->name('telegram-chats.destroy');
    Route::post('telegram-chats/send-bulk', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'sendBulkMessage'])->name('telegram-chats.send-bulk');
    Route::post('telegram-chats/send-single', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'sendSingleMessage'])->name('telegram-chats.send-single');
    Route::get('telegram-chats/send-bulk/progress/{batchId}', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'getBulkProgress'])->name('telegram-chats.send-bulk-progress');
    Route::post('telegram-chats/send-bulk/cancel/{batchId}', [\App\Http\Controllers\Permissions\TelegramChatController::class, 'cancelBulkMessage'])->name('telegram-chats.send-bulk-cancel');
});
