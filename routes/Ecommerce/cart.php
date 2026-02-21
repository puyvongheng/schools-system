<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Ecommerce\CartController;

Route::get('/myCart', function () {
    return Inertia::render('Ecommerce/Cart/Index');
});

Route::get('/cart/list',                  [CartController::class, 'index']);
Route::post('/cart/add',                  [CartController::class, 'add']);
Route::post('/cart/update/{variantId}',   [CartController::class, 'updateQty']);
Route::delete('/cart/remove/{variantId}', [CartController::class, 'remove']);
Route::delete('/cart/clear',              [CartController::class, 'clear']);
