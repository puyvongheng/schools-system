<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Customer\{UserPreferenceController, ReviewController, ShippingAddressController};
Route::get('/ShippingAddress', function () {
    return Inertia::render('Ecommerce/User/ShippingAddress/Index');
});
Route::middleware('auth')->group(function () {
    Route::get('/user/addresses',             [ShippingAddressController::class, 'index']);
    Route::post('/user/address',              [ShippingAddressController::class, 'store']);
    Route::put('/user/address/{id}',          [ShippingAddressController::class, 'update']);
    Route::delete('/user/address/{id}',       [ShippingAddressController::class, 'destroy']);
    Route::post('/user/address/{id}/default', [ShippingAddressController::class, 'setDefault']);
});
Route::middleware('auth:sanctum')->group(function () {
    // Wishlist
    Route::post('/wishlist/add',    [UserPreferenceController::class, 'addWishlist']);
    Route::post('/wishlist/remove', [UserPreferenceController::class, 'removeWishlist']);
    Route::get('/wishlist',         [UserPreferenceController::class, 'wishlist']);
    // Favorites
    Route::post('/favorite/add',    [UserPreferenceController::class, 'addFavorite']);
    Route::post('/favorite/remove', [UserPreferenceController::class, 'removeFavorite']);
    Route::get('/api/favorites',    [UserPreferenceController::class, 'favorites']);
    Route::get('/favorites', function () {
        return Inertia::render('Ecommerce/User/Favorites/Index');
    })->name('favorites.page');


    // Profile & Settings
    Route::get('/ecommerce/profile', function () {
        return Inertia::render('Ecommerce/User/Profile/Index');
    })->name('ecommerce.profile');


    Route::get('/user/settings', function () {
        return Inertia::render('Ecommerce/User/Profile/Index');
    })->name('user.settings');

    // Check product wishlist/favorite status
    Route::post('/check-product', [UserPreferenceController::class, 'check']);

    // Reviews (auth required)
    Route::post('/reviews',            [ReviewController::class, 'store']);
    Route::delete('/reviews/{id}',     [ReviewController::class, 'destroy']);
    Route::post('/reviews/{id}/like',  [ReviewController::class, 'toggleLike']);
    Route::post('/reviews/reply',      [ReviewController::class, 'storeReply']);
});

// Public reviews
Route::get('/reviews/{productId}', [ReviewController::class, 'index']);
