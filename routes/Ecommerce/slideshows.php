<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Admin\ShopSlideshowController;
Route::middleware(['auth', 'can:system.banners.view'])->group(function () {
    Route::get('/Banner', function () {
        return Inertia::render('Ecommerce/Banner/Index');
    });

    Route::prefix('slideshows')->group(function () {
        Route::get('/',          [ShopSlideshowController::class, 'index']);
        Route::post('/reorder',  [ShopSlideshowController::class, 'reorder'])->name('slideshows.reorder');
        Route::post('/',         [ShopSlideshowController::class, 'store']);
        Route::post('/{id}',     [ShopSlideshowController::class, 'update']);
        Route::delete('/{id}',   [ShopSlideshowController::class, 'destroy']);
    });
});
