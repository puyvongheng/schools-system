<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Admin\{PosController, IngredientController};
use App\Http\Controllers\Ecommerce\Seller\{ProductController, StockLogController};
Route::middleware(['auth', 'role:Admin'])->prefix('admin')->group(function () {
    // Products
    Route::get('/products',              [ProductController::class, 'index'])->name('admin.products.index');
    Route::post('/products',             [ProductController::class, 'store'])->name('admin.products.store');
    Route::get('/products/{id}',         [ProductController::class, 'show'])->name('admin.products.show');
    Route::put('/products/{id}',         [ProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/products/{id}',      [ProductController::class, 'destroy'])->name('admin.products.destroy');
    Route::post('/products/{id}/add-stock', [ProductController::class, 'addStock'])->name('admin.products.add-stock');

    // Stock Logs
    Route::get('/stock-logs', [StockLogController::class, 'index'])->name('admin.stock-logs.index');

    // POS
    Route::middleware(['check.subscription:POS_SYSTEM'])->group(function () {
        Route::get('/pos',                          [PosController::class, 'index'])->name('admin.pos.index');
        Route::post('/pos/store',                   [PosController::class, 'store'])->name('admin.pos.store');
        Route::get('/pos/orders',                   [PosController::class, 'getOrders'])->name('admin.pos.orders');
        Route::get('/pos/stats',                    [PosController::class, 'getStats'])->name('admin.pos.stats');
        Route::post('/pos/orders/{id}/status',      [PosController::class, 'updateOrderStatus'])->name('admin.pos.orders.status');
    });

    // Ingredients
    Route::get('/ingredients',                          [IngredientController::class, 'index'])->name('admin.ingredients.index');
    Route::post('/ingredients',                         [IngredientController::class, 'store'])->name('admin.ingredients.store');
    Route::post('/ingredients/{ingredient}/update',     [IngredientController::class, 'update'])->name('admin.ingredients.update.post');
    Route::delete('/ingredients/{ingredient}',          [IngredientController::class, 'destroy'])->name('admin.ingredients.destroy');
    Route::get('/ingredients-all',                      [IngredientController::class, 'getAll'])->name('admin.ingredients.all');
});
