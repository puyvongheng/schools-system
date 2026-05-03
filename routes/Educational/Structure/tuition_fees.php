<?php

use App\Http\Controllers\Educational\structure\TuitionFeeController;
use Illuminate\Support\Facades\Route;

Route::prefix('educational/structure')->name('educational.structure.')->middleware(['auth', 'role:Admin|Accountant', 'can:view_structure'])->group(function () {
    Route::get('tuition-fees/export-pdf', [TuitionFeeController::class, 'pdf'])->name('tuition-fees.pdf');
    Route::post('tuition-fees/clone', [TuitionFeeController::class, 'clone'])->name('tuition-fees.clone');
    Route::post('tuition-fees/check-clone', [TuitionFeeController::class, 'checkClone'])->name('tuition-fees.check-clone');
    Route::resource('tuition-fees', TuitionFeeController::class);
});
