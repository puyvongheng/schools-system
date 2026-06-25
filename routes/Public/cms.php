<?php

use App\Http\Controllers\cms\CmsPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/news', [CmsPublicController::class, 'index'])->name('public.news');
Route::get('/{year}/{month}/{day}/{slug}', [CmsPublicController::class, 'show'])
    ->name('public.news.show')
    ->where([
        'year' => '[0-9]{4}',
        'month' => '[0-9]{2}',
        'day' => '[0-9]{2}',
    ]);
