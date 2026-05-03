<?php

use App\Http\Controllers\Educational\{ExpenseController, ExpenseCategoryController};
use Illuminate\Support\Facades\Route;

Route::prefix('educational/expenses')->name('educational.expenses.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [ExpenseController::class, 'index'])->name('index');
    Route::post('/', [ExpenseController::class, 'store'])->name('store');
    Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
    Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');

    Route::prefix('categories')->name('categories.')->group(function () {
        Route::post('/', [ExpenseCategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [ExpenseCategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [ExpenseCategoryController::class, 'destroy'])->name('destroy');
    });
});
