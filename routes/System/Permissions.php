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
});
