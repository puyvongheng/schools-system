
    <?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\StudentAttendanceController;
use App\Http\Controllers\lms\{LmsPublicController, LmsBookController, LmsCategoryController, LmsLocationController, LmsBorrowController, LmsDashboardController};
        Route::prefix('lms')->name('lms.')->group(function () {
        Route::get('library/Dashboard', [LmsDashboardController::class, 'index'])->name('dashboard')->middleware('role:Admin');
        Route::get('library', [LmsPublicController::class, 'index'])->name('public.index')->middleware('role:Admin');
        Route::get('library/{id}', [LmsPublicController::class, 'show'])->name('public.show')->middleware('role:Admin');
        Route::resource('books', LmsBookController::class)->middleware('role:Admin');
        Route::resource('categories', LmsCategoryController::class)->middleware('role:Admin');
        Route::resource('locations', LmsLocationController::class)->middleware('role:Admin');
        Route::get('borrows/create', [LmsBorrowController::class, 'create'])->name('borrows.create')->middleware('role:Admin');
        Route::get('borrows', [LmsBorrowController::class, 'index'])->name('borrows.index')->middleware('role:Admin');
        Route::post('borrows', [LmsBorrowController::class, 'borrow'])->name('borrows.store')->middleware('role:Admin');
        Route::post('borrows/{id}/return', [LmsBorrowController::class, 'returnBook'])->name('borrows.return')->middleware('role:Admin');
    });

