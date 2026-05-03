<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Guesthouse\RoomController;
use App\Http\Controllers\Guesthouse\BookingController;
use App\Http\Controllers\Guesthouse\DashboardController;
use App\Http\Controllers\Guesthouse\ReportController;
use App\Http\Controllers\Guesthouse\UtilityController;
use App\Http\Controllers\Guesthouse\SettingsController;

Route::prefix('guesthouse')->name('guesthouse.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');

    // Settings: Amenities & Item Templates
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('/settings/amenities', [SettingsController::class, 'storeAmenity'])->name('settings.amenities.store');
    Route::put('/settings/amenities/{amenity}', [SettingsController::class, 'updateAmenity'])->name('settings.amenities.update');
    Route::delete('/settings/amenities/{amenity}', [SettingsController::class, 'destroyAmenity'])->name('settings.amenities.destroy');
    Route::post('/settings/items', [SettingsController::class, 'storeItem'])->name('settings.items.store');
    Route::post('/settings/items/{template}', [SettingsController::class, 'updateItem'])->name('settings.items.update');
    Route::delete('/settings/items/{template}', [SettingsController::class, 'destroyItem'])->name('settings.items.destroy');

    // Utilities
    Route::post('/utilities', [UtilityController::class, 'store'])->name('utilities.store');
    Route::post('/utilities/{utility}/pay', [UtilityController::class, 'markAsPaid'])->name('utilities.pay');

    // Rooms
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/whiteboard', [RoomController::class, 'whiteboard'])->name('whiteboard');
    Route::post('/rooms/reorder', [RoomController::class, 'reorder'])->name('rooms.reorder');
    Route::post('/rooms/save-layout', [RoomController::class, 'saveLayout'])->name('rooms.save-layout');
    Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::post('/rooms/{room}/mark-available', [RoomController::class, 'markAsAvailable'])->name('rooms.mark-available');
    Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');

    // Room Items (Free items with images)
    Route::post('/rooms/{room}/items', [RoomController::class, 'storeItem'])->name('rooms.items.store');
    Route::post('/room-items/{item}', [RoomController::class, 'updateItem'])->name('rooms.items.update');
    Route::delete('/room-items/{item}', [RoomController::class, 'destroyItem'])->name('rooms.items.destroy');

    // Room Main Image & Gallery
    Route::post('/rooms/{room}/main-image', [RoomController::class, 'uploadMainImage'])->name('rooms.main-image');
    Route::post('/rooms/{room}/gallery', [RoomController::class, 'storeGallery'])->name('rooms.gallery.store');
    Route::delete('/room-gallery/{photo}', [RoomController::class, 'destroyGallery'])->name('rooms.gallery.destroy');

    // Bookings
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/check-in', [BookingController::class, 'checkIn'])->name('bookings.check-in');
    Route::post('/bookings/{booking}/check-out', [BookingController::class, 'checkOut'])->name('bookings.check-out');
    Route::post('/bookings/{booking}/pay', [BookingController::class, 'pay'])->name('bookings.pay');
});
