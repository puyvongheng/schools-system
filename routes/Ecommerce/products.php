<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Customer\ProductController;
use App\Http\Controllers\Ecommerce\Seller\ProductDetailController;
// Public product resource & helpers
Route::resource('products', ProductController::class);
Route::get('/product/{slug}',    [ProductController::class, 'showBySlug']);
Route::get('/myproduct/{id}',    [ProductController::class, 'myProductDetail']);
Route::get('/category/{slug}',   [ProductController::class, 'categoryPage']);
Route::get('/search/suggest',    [ProductController::class, 'searchSuggestions']);
Route::get('/watermark/{filename}', [ProductController::class, 'watermark'])
    ->name('watermark')
    ->middleware('signed');

// Reviews
Route::get('/products/{id}/reviews', [ProductReviewController::class, 'productReviews']);
Route::get('/products/{id}/review-eligibility', [ProductReviewController::class, 'checkEligibility']);
Route::post('/products/reviews', [ProductReviewController::class, 'store'])->middleware('auth');

// Create product page (Inertia)
Route::get('/products/create', function () {
    return Inertia::render('Ecommerce/Admin/Create');
});

// My Products (auth)
Route::get('/my-products', function () {
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
    }
    $activeShopId = session('active_shop_id')
        ?? optional($user->shops()->first())->id
        ?? optional($user->shop)->id;

    if (!$activeShopId) {
        return response()->json(['success' => false, 'products' => [], 'shop' => null, 'message' => 'No active shop found']);
    }
    $shop = \App\Models\Ecommerce\Shop::find($activeShopId);
    $products = \App\Models\Ecommerce\Product::with('category')
        ->where('shop_id', $activeShopId)
        ->orderBy('id', 'desc')
        ->get()
        ->map(fn($p) => [
            'id'            => $p->id,
            'name'          => $p->name,
            'price'         => $p->price,
            'image'         => $p->image ? (str_starts_with($p->image, 'http') ? $p->image : asset('storage/' . $p->image)) : null,
            'category_name' => $p->category?->name,
            'stock'         => $p->stock ?? 0,
            'status'        => $p->status ?? 'active',
            'created_at'    => $p->created_at->format('Y-m-d'),
        ]);
    return response()->json([
        'success'  => true,
        'products' => $products,
        'shop'     => ['id' => $shop->id, 'name' => $shop->name, 'logo' => $shop->logo ? asset('storage/' . $shop->logo) : null, 'description' => $shop->description],
    ]);
})->middleware('auth');

Route::get('/my-products_page', function () {
    return Inertia::render('Ecommerce/Admin/MyProducts');
})->middleware('auth');

// Search suggestions page
Route::get('/searchSuggestions', function () {
    return Inertia::render('Ecommerce/searchSuggestions');
});

// Stock management
Route::prefix('products_Stock/{product}')->group(function () {
    Route::post('/stocks',         [ProductDetailController::class, 'storeStock']);
    Route::put('/stocks/{stock}',  [ProductDetailController::class, 'updateStock']);
    Route::delete('/stocks/{stock}', [ProductDetailController::class, 'destroyStock']);
});
