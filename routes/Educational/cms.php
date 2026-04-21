<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cms\{CmsPostController, CmsCategoryController, CmsTagController, CmsPublicController};
Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('permission:view_cms');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories')->middleware('permission:view_cms');
Route::resource('cms/tags', CmsTagController::class)->names('cms.tags')->middleware('permission:view_cms');
Route::get('/news', [CmsPublicController::class, 'index'])->name('public.news');
Route::get('/news/{slug}', [CmsPublicController::class, 'show'])->name('public.news.show');
