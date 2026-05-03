<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CafesPOS\TableController;
use App\Http\Controllers\CafesPOS\ProductController;
use App\Http\Controllers\CafesPOS\OrderController;
use App\Http\Controllers\CafesPOS\PaymentController;
use App\Http\Controllers\CafesPOS\StockController;
use App\Http\Controllers\CafesPOS\DashboardController;
use App\Http\Controllers\CafesPOS\IngredientController;

Route::prefix('cafes-pos')->name('cafes-pos.')->middleware(['auth', 'verified'])->group(function () {

    // ── Dashboard ────────────────────────────────────────────────────────────
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Tables ───────────────────────────────────────────────────────────────
    Route::get('/tables', [TableController::class, 'index'])->name('tables.index');
    Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
    Route::put('/tables/{table}', [TableController::class, 'update'])->name('tables.update');
    Route::delete('/tables/{table}', [TableController::class, 'destroy'])->name('tables.destroy');
    Route::post('/tables/{table}/toggle-status', [TableController::class, 'toggleStatus'])->name('tables.toggle-status');

    // ── Products / Menu ──────────────────────────────────────────────────────
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/ingredients', [ProductController::class, 'updateIngredients'])->name('products.update-ingredients');
    Route::post('/products/{product}/adjust-stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');
    Route::get('/ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::post('/categories', [ProductController::class, 'storeCategory'])->name('categories.store');
    Route::post('/tags', [ProductController::class, 'storeTag'])->name('tags.store');

    // ── Orders ───────────────────────────────────────────────────────────────
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/pos', [OrderController::class, 'pos'])->name('orders.pos');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('/order-items/{item}/status', [OrderController::class, 'updateItemStatus'])->name('order-items.update-status');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    // ── Payments ─────────────────────────────────────────────────────────────
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    // ── Stock / Inventory ───────────────────────────────────────────────────
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::post('/stock/{product}/batch', [StockController::class, 'storeBatch'])->name('stock.store-batch');
    Route::post('/stock/batch/{batch}/adjust', [StockController::class, 'adjustBatch'])->name('stock.adjust-batch');
});
