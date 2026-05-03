<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cms\CmsPublicController;

Route::get('/news', [CmsPublicController::class, 'index'])->name('public.news');
Route::get('/news/{slug}', [CmsPublicController::class, 'show'])->name('public.news.show');
