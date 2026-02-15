<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\ProductController;
use Inertia\Inertia;


Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/products', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'index'])
        ->name('admin.products.index');
    Route::post('/products', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'store'])
        ->name('admin.products.store');
    Route::get('/products/{id}', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'show'])
        ->name('admin.products.show');
    Route::put('/products/{id}', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'update'])
        ->name('admin.products.update');
    Route::delete('/products/{id}', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'destroy'])
        ->name('admin.products.destroy');
    Route::post('/products/{id}/add-stock', [App\Http\Controllers\Ecommerce\Admin\ProductController::class, 'addStock'])
        ->name('admin.products.add-stock');
    
    Route::get('/stock-logs', [\App\Http\Controllers\Ecommerce\Admin\StockLogController::class, 'index'])
        ->name('admin.stock-logs.index');

    // POS
    Route::get('/pos', [\App\Http\Controllers\Ecommerce\Admin\PosController::class, 'index'])
        ->name('admin.pos.index');
    Route::post('/pos/store', [\App\Http\Controllers\Ecommerce\Admin\PosController::class, 'store'])
        ->name('admin.pos.store');
    Route::get('/pos/orders', [\App\Http\Controllers\Ecommerce\Admin\PosController::class, 'getOrders'])
        ->name('admin.pos.orders');
    Route::get('/pos/stats', [\App\Http\Controllers\Ecommerce\Admin\PosController::class, 'getStats'])
        ->name('admin.pos.stats');
    Route::post('/pos/orders/{id}/status', [\App\Http\Controllers\Ecommerce\Admin\PosController::class, 'updateOrderStatus'])
        ->name('admin.pos.orders.status');

    // Ingredients
    Route::get('/ingredients', [\App\Http\Controllers\Ecommerce\Admin\IngredientController::class, 'index'])
        ->name('admin.ingredients.index');
    Route::post('/ingredients', [\App\Http\Controllers\Ecommerce\Admin\IngredientController::class, 'store'])
        ->name('admin.ingredients.store');
    Route::post('/ingredients/{ingredient}/update', [\App\Http\Controllers\Ecommerce\Admin\IngredientController::class, 'update'])
        ->name('admin.ingredients.update.post');
    Route::delete('/ingredients/{ingredient}', [\App\Http\Controllers\Ecommerce\Admin\IngredientController::class, 'destroy'])
        ->name('admin.ingredients.destroy');
    Route::get('/ingredients-all', [\App\Http\Controllers\Ecommerce\Admin\IngredientController::class, 'getAll'])
        ->name('admin.ingredients.all');
});



// Create product page
Route::get('/products/create', function () {
    return Inertia::render('Ecommerce/Admin/Create');
});


// My Products API (returns JSON for Vue component)
Route::get('/my-products', function () {
    $user = Auth::user();
    
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized'
        ], 401);
    }
    
    // Find active shop
    $activeShopId = session('active_shop_id')
        ?? optional($user->shops()->first())->id
        ?? optional($user->shop)->id;
    
    if (!$activeShopId) {
        return response()->json([
            'success' => false,
            'products' => [],
            'shop' => null,
            'message' => 'No active shop found'
        ]);
    }
    
    $shop = \App\Models\Ecommerce\Shop::find($activeShopId);
    
    $products = \App\Models\Ecommerce\Product::with('category')
        ->where('shop_id', $activeShopId)
        ->orderBy('id', 'desc')
        ->get()
        ->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price,
                'image' => $p->image ? (str_starts_with($p->image, 'http') ? $p->image : asset('storage/' . $p->image)) : null,
                'category_name' => $p->category?->name,
                'stock' => $p->stock ?? 0,
                'status' => $p->status ?? 'active',
                'created_at' => $p->created_at->format('Y-m-d'),
            ];
        });
    
    return response()->json([
        'success' => true,
        'products' => $products,
        'shop' => [
            'id' => $shop->id,
            'name' => $shop->name,
            'logo' => $shop->logo ? asset('storage/' . $shop->logo) : null,
            'description' => $shop->description,
        ]
    ]);
})->middleware('auth');

Route::get('/my-products_page', function () {
    return Inertia::render('Ecommerce/Admin/MyProducts');
})->middleware('auth');


Route::resource('products', ProductController::class);




Route::get('/product/{slug}', [ProductController::class, 'showBySlug']);

