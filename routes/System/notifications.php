<?php




//  for testing 

use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Notifications\NotificationTestController;
Route::middleware('auth')->group(function () {
    Route::get('/notifications/{id}', [NotificationController::class, 'show']); // modal detail API
    Route::get('/notifications', [NotificationController::class, 'pageIndex'])->name('notifications.index');
});
Route::get('/test-notification', [NotificationTestController::class, 'send']);

