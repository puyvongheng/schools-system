<?php
use App\Http\Controllers\Educational\dms\DormitoryController;
use Illuminate\Support\Facades\Route;
Route::middleware(['web', 'auth'])->prefix('educational/dms')->name('educational.dms.')->group(function () {
    Route::get('/dashboard', [DormitoryController::class, 'dashboard'])->name('dashboard')->middleware('role:Admin');
    Route::get('/', [DormitoryController::class, 'index'])->name('index')->middleware('role:Admin');
    Route::get('/billing', [DormitoryController::class, 'billing'])->name('billing')->middleware('role:Admin');
    Route::get('/logs', [DormitoryController::class, 'logs'])->name('logs')->middleware('role:Admin');
    Route::get('/prices', [DormitoryController::class, 'prices'])->name('prices')->middleware('role:Admin');
    Route::get('/payments', [\App\Http\Controllers\Educational\dms\DmsPaymentController::class, 'index'])->name('payments')->middleware('role:Admin');
    Route::post('/payments', [\App\Http\Controllers\Educational\dms\DmsPaymentController::class, 'store'])->name('payments.store')->middleware('role:Admin');
    Route::post('/prices', [DormitoryController::class, 'storePrice'])->name('prices.store')->middleware('role:Admin');
    Route::post('/dormitories', [DormitoryController::class, 'store'])->name('dormitories.store')->middleware('role:Admin');
    Route::put('/dormitories/{dormitory}', [DormitoryController::class, 'update'])->name('dormitories.update')->middleware('role:Admin');
    Route::delete('/dormitories/{dormitory}', [DormitoryController::class, 'destroy'])->name('dormitories.destroy')->middleware('role:Admin');
    
    Route::post('/dormitories/{dormitory}/rooms', [DormitoryController::class, 'addRoom'])->name('rooms.store')->middleware('role:Admin');
    Route::put('/rooms/{room}', [DormitoryController::class, 'updateRoom'])->name('rooms.update')->middleware('role:Admin');
    Route::delete('/rooms/{room}', [DormitoryController::class, 'destroyRoom'])->name('rooms.destroy')->middleware('role:Admin');
    
    Route::post('/assignments', [DormitoryController::class, 'assignStudent'])->name('assignments.store')->middleware('role:Admin');
    Route::post('/assignments/{assignment}/checkout', [DormitoryController::class, 'checkoutStudent'])->name('assignments.checkout')->middleware('role:Admin');

    Route::post('/bills', [DormitoryController::class, 'generateBill'])->name('bills.store')->middleware('role:Admin');
});
