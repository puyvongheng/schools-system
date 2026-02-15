<?php

use App\Http\Controllers\Educational\Dms\DormitoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('educational/dms')->name('educational.dms.')->group(function () {
    Route::get('/', [DormitoryController::class, 'index'])->name('index');
    Route::post('/dormitories', [DormitoryController::class, 'store'])->name('dormitories.store');
    Route::delete('/dormitories/{dormitory}', [DormitoryController::class, 'destroy'])->name('dormitories.destroy');
    
    Route::post('/dormitories/{dormitory}/rooms', [DormitoryController::class, 'addRoom'])->name('rooms.store');
    
    Route::post('/assignments', [DormitoryController::class, 'assignStudent'])->name('assignments.store');
    Route::post('/assignments/{assignment}/checkout', [DormitoryController::class, 'checkoutStudent'])->name('assignments.checkout');

    Route::post('/utilities', [DormitoryController::class, 'updateUtility'])->name('utilities.update');
    Route::post('/bills', [DormitoryController::class, 'generateBill'])->name('bills.store');
});
