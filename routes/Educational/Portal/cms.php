<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cms\{CmsPostController, CmsCategoryController};

Route::resource('cms/posts', CmsPostController::class)->names('cms.posts')->middleware('permission:cms.posts.view');
Route::resource('cms/categories', CmsCategoryController::class)->names('cms.categories')->middleware('permission:cms.categories.view');

