<?php
use App\Http\Controllers\Notifications\{NotificationController,NotificationTestController};
Route::get('/test-notification', [NotificationTestController::class, 'send']);

Route::middleware('auth')->group(function () {
    Route::get('/notifications/{id}', [NotificationController::class, 'show']); // modal detail API
    Route::get('/notifications', [NotificationController::class, 'pageIndex'])->name('notifications.index');
});

