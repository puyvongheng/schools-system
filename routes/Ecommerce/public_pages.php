<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Main shop / category browsing page
Route::get('/shop/{category_slug?}', function ($category_slug = null) {
    $categories = \App\Models\Ecommerce\Category::whereNull('parent_id')
        ->where('status', 'active')
        ->with(['children' => fn($q) => $q->where('status', 'active')->orderBy('sort_order')->take(10)])
        ->orderBy('sort_order')
        ->get(['id', 'name', 'slug', 'icon']);

    $activeCategory = null;
    $breadcrumbs = [];

    if ($category_slug) {
        $activeCategory = \App\Models\Ecommerce\Category::where('slug', $category_slug)
            ->with(['children' => fn($q) => $q->where('status', 'active')->orderBy('sort_order')])
            ->first();

        if ($activeCategory) {
            $curr = $activeCategory;
            while ($curr) {
                array_unshift($breadcrumbs, ['id' => $curr->id, 'name' => $curr->name, 'slug' => $curr->slug]);
                $curr = $curr->parent;
            }
        }
    }

    $topShopsQuery = \App\Models\Ecommerce\Shop::where('status', 'active')->withCount('products')->orderBy('products_count', 'desc')->limit(3)->get();
    if ($topShopsQuery->isEmpty()) {
        $topShopsQuery = \App\Models\Ecommerce\Shop::withCount('products')->orderBy('products_count', 'desc')->limit(3)->get();
    }
    $topShops = $topShopsQuery->map(fn($shop) => [
        'id'        => $shop->id,
        'name'      => $shop->name,
        'logo'      => $shop->logo ? asset('storage/' . $shop->logo) : 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $shop->slug,
        'rating'    => 4.5 + (rand(0, 8) / 10),
        'products'  => $shop->products_count,
        'followers' => rand(5000, 35000),
        'verified'  => true,
        'color'     => ['#1890ff', '#eb2f96', '#52c41a'][array_rand(['#1890ff', '#eb2f96', '#52c41a'])],
    ]);

    return Inertia::render('Ecommerce/Public/Index', [
        'initialCategories'     => $categories,
        'initialActiveCategory' => $activeCategory,
        'breadcrumbs'           => $breadcrumbs,
        'topShops'              => $topShops,
        'seoTitle'              => ($activeCategory ? $activeCategory->name : 'Shop') . ' | KoyKoy Online',
        'seoDescription'        => 'Explore the best products.',
    ]);
})->name('shop.index');

Route::get('/product', fn() => redirect()->route('shop.index'))->name('product.index');

// Search page
Route::get('/search', function () {
    $categories = \App\Models\Ecommerce\Category::whereNull('parent_id')->get(['id', 'name']);
    return Inertia::render('Ecommerce/Search/Index', ['query' => request('q'), 'categories' => $categories]);
})->name('search.index');

// Map pages
Route::get('/map-tracking', fn() => Inertia::render('Ecommerce/Map/Index'))->name('map.tracking');
Route::get('/map-shop',     fn() => Inertia::render('Ecommerce/Map/Shop'))->name('map.shop');

// Promotional category pages
Route::get('/best-sellers', fn() => Inertia::render('Ecommerce/Categories/BestSellers'))->name('categories.bestsellers');
Route::get('/trending',     fn() => Inertia::render('Ecommerce/Categories/Trending'))->name('categories.trending');
Route::get('/new-arrivals', fn() => Inertia::render('Ecommerce/Categories/NewArrivals'))->name('categories.new');
Route::get('/flash-picks',  fn() => Inertia::render('Ecommerce/Categories/FlashPicks'))->name('categories.flash');
Route::get('/puyvongheng-mall', fn() => Inertia::render('Ecommerce/Mall/Puyvongheng'))->name('mall.puyvongheng');
