<?php

use App\Http\Controllers\Educational\Events\EventController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin/events')->group(function () {
    Route::get('/', [EventController::class, 'index'])->name('events.index');
    Route::post('/', [EventController::class, 'store'])->name('events.store');
    Route::get('/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/{event}/export', [EventController::class, 'export'])->name('events.export');
    Route::post('/{event}/update', [EventController::class, 'update'])->name('events.update');
    Route::post('/bulk-update-participants', [EventController::class, 'bulkUpdate'])->name('events.participants.bulk-update');
    Route::delete('/{event}', [EventController::class, 'destroy'])->name('events.destroy');
});

// Public QR Scan & Registration
Route::prefix('events')->group(function () {
    Route::get('/scan/{token}', [EventController::class, 'scanQR'])->name('events.scan');
    Route::post('/process-check-in/{token}', [EventController::class, 'processCheckIn'])->name('events.process-check-in');
    Route::post('/register-external/{token}', [EventController::class, 'registerExternal'])->name('events.register-external');
});
