<?php
use App\Http\Controllers\Notifications\{NotificationController, NotificationTestController};

Route::middleware('auth')->group(function () {
    Route::get('/notifications/data', [NotificationController::class, 'index']); 
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
    Route::post('/notifications/settings', [NotificationController::class, 'updateSettings']);
    
    Route::get('/notifications/{id}', [NotificationController::class, 'show']); // modal detail API
    Route::get('/notifications', [NotificationController::class, 'pageIndex'])->name('notifications.index');
});

