<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Ecommerce\ShopSlideshowController;

Route::get('/Banner', function () {
    return Inertia::render('Ecommerce/Banner/Index');
});

Route::prefix('slideshows')->group(function () {
    Route::get('/',          [ShopSlideshowController::class, 'index']);
    Route::post('/reorder',  [ShopSlideshowController::class, 'reorder'])->name('slideshows.reorder')->middleware('role:Admin');
    Route::post('/',         [ShopSlideshowController::class, 'store'])->middleware('role:Admin');
    Route::post('/{id}',     [ShopSlideshowController::class, 'update'])->middleware('role:Admin');
    Route::delete('/{id}',   [ShopSlideshowController::class, 'destroy'])->middleware('role:Admin');
});
