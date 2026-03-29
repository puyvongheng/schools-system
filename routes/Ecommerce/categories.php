<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Admin\CategoryController;
Route::get('/categoriespage', function () {
    return Inertia::render('Ecommerce/Category/Index');
})->name('categories.page')->middleware('role:Admin');

Route::prefix('categories')->group(function () {
    Route::get('/tree',          [CategoryController::class, 'tree'])->name('categories.tree');
    Route::post('/reorder-tree', [CategoryController::class, 'reorderTree'])->name('categories.reorderTree');
});

Route::resource('categories', CategoryController::class)->middleware('role:Admin');
