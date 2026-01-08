<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\ApiAuthController;

// ✅ Public routes
Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);

// ✅ Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [ApiAuthController::class, 'me']);
    Route::post('/logout', [ApiAuthController::class, 'logout']);
});




use Illuminate\Http\Request;




use App\Http\Controllers\TelegramWebhookController;
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);
Route::get('/payment-methods', function () {
    return \App\Models\PaymentMethod::orderBy('id', 'desc')->get();
});






use App\Http\Controllers\Notifications\NotificationController;
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
});