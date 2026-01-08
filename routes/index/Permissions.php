<?php
use App\Http\Controllers\Permissions\RoleController;
use Illuminate\Support\Facades\Route;
//permissions
Route::get('/permissions', [RoleController::class, 'page_permissions'])->name('permissions.index');
Route::get('api/permissions', [RoleController::class, 'permissions']);
// API route to create a new permission
Route::post('/api/permissions', [RoleController::class, 'storePermission']);
// Update a permission
Route::put('/api/permissions/{id}', [RoleController::class, 'updatePermission']);

//roles
Route::get('/roles', [RoleController::class, 'page_index'])->name('roles.page');
Route::Resource('api/roles', RoleController::class);

//users
use App\Http\Controllers\Permissions\UserController;
Route::get('/users', [UserController::class, 'page_index'])->name('users.index'); // list users
Route::get('/users/{id}/roles', [UserController::class, 'edit_roles_page'])->name('users.roles.edit'); // set roles
// API
Route::get('/api/users', [UserController::class, 'index']); // list users
Route::get('/api/users/roles', [UserController::class, 'roles']); // list all roles
Route::post('/api/users/{id}/roles', [UserController::class, 'updateRoles']); // update user roles
Route::post('/api/users', [UserController::class, 'store']); // create new user

Route::get('/api/me/permissions', [UserController::class, 'myPermissions']);



