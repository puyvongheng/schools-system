<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Permissions\{RoleController,PermissionController,UserController};
Route::middleware(['auth', 'verified', 'role:Admin'])->group(function () {
    Route::resource('roles', RoleController::class)->except(['create', 'edit', 'show']);
    Route::resource('permissions', PermissionController::class)->except(['create', 'edit', 'show']);
    Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);
    Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.updateRoles');
});



