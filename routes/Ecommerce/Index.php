<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\ProductController;
use Inertia\Inertia;


Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/products', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'index'])
        ->name('admin.products.index');
    Route::get('/products/{id}', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'show'])
        ->name('admin.products.show');
});



// Create product page
Route::get('/products/create', function () {
    return Inertia::render('Ecommerce/Product/Create');
});


Route::get('/my-products', [ProductController::class, 'myProducts']);
Route::get('/my-products_page', function () {
    return Inertia::render('Ecommerce/Product/MyProducts');
});


Route::resource('products', ProductController::class);




Route::get('/product/{slug}', [ProductController::class, 'showBySlug']);

Route::get('/product', function () {

    return Inertia::render('Ecommerce/Product/Index',
        [
            'product' => 'dddddddddd',
            'seoTitle' =>  ' | KoyKoy Online',
            'seoDescription' => 'dddddddddddd'],

    )
    ;
});


//  catecary
use App\Http\Controllers\Ecommerce\CategoryController;
Route::get('/categoriespage', function () {
    return Inertia::render('Ecommerce/Category/Index'); // Vue page
})->name('categories.page');
Route::prefix('categories')->group(function () {
    Route::get('/tree', [CategoryController::class, 'tree'])->name('categories.tree');
    Route::post('/reorder-tree', [CategoryController::class, 'reorderTree'])->name('categories.reorderTree');
});
Route::resource('categories', CategoryController::class);





use App\Http\Controllers\Ecommerce\InviteEmployeeController;
use App\Http\Controllers\Ecommerce\ShopController;

Route::get('/show_shops/{id}', [ShopController::class, 'show']);

Route::get('/shops', function () {
    return Inertia::render('Ecommerce/Shops/ViewShop');
});

Route::get('/shops/{slug}', [ShopController::class, 'showBySlug'])->name('shops.show');


Route::middleware('auth:sanctum')->prefix('shops')->group(function () {
    // Employees
    Route::get('my', [ShopController::class, 'myShops']);
    Route::post('create', [ShopController::class, 'store']);
    Route::post('switch', [ShopController::class, 'switchShop']);
    Route::post('{id}/update', [ShopController::class, 'update']);
});


Route::post('/employees/invite', [InviteEmployeeController::class, 'invite']);
Route::get('/employees', [\App\Http\Controllers\Ecommerce\EmployeeController::class, 'index']);
Route::delete('/employees/{id}', [\App\Http\Controllers\Ecommerce\EmployeeController::class, 'destroy']);

Route::middleware(['auth'])->group(function () {
    Route::get('/shops/employees', function () {
        return Inertia::render('Ecommerce/Shops/EmployeeManager');
    })->name('shops.employees');
});




Route::get('/admin/products', [\App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'index']);




Route::get('/myproduct/{id}', [ProductController::class, 'myProductDetail']);




Route::get('/category/{slug}', [ProductController::class, 'categoryPage']);



Route::get('/search/suggest', [ProductController::class, 'searchSuggestions']);
Route::get('/searchSuggestions', function () {
    return Inertia::render('Ecommerce/searchSuggestions');
});



use App\Http\Controllers\Ecommerce\OrderController;
Route::get('/admin/orders', [OrderController::class, 'index']);
Route::get('/admin/orders/{id}', [OrderController::class, 'show']);
Route::post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus']);
Route::get('/orders/{id}/invoice', [OrderController::class, 'invoicePdf']) ->name('orders.invoice');


Route::post('/createOrder', [OrderController::class, 'createOrder']);
Route::get('/user/orders', [OrderController::class, 'userOrders']);


use Illuminate\Http\Request;

Route::post('/checkout', function (Request $request) {
    return Inertia::render('Ecommerce/Checkout/CreateOrder', [
        'items' => $request->items ]);})->name('checkout.post');

Route::get('/myCart', function () {
    return Inertia::render('Ecommerce/Cart/Index');
});





use App\Http\Controllers\Ecommerce\CartController;

// CART
Route::get('/cart/list', [CartController::class, 'index']);
Route::post('/cart/add', [CartController::class, 'add']);
Route::post('/cart/update/{variantId}', [CartController::class, 'updateQty']);
Route::delete('/cart/remove/{variantId}', [CartController::class, 'remove']);
Route::delete('/cart/clear', [CartController::class, 'clear']);

Route::get('/user/Myorders', function () {
    return Inertia::render('Ecommerce/User/Orders/Index');
});



use App\Http\Controllers\Ecommerce\ShopSlideshowController;
Route::get('/Banner', function () {
    return Inertia::render('Ecommerce/Banner/Index');
});

Route::prefix('slideshows')->group(function () {
    Route::get('/', [ShopSlideshowController::class, 'index']);

    Route::post('/reorder', [ShopSlideshowController::class, 'reorder'])->name('slideshows.reorder');
    Route::post('/', [ShopSlideshowController::class, 'store']);
    Route::post('/{id}', [ShopSlideshowController::class, 'update']);
    Route::delete('/{id}', [ShopSlideshowController::class, 'destroy']);
});




use App\Http\Controllers\Ecommerce\ShippingAddressController;
Route::get('/ShippingAddress', function () {
    return Inertia::render('Ecommerce/User/ShippingAddress/Index');
});
Route::middleware('auth')->group(function () {
    Route::get('/user/addresses', [ShippingAddressController::class, 'index']);
    Route::post('/user/address', [ShippingAddressController::class, 'store']);
    Route::put('/user/address/{id}', [ShippingAddressController::class, 'update']);
    Route::delete('/user/address/{id}', [ShippingAddressController::class, 'destroy']);
    Route::post('/user/address/{id}/default', [ShippingAddressController::class, 'setDefault']);
});







use App\Http\Controllers\ProductDetailController;
Route::prefix('products_Stock/{product}')->group(function () {
    Route::post('/stocks', [ProductDetailController::class, 'storeStock']);
    Route::put('/stocks/{stock}', [ProductDetailController::class, 'updateStock']);
    Route::delete('/stocks/{stock}', [ProductDetailController::class, 'destroyStock']);
});



Route::get('/watermark/{filename}', [ProductController::class, 'watermark'])
    ->name('watermark')
    ->middleware('signed');











use App\Http\Controllers\Ecommerce\UserPreferenceController;

Route::middleware('auth:sanctum')->group(function () {

    // Wishlist
    Route::post('/wishlist/add', [UserPreferenceController::class, 'addWishlist']);
    Route::post('/wishlist/remove', [UserPreferenceController::class, 'removeWishlist']);
    Route::get('/wishlist', [UserPreferenceController::class, 'wishlist']);

    // Favorite
    Route::post('/favorite/add', [UserPreferenceController::class, 'addFavorite']);
    Route::post('/favorite/remove', [UserPreferenceController::class, 'removeFavorite']);
    Route::get('/favorites', [UserPreferenceController::class, 'favorites']);

    // Check
    Route::post('/check-product', [UserPreferenceController::class, 'check']);
});


Route::get('/map-tracking', function () {
    // This looks for: resources/js/Pages/Ecommerce/Map/Index.vue
    return Inertia::render('Ecommerce/Map/Index');
})->name('map.tracking');

Route::get('/map-shop', function () {
    return Inertia::render('Ecommerce/Map/Shop');
})->name('map.shop');







use App\Http\Controllers\Ecommerce\SellController;

Route::get('/sell', [SellController::class, 'index'])
    ->name('ecommerce.sell');