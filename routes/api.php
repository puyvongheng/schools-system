<?php

use Illuminate\Support\Facades\Route;

// Auth Routes
Route::prefix('auth')->group(base_path('routes/API/auth.php'));
// Student Routes (Protected)
Route::middleware('auth:sanctum')->prefix('students')->group(base_path('routes/API/students/index.php'));
// Public PDF Routes (handles its own auth via token in query)
Route::get('students/timetable/pdf', [\App\Http\Controllers\Educational\Student\Portal\StudentTimetableController::class, 'apiDownloadPdf']);
Route::get('students/transcript/pdf', [\App\Http\Controllers\Educational\Score\TranscriptController::class, 'apiMyTranscriptPdf']);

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

        // Management
        Route::delete('/posts/{id}/featured-image', [\App\Http\Controllers\cms\CmsPostController::class, 'removeFeaturedImage']);
        Route::delete('/posts/images/{id}', [\App\Http\Controllers\cms\CmsPostController::class, 'deleteImage']);
    });
    // Profile & Security API
    Route::prefix('profile')->group(function () {
        Route::get('/security', [\App\Http\Controllers\UserInformation\ProfileController::class, 'apiSecurity']);
        Route::post('/2fa/toggle', [\App\Http\Controllers\UserInformation\ProfileController::class, 'apiToggleTwoFactor']);
    });
});
