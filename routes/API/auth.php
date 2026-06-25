<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * IMPORTANT FOR NEXT.JS FRONTEND:
 * Do NOT change 'apiLogin' to 'create'.
 * Do NOT change 'apiLogout' to 'destroy'.
 * The Next.js app requires JSON responses with tokens.
 */
Route::post('/login', [AuthenticatedSessionController::class, 'apiLogin']);
Route::post('/register', [RegisteredUserController::class, 'apiRegister']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::get('/status', [AuthenticatedSessionController::class, 'status']);
    Route::post('/logout', [AuthenticatedSessionController::class, 'apiLogout']);
});
