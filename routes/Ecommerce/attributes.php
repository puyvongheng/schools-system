<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ecommerce\Admin\AttributeController;
Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::get('/attributes',                         [AttributeController::class, 'index'])->name('attributes.index');
    Route::get('/attributes/list',                    [AttributeController::class, 'listJson'])->name('attributes.list');
    Route::post('/attributes',                        [AttributeController::class, 'store'])->name('attributes.store');
    Route::put('/attributes/{id}',                    [AttributeController::class, 'update'])->name('attributes.update');
    Route::delete('/attributes/{id}',                 [AttributeController::class, 'destroy'])->name('attributes.destroy');
    Route::post('/attributes/{attribute}/values',     [AttributeController::class, 'storeValue'])->name('attributes.values.store');
    Route::put('/attributes/values/{id}',             [AttributeController::class, 'updateValue'])->name('attributes.values.update');
    Route::delete('/attributes/values/{id}',          [AttributeController::class, 'destroyValue'])->name('attributes.values.destroy');
});
