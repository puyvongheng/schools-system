<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Customer\ProductController;

// Main shop / category browsing page
Route::get('/shop/{category_slug?}', [ProductController::class, 'publicIndex'])->name('shop.index');

// High level product types
Route::get('/Print-on-Demand',      [ProductController::class, 'typeIndex'])->defaults('type', 'print_on_demand')->name('type.pod');
Route::get('/Digital Products',     [ProductController::class, 'typeIndex'])->defaults('type', 'digital')->name('type.digital');
Route::get('/Online Courses',       [ProductController::class, 'typeIndex'])->defaults('type', 'online_course')->name('type.courses');
Route::get('/Physical products',    [ProductController::class, 'typeIndex'])->defaults('type', 'physical')->name('type.physical');
Route::get('/Freelancing',          [ProductController::class, 'typeIndex'])->defaults('type', 'freelancing')->name('type.freelancing');
Route::get('/AI Products',          [ProductController::class, 'typeIndex'])->defaults('type', 'ai_product')->name('type.ai');

// Special detail for POD with mockup
Route::get('/Print-on-Demand/{id}', [ProductController::class, 'podDetail'])->name('pod.detail');

// Special detail for Digital
Route::get('/Digital Products/{id}', [ProductController::class, 'digitalDetail'])->name('digital.detail');

Route::get('/product', fn() => redirect()->route('shop.index'))->name('product.index');

// Search page
Route::get('/search', [ProductController::class, 'searchIndex'])->name('search.index');

// Map pages
Route::get('/map-tracking', fn() => Inertia\Inertia::render('Ecommerce/Map/Index'))->name('map.tracking');
Route::get('/map-shop',     fn() => Inertia\Inertia::render('Ecommerce/Map/Shop'))->name('map.shop');

// Promotional category pages
Route::get('/best-sellers', fn() => Inertia\Inertia::render('Ecommerce/Categories/BestSellers'))->name('categories.bestsellers');
Route::get('/trending',     fn() => Inertia\Inertia::render('Ecommerce/Categories/Trending'))->name('categories.trending');
Route::get('/new-arrivals', fn() => Inertia\Inertia::render('Ecommerce/Categories/NewArrivals'))->name('categories.new');
Route::get('/flash-picks',  fn() => Inertia\Inertia::render('Ecommerce/Categories/FlashPicks'))->name('categories.flash');
Route::get('/puyvongheng-mall', fn() => Inertia\Inertia::render('Ecommerce/Mall/Puyvongheng'))->name('mall.puyvongheng');
