<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cms\{CmsPostController, CmsCategoryController, CmsTagController};

Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('permission:view_cms');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories')->middleware('permission:view_cms');
Route::resource('cms/tags', CmsTagController::class)->names('cms.tags')->middleware('permission:view_cms');
