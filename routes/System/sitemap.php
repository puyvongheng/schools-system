<?php

use App\Http\Controllers\SitemapController;
//  for seo 
Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::get('/sitemap-shops-{page}.xml', [SitemapController::class, 'shops'])->where('page', '[0-9]+');
Route::get('/sitemap-products-{page}.xml', [SitemapController::class, 'products'])->where('page', '[0-9]+');
Route::get('/sitemap-general.xml', [SitemapController::class, 'general']);

