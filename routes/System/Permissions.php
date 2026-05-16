<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Permissions\{RoleController,PermissionController,UserController};
Route::middleware(['auth', 'verified', 'role:Admin'])->group(function () {
    Route::resource('roles', RoleController::class)->except(['create', 'edit', 'show']);
    Route::resource('permissions', PermissionController::class)->except(['create', 'edit', 'show']);
    Route::resource('users', UserController::class)->except(['create', 'edit']);
    Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.updateRoles');
    Route::post('users/{user}/verify-email', [UserController::class, 'verifyEmail'])->name('users.verifyEmail');
    Route::delete('users/{user}/login-history', [UserController::class, 'clearLoginHistory'])->name('users.clearLoginHistory');
    Route::delete('activities/{activity}', [UserController::class, 'destroyActivity'])->name('activities.destroy');
    Route::get('system/activities', [\App\Http\Controllers\System\ActivityLogController::class, 'index'])->name('system.activities.index');
});



