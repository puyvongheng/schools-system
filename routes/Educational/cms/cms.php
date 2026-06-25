<?php

use App\Http\Controllers\cms\CmsCategoryController;
use App\Http\Controllers\cms\CmsPostController;
use Illuminate\Support\Facades\Route;

Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('permission:cms.posts.view');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories');
