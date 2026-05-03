<?php

use App\Http\Controllers\DigitalMarketplace\DigitalMarketplaceController;
use Illuminate\Support\Facades\Route;

Route::prefix('digital-marketplace')->name('digital-marketplace.')->group(function () {
    Route::get('/', [DigitalMarketplaceController::class, 'index'])->name('index');
    Route::get('/create', [DigitalMarketplaceController::class, 'create'])->name('create');
    Route::post('/store', [DigitalMarketplaceController::class, 'store'])->name('store');
    // Dashboard
    Route::get('/my/orders', [\App\Http\Controllers\DigitalMarketplace\DigitalUserDashboardController::class, 'orders'])->name('my-orders');
    Route::get('/my/subscriptions', [\App\Http\Controllers\DigitalMarketplace\DigitalUserDashboardController::class, 'subscriptions'])->name('my-subscriptions');

    // Store Management
    Route::get('/my-store', [\App\Http\Controllers\DigitalMarketplace\DigitalStoreController::class, 'myStore'])->name('store.mine');
    Route::post('/my-store/setup', [\App\Http\Controllers\DigitalMarketplace\DigitalStoreController::class, 'setup'])->name('store.setup');
    Route::post('/my-store/update', [\App\Http\Controllers\DigitalMarketplace\DigitalStoreController::class, 'update'])->name('store.update');

    Route::get('/{product}', [DigitalMarketplaceController::class, 'show'])->name('show');
    Route::get('/{product}/edit', [DigitalMarketplaceController::class, 'edit'])->name('edit');
    Route::put('/{product}', [DigitalMarketplaceController::class, 'update'])->name('update');
    Route::delete('/{product}', [DigitalMarketplaceController::class, 'destroy'])->name('destroy');
    Route::post('/{product}/purchase', [DigitalMarketplaceController::class, 'purchase'])->name('purchase');

    // Admin
    Route::middleware('role:Admin')->group(function () {
        Route::get('/admin/stats', [DigitalMarketplaceController::class, 'adminStats'])->name('admin-stats');
        Route::get('/admin/categories', [\App\Http\Controllers\DigitalMarketplace\AdminCategoryController::class, 'index'])->name('admin.categories.index');
        Route::post('/admin/categories', [\App\Http\Controllers\DigitalMarketplace\AdminCategoryController::class, 'store'])->name('admin.categories.store');
        Route::put('/admin/categories/{id}', [\App\Http\Controllers\DigitalMarketplace\AdminCategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/admin/categories/{id}', [\App\Http\Controllers\DigitalMarketplace\AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');
    });

    // Individual Asset Management
    Route::delete('/asset/{id}', [DigitalMarketplaceController::class, 'destroyAsset'])->name('asset.destroy');

    // Public Store View
    Route::get('/store/{slug}', [\App\Http\Controllers\DigitalMarketplace\DigitalStoreController::class, 'show'])->name('store.public');
});
