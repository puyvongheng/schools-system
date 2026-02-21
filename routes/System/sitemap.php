<?php

//  for seo 
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index']);
Route::get('/sitemap-shops-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'shops'])->where('page', '[0-9]+');
Route::get('/sitemap-products-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'products'])->where('page', '[0-9]+');
Route::get('/sitemap-general.xml', [\App\Http\Controllers\SitemapController::class, 'general']);

