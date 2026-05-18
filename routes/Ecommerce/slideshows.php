<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SlideshowController;
Route::middleware(['auth', 'can:system.banners.view'])->group(function () {

    Route::get('/Banner', function () {
        return Inertia::render('Ecommerce/Banner/Index');
    });

    Route::prefix('slideshows')->group(function () {
        Route::get('/', [SlideshowController::class, 'index']);
        Route::post('/reorder', [SlideshowController::class, 'reorder'])->name('slideshows.reorder');
        Route::post('/', [SlideshowController::class, 'store']);
        Route::post('/{id}', [SlideshowController::class, 'update']);
        Route::delete('/{id}', [SlideshowController::class, 'destroy']);
    });
});
