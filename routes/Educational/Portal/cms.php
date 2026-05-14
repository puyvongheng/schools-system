<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cms\{CmsPostController, CmsCategoryController, CmsTagController};

Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('permission:academic.cms.view');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories')->middleware('permission:academic.cms.view');
Route::resource('cms/tags', CmsTagController::class)->names('cms.tags')->middleware('permission:academic.cms.view');
