<?php

use Inertia\Inertia;




// Public Pages
Route::get('/about', fn() => Inertia::render('Public/About'))->name('public.about');
Route::get('/contact', fn() => Inertia::render('Public/Contact'))->name('public.contact');
Route::get('/services', fn() => Inertia::render('Public/Services'))->name('public.services');
Route::get('/privacy-policy', fn() => Inertia::render('Public/Privacy'))->name('public.privacy');


// Public Educational Explorer
Route::get('/majors-explorer', [\App\Http\Controllers\Educational\PublicEducationalController::class, 'majors'])->name('public.majors');
Route::get('/teachers-explorer', [\App\Http\Controllers\Educational\PublicEducationalController::class, 'teachers'])->name('public.teachers');




Route::get('/upgrade-plan', fn() => Inertia::render('Ecommerce/UpgradePlan'));
Route::get('/theme/custom', fn() => Inertia::render('Theme/costom'));



