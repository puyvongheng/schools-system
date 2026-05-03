<?php

use Illuminate\Support\Facades\Route;
// Auth Routes
Route::prefix('auth')->group(base_path('routes/API/auth.php'));
// Student Routes (Protected)
Route::middleware('auth:sanctum')->prefix('students')->group(base_path('routes/API/students/index.php'));
// Public PDF Routes (handles its own auth via token in query)
Route::get('students/timetable/pdf', [\App\Http\Controllers\Educational\Student\Portal\StudentTimetableController::class, 'apiDownloadPdf']);
Route::get('students/transcript/pdf', [\App\Http\Controllers\Educational\Score\TranscriptController::class, 'apiMyTranscriptPdf']);
Route::any('/telegram/webhook', [\App\Http\Controllers\Notifications\TelegramWebhookController::class, 'handleTelegramWebhook']);
// New Telegram routes for NotificationTestController
Route::prefix('test-telegram')->group(function () {
    Route::any('/webhook', [\App\Http\Controllers\Notifications\TelegramWebhookController::class, 'handleTelegramWebhook']);
    Route::get('/send', [\App\Http\Controllers\Notifications\NotificationTestController::class, 'sendExample']);
    Route::get('/edit', [\App\Http\Controllers\Notifications\NotificationTestController::class, 'editExample']);
    Route::get('/delete', [\App\Http\Controllers\Notifications\NotificationTestController::class, 'deleteExample']);
    Route::get('/realtime', [\App\Http\Controllers\Notifications\NotificationTestController::class, 'send']);
});

Route::get('/payment-methods', function () {
    return \App\Models\Payment\PaymentMethod::where('status', true)->get();
});

use App\Http\Controllers\Finance\PaymentMethodController;

Route::get('paymentmethods', [
    PaymentMethodController::class,
    'index'
]);
use App\Http\Controllers\Notifications\NotificationController;
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::post('/notifications/settings', [NotificationController::class, 'updateSettings']);
    // CMS API
    Route::prefix('cms')->group(function () {
        Route::delete('/posts/{id}', [\App\Http\Controllers\cms\CmsPostController::class, 'destroy']);
        Route::delete('/categories/{id}', [\App\Http\Controllers\cms\CmsCategoryController::class, 'destroy']);
        Route::delete('/tags/{id}', [\App\Http\Controllers\cms\CmsTagController::class, 'destroy']);
        // Social
        Route::post('/posts/{id}/like', [\App\Http\Controllers\cms\CmsPublicController::class, 'toggleLike']);
        Route::post('/posts/{id}/comment', [\App\Http\Controllers\cms\CmsPublicController::class, 'storeComment']);

        // Management
        Route::delete('/posts/featured-image', [\App\Http\Controllers\cms\CmsPostController::class, 'removeFeaturedImage']);
        Route::delete('/posts/images/{id}', [\App\Http\Controllers\cms\CmsPostController::class, 'deleteImage']);
    });
    // Profile & Security API
    Route::prefix('profile')->group(function () {
        Route::get('/security', [\App\Http\Controllers\UserInformation\ProfileController::class, 'apiSecurity']);
        Route::post('/2fa/toggle', [\App\Http\Controllers\UserInformation\ProfileController::class, 'apiToggleTwoFactor']);
        Route::get('/telegram', [\App\Http\Controllers\UserInformation\ProfileController::class, 'apiTelegramStatus']);
    });
});