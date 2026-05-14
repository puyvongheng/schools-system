<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Announcements\AnnouncementController;
Route::group(['middleware' => ['auth']], function () {
    Route::get('/announcements', [AnnouncementController::class, 'index']) ->middleware('permission:academic.announcements.view')->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show']) ->middleware('permission:academic.announcements.view')->name('announcements.show');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])->middleware('permission:create_announcements')->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('permission:create_announcements')->name('announcements.store');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->middleware('permission:edit_announcements')->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->middleware('permission:edit_announcements')->name('announcements.update');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']) ->middleware('permission:delete_announcements')->name('announcements.destroy');
});
