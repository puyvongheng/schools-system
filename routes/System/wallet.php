<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Finance\{WalletController, BAKONGtController};

// គ្រប់គ្រងវិធីសាស្ត្របង់ប្រាក់
use App\Http\Controllers\Finance\PaymentMethodController;

Route::resource('payment-methods', PaymentMethodController::class)->middleware('role:Admin');
Route::patch('payment-methods/{paymentMethod}/status', [PaymentMethodController::class, 'updateStatus'])->name('payment-methods.update-status')->middleware('role:Admin');




Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallet', [WalletController::class, 'index']);
    Route::get('/wallet/topup', [WalletController::class, 'generateTopupQr']);
    Route::get('/wallet/topup/check/{md5}', [WalletController::class, 'checkTopupStatus']);
    Route::get('/wallet/transactions', [WalletController::class, 'showMyTransactions']);
    Route::post('/wallet/topup/cancel', [WalletController::class, 'cancelTopup']);
    // Admin
    Route::get('/admin/transactions', [WalletController::class, 'showAllTransactions']);
    Route::get("/qr/create", [BAKONGtController::class, "create"]);
    Route::get("/qr/status/{md5}", [BAKONGtController::class, "check"]);
});


