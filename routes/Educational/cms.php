<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\StudentAttendanceController;
use App\Http\Controllers\cms\{CmsPostController,CmsCategoryController,CmsTagController,CmsPublicController};

Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('role:Admin');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories')->middleware('role:Admin');
Route::resource('cms/tags', CmsTagController::class)->names('cms.tags')->middleware('role:Admin');

Route::get('/news', [CmsPublicController::class, 'index'])->name('public.news');
Route::get('/news/{slug}', [CmsPublicController::class, 'show'])->name('public.news.show');
