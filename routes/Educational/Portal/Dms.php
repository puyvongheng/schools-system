<?php
use App\Http\Controllers\Dms\DormitoryController;
use Illuminate\Support\Facades\Route;
Route::middleware(['web', 'auth'])->prefix('educational/dms')->name('educational.dms.')->group(function () {
    Route::get('/', [DormitoryController::class, 'index'])->name('index')->middleware('role:Admin');
    Route::get('/billing', [DormitoryController::class, 'billing'])->name('billing')->middleware('role:Admin');
    Route::get('/logs', [DormitoryController::class, 'logs'])->name('logs')->middleware('role:Admin');
    Route::post('/dormitories', [DormitoryController::class, 'store'])->name('dormitories.store')->middleware('role:Admin');
    Route::delete('/dormitories/{dormitory}', [DormitoryController::class, 'destroy'])->name('dormitories.destroy')->middleware('role:Admin');
    
    Route::post('/dormitories/{dormitory}/rooms', [DormitoryController::class, 'addRoom'])->name('rooms.store')->middleware('role:Admin');
    
    Route::post('/assignments', [DormitoryController::class, 'assignStudent'])->name('assignments.store')->middleware('role:Admin');
    Route::post('/assignments/{assignment}/checkout', [DormitoryController::class, 'checkoutStudent'])->name('assignments.checkout')->middleware('role:Admin');

    Route::post('/utilities', [DormitoryController::class, 'updateUtility'])->name('utilities.update')->middleware('role:Admin');
    Route::post('/bills', [DormitoryController::class, 'generateBill'])->name('bills.store')->middleware('role:Admin');
});