Route::get('/shop/{category_slug?}', function ($category_slug = null) {
    $categories = \App\Models\Ecommerce\Category::whereNull('parent_id')
        ->where('status', 'active')
        ->with(['children' => function($q) {
            $q->where('status', 'active')->orderBy('sort_order')->take(10);
        }])
        ->orderBy('sort_order')
        ->get(['id', 'name', 'slug', 'icon']);

    $activeCategory = null;
    $breadcrumbs = [];

    if ($category_slug) {
        $activeCategory = \App\Models\Ecommerce\Category::where('slug', $category_slug)
            ->with(['children' => function($q) {
                $q->where('status', 'active')->orderBy('sort_order');
            }])
            ->first();

        if ($activeCategory) {
            $curr = $activeCategory;
            while ($curr) {
                array_unshift($breadcrumbs, [
                    'id' => $curr->id,
                    'name' => $curr->name,
                    'slug' => $curr->slug
                ]);
                $curr = $curr->parent;
            }
        }
    }

    // Fetch top 3 shops with product counts
    $topShopsQuery = \App\Models\Ecommerce\Shop::where('status', 'active')
        ->withCount('products')
        ->orderBy('products_count', 'desc')
        ->limit(3)
        ->get();
    
    // If no active shops, get any 3 shops
    if ($topShopsQuery->isEmpty()) {
        $topShopsQuery = \App\Models\Ecommerce\Shop::withCount('products')
            ->orderBy('products_count', 'desc')
            ->limit(3)
            ->get();
    }
    
    $topShops = $topShopsQuery->map(function ($shop) {
        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'logo' => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
            'rating' => 4.5 + (rand(0, 8) / 10), // Random rating between 4.5-5.0
            'products' => $shop->products_count,
            'followers' => rand(5000, 35000),
            'verified' => true,
            'color' => ['#1890ff', '#eb2f96', '#52c41a'][array_rand(['#1890ff', '#eb2f96', '#52c41a'])]
        ];
    });

    return Inertia::render('Ecommerce/Public/Index', [
        'initialCategories' => $categories,
        'initialActiveCategory' => $activeCategory,
        'breadcrumbs' => $breadcrumbs,
        'topShops' => $topShops,
        'seoTitle' => ($activeCategory ? $activeCategory->name : 'Shop') . ' | KoyKoy Online',
        'seoDescription' => 'Explore the best products.'
    ]);
})->name('shop.index');

Route::get('/product', function () {
    return redirect()->route('shop.index');
})->name('product.index');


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




// Product Routes




Route::get('/myproduct/{id}', [ProductController::class, 'myProductDetail']);




Route::get('/category/{slug}', [ProductController::class, 'categoryPage']);



Route::get('/search/suggest', [ProductController::class, 'searchSuggestions']);
Route::get('/searchSuggestions', function () {
    return Inertia::render('Ecommerce/searchSuggestions');
});



use App\Http\Controllers\Ecommerce\OrderController;
Route::get('/admin/orders', [OrderController::class, 'index'])->name('admin.orders.index');
Route::get('/admin/orders/{id}', [OrderController::class, 'show']);
Route::post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus']);
Route::get('/orders/{id}/invoice', [OrderController::class, 'invoicePdf']) ->name('orders.invoice');


Route::post('/createOrder', [OrderController::class, 'createOrder']);
Route::get('/api/user/orders', [OrderController::class, 'userOrders']);
Route::get('/orders/{id}', [OrderController::class, 'userOrderDetail'])->middleware('auth');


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

Route::get('/user/orders', function () {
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

    // Favorites
    Route::post('/favorite/add', [UserPreferenceController::class, 'addFavorite']);
    Route::post('/favorite/remove', [UserPreferenceController::class, 'removeFavorite']);
    
    // Page
    Route::get('/favorites', function () {
        return Inertia::render('Ecommerce/User/Favorites/Index');
    })->name('favorites.page');

    // Profile
    Route::get('/profile', function () {
        return Inertia::render('Ecommerce/User/Profile/Index');
    })->name('ecommerce.profile');

    Route::get('/user/settings', function () {
        // Placeholder for settings
        return Inertia::render('Ecommerce/User/Profile/Index'); 
    })->name('user.settings');
    
    // API
    Route::get('/api/favorites', [UserPreferenceController::class, 'favorites']);

    // Check
    Route::post('/check-product', [UserPreferenceController::class, 'check']);

    // Reviews
    Route::post('/reviews', [\App\Http\Controllers\Ecommerce\ReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [\App\Http\Controllers\Ecommerce\ReviewController::class, 'destroy']);
    Route::post('/reviews/{id}/like', [\App\Http\Controllers\Ecommerce\ReviewController::class, 'toggleLike']);
    Route::post('/reviews/reply', [\App\Http\Controllers\Ecommerce\ReviewController::class, 'storeReply']);
});

Route::get('/reviews/{productId}', [\App\Http\Controllers\Ecommerce\ReviewController::class, 'index']);


Route::get('/map-tracking', function () {
    // This looks for: resources/js/Pages/Ecommerce/Map/Index.vue
    return Inertia::render('Ecommerce/Map/Index');
})->name('map.tracking');

Route::get('/map-shop', function () {
    return Inertia::render('Ecommerce/Map/Shop');
})->name('map.shop');

// Promotional Category Routes
Route::get('/best-sellers', function () {
    return Inertia::render('Ecommerce/Categories/BestSellers');
})->name('categories.bestsellers');

Route::get('/trending', function () {
    return Inertia::render('Ecommerce/Categories/Trending');
})->name('categories.trending');

Route::get('/new-arrivals', function () {
    return Inertia::render('Ecommerce/Categories/NewArrivals');
})->name('categories.new');

Route::get('/flash-picks', function () {
    return Inertia::render('Ecommerce/Categories/FlashPicks');
})->name('categories.flash');

Route::get('/puyvongheng-mall', function () {
    return Inertia::render('Ecommerce/Mall/Puyvongheng');
})->name('mall.puyvongheng');

// Search Page
Route::get('/search', function () {
    $categories = \App\Models\Ecommerce\Category::whereNull('parent_id')->get(['id', 'name']);
    return Inertia::render('Ecommerce/Search/Index', [
        'query' => request('q'),
        'categories' => $categories
    ]);
})->name('search.index');

// Shops Routes
Route::get('/shops', function () {
    $shops = \App\Models\Ecommerce\Shop::where('status', 'active')
        ->withCount('products')
        ->orderBy('products_count', 'desc')
        ->get();
    
    // If no active shops, get all shops
    if ($shops->isEmpty()) {
        $shops = \App\Models\Ecommerce\Shop::withCount('products')
            ->orderBy('products_count', 'desc')
            ->get();
    }
    
    $shopsData = $shops->map(function ($shop) {
        return [
            'id' => $shop->id,
            'name' => $shop->name,
            'logo' => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
            'rating' => 4.5 + (rand(0, 8) / 10),
            'products' => $shop->products_count,
            'followers' => rand(5000, 35000),
            'verified' => true,
            'color' => ['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'][array_rand(['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'])]
        ];
    });
    
    return Inertia::render('Ecommerce/Shops/Index', [
        'shops' => $shopsData
    ]);
})->name('shops.index');

Route::get('/shops/{id}', function ($id) {
    $shop = \App\Models\Ecommerce\Shop::withCount('products')->find($id);
    
    if (!$shop) {
        abort(404, 'Shop not found');
    }
    
    $shopData = [
        'id' => $shop->id,
        'name' => $shop->name,
        'description' => $shop->description,
        'logo' => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
        'banner' => $shop->banner ? asset('storage/' . $shop->banner) : null,
        'rating' => 4.5 + (rand(0, 8) / 10),
        'products' => $shop->products_count,
        'followers' => rand(5000, 35000),
        'verified' => true,
        'color' => ['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'][array_rand(['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'])]
    ];
    
    return Inertia::render('Ecommerce/Shops/Show', [
        'shop' => $shopData
    ]);
})->name('shops.show');

// Shop Products API
Route::get('/api/shops/{id}/products', function ($id) {
    $shop = \App\Models\Ecommerce\Shop::findOrFail($id);
    $products = $shop->products()->where('status', 'active')->get();
    
    return response()->json([
        'success' => true,
        'data' => $products
    ]);
});







use App\Http\Controllers\Ecommerce\AttributeController;

Route::middleware(['auth'])->group(function () {
    Route::get('/attributes', [AttributeController::class, 'index'])->name('attributes.index');
    Route::get('/attributes/list', [AttributeController::class, 'listJson'])->name('attributes.list');
    Route::post('/attributes', [AttributeController::class, 'store'])->name('attributes.store');
    Route::put('/attributes/{id}', [AttributeController::class, 'update'])->name('attributes.update');
    Route::delete('/attributes/{id}', [AttributeController::class, 'destroy'])->name('attributes.destroy');
    
    Route::post('/attributes/{attribute}/values', [AttributeController::class, 'storeValue'])->name('attributes.values.store');
    Route::put('/attributes/values/{id}', [AttributeController::class, 'updateValue'])->name('attributes.values.update');
    Route::delete('/attributes/values/{id}', [AttributeController::class, 'destroyValue'])->name('attributes.values.destroy');
});


Route::get('/sell', [SellController::class, 'index'])
    ->name('ecommerce.sell');