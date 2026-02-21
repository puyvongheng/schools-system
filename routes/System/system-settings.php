<?php
use App\Http\Controllers\Finance\PaymentMethodController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

    Route::resource('payment-methods', PaymentMethodController::class)->middleware('role:Admin');
    Route::patch( 'payment-methods/{paymentMethod}/status',   [PaymentMethodController::class, 'updateStatus'] )->name('payment-methods.update-status')->middleware('role:Admin');


    Route::get('/sessionspage', fn() =>  Inertia::render('sessions'));
    Route::get('/sessions', [SessionController::class, 'index']);
    Route::get('/sessions/{id}', [SessionController::class, 'show']);
    Route::delete('/sessions/{id}', [SessionController::class, 'destroy']);
    Route::delete('/sessions', [SessionController::class, 'clearAll']); // optional
    Route::get('/LoginHistory', [SessionController::class, 'LoginHistory']);
    Route::get('/system/control', fn() => Inertia::render('System/SystemControl'));

    

Route::middleware(['auth'])->group(
    function () {
        Route::get('/my-sessions', [SessionController::class, 'mySessions']);
        Route::get('/my-sessionspage', fn() => Inertia::render('mySessions'));
    }
);
