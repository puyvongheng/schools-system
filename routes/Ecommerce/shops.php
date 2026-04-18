<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Admin\{EmployeeController, InviteEmployeeController};
use App\Http\Controllers\Ecommerce\Seller\ShopController;

// Auth shop management
Route::middleware(['auth'])->prefix('shops')->group(function () {
    Route::get('/management', function () {
        return Inertia::render('Ecommerce/Admin/Shops/Index');
    })->name('admin.shops.index');

    Route::get('my',          [ShopController::class, 'myShops']);
    Route::post('create',     [ShopController::class, 'store']);
    Route::post('switch',     [ShopController::class, 'switchShop']);
    Route::post('{id}/update', [ShopController::class, 'update']);
});

// Public shop pages & API
Route::get('/show_shops/{id}', [ShopController::class, 'show']);

// All shops listing
Route::get('/shops', function () {
    $shops = \App\Models\Ecommerce\Shop::where('status', 'active')->withCount('products')->orderBy('products_count', 'desc')->get();
    if ($shops->isEmpty()) {
        $shops = \App\Models\Ecommerce\Shop::withCount('products')->orderBy('products_count', 'desc')->get();
    }
    $shopsData = $shops->map(fn($shop) => [
        'id'        => $shop->id,
        'name'      => $shop->name,
        'slug'      => $shop->slug,
        'logo'      => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
        'rating'    => 4.5 + (rand(0, 8) / 10),
        'products'  => $shop->products_count,
        'followers' => rand(5000, 35000),
        'verified'  => true,
        'color'     => ['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'][array_rand(['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'])],
    ]);
    return Inertia::render('Ecommerce/Shops/Index', ['shops' => $shopsData]);
})->name('shops.index');

// Single shop detail (by slug/id)
Route::get('/shops/{slug}',    [ShopController::class, 'showBySlug'])->name('shops.show');
Route::post('/shops/{id}/follow', [ShopController::class, 'toggleFollow'])->middleware('auth');

Route::get('/shops/view/{id}', function ($id) {
    $shop = \App\Models\Ecommerce\Shop::withCount('products')->find($id);
    if (!$shop) abort(404, 'Shop not found');
    $shopData = [
        'id'          => $shop->id,
        'name'        => $shop->name,
        'description' => $shop->description,
        'logo'        => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
        'banner'      => $shop->banner ? asset('storage/' . $shop->banner) : null,
        'rating'      => 4.5 + (rand(0, 8) / 10),
        'products'    => $shop->products_count,
        'followers'   => rand(5000, 35000),
        'verified'    => true,
        'color'       => ['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'][array_rand(['#1890ff', '#eb2f96', '#52c41a', '#faad14', '#722ed1', '#13c2c2'])],
    ];
    return Inertia::render('Ecommerce/Shops/Show', ['shop' => $shopData]);
});

// Shop products API
Route::get('/api/shops/{id}/products', function ($id) {
    $shop = \App\Models\Ecommerce\Shop::findOrFail($id);
    $products = $shop->products()->where('status', 'active')->get();
    return response()->json(['success' => true, 'data' => $products]);
});

// Employee management
Route::post('/employees/invite',    [InviteEmployeeController::class, 'invite']);
Route::get('/employees',            [EmployeeController::class, 'index']);
Route::delete('/employees/{id}',    [EmployeeController::class, 'destroy']);

Route::middleware(['auth'])->group(function () {
    Route::get('/shops/employees', function () {
        return Inertia::render('Ecommerce/Shops/EmployeeManager');
    })->name('shops.employees');
});
