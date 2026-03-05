<?php
use Illuminate\Support\Facades\Route;
Route::post('/telegram/webhook', [App\Http\Controllers\TelegramWebhookController::class, 'handle']);
Route::get('/payment-methods', function () {
    return \App\Models\PaymentMethod::cachedActive();
});

use App\Http\Controllers\Notifications\NotificationController;
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    // CMS API
    Route::prefix('cms')->group(function () {
        Route::delete('/posts/{id}', [\App\Http\Controllers\cms\CmsPostController::class, 'destroy']);
        Route::delete('/categories/{id}', [\App\Http\Controllers\cms\CmsCategoryController::class, 'destroy']);
        Route::delete('/tags/{id}', [\App\Http\Controllers\cms\CmsTagController::class, 'destroy']);
        // Social
        Route::post('/posts/{id}/like', [\App\Http\Controllers\cms\CmsPublicController::class, 'toggleLike']);
        Route::post('/posts/{id}/comment', [\App\Http\Controllers\cms\CmsPublicController::class, 'storeComment']);

        // Management
        Route::delete('/posts/{id}/featured-image', [\App\Http\Controllers\cms\CmsPostController::class, 'removeFeaturedImage']);
        Route::delete('/posts/images/{id}', [\App\Http\Controllers\cms\CmsPostController::class, 'deleteImage']);
    });
});