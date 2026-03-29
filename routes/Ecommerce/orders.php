<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Ecommerce\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Ecommerce\Customer\OrderController as CustomerOrderController;

// Admin/Seller orders
Route::get('/admin/orders',              [SellerOrderController::class, 'index'])->name('admin.orders.index');
Route::get('/admin/orders/{id}',         [SellerOrderController::class, 'show']);
Route::post('/admin/orders/{id}/status', [SellerOrderController::class, 'updateStatus']);

// Invoice PDF
Route::get('/orders/{id}/invoice', [SellerOrderController::class, 'invoicePdf'])->name('orders.invoice');

// Customer orders
Route::post('/createOrder',        [CustomerOrderController::class, 'createOrder']);
Route::get('/api/user/orders',     [CustomerOrderController::class, 'userOrders']);
Route::get('/orders/{id}',         [CustomerOrderController::class, 'userOrderDetail'])->middleware('auth');

// Checkout
Route::post('/checkout', function (Request $request) {
    return Inertia::render('Ecommerce/Checkout/CreateOrder', ['items' => $request->items]);
})->name('checkout.post');

// User orders page (auth required – page calls /api/user/orders)
Route::get('/user/orders', function () {
    return Inertia::render('Ecommerce/User/Orders/Index');
})->middleware('auth');
