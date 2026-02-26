<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\Ecommerce\OrderController;

// Admin orders
Route::get('/admin/orders',              [OrderController::class, 'index'])->name('admin.orders.index');
Route::get('/admin/orders/{id}',         [OrderController::class, 'show']);
Route::post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus']);

// Invoice PDF
Route::get('/orders/{id}/invoice', [OrderController::class, 'invoicePdf'])->name('orders.invoice');

// Customer orders
Route::post('/createOrder',        [OrderController::class, 'createOrder']);
Route::get('/api/user/orders',     [OrderController::class, 'userOrders']);
Route::get('/orders/{id}',         [OrderController::class, 'userOrderDetail'])->middleware('auth');

// Checkout
Route::post('/checkout', function (Request $request) {
    return Inertia::render('Ecommerce/Checkout/CreateOrder', ['items' => $request->items]);
})->name('checkout.post');

// User orders page (auth required – page calls /api/user/orders)
Route::get('/user/orders', function () {
    return Inertia::render('Ecommerce/User/Orders/Index');
})->middleware('auth');
