<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Finance\WalletController;
use App\Http\Controllers\Finance\PaymentController;
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallet', [WalletController::class, 'showMyWallet']);
    Route::get('/wallet/topup', [WalletController::class, 'generateTopupQr']);
    Route::get('/wallet/topup/check/{md5}', [WalletController::class, 'checkTopupStatus']);
    Route::get('/wallet/transactions', [WalletController::class, 'showMyTransactions']);
    Route::post('/wallet/topup/cancel', [WalletController::class, 'cancelTopup']);
    // Admin
    Route::get('/admin/transactions', [WalletController::class, 'showAllTransactions']);
    Route::get("/qr/create", [PaymentController::class, "create"]);
    Route::get("/qr/status/{md5}", [PaymentController::class, "check"]);
});


