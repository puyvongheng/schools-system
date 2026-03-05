<?php
use Inertia\Inertia;
use App\Http\Controllers\Educational\PublicEducationalController;
use App\Http\Controllers\Ecommerce\SubscriptionController;

Route::get('/about', fn() => Inertia::render('Public/About'))->name('public.about');
Route::get('/contact', fn() => Inertia::render('Public/Contact'))->name('public.contact');
Route::get('/services', fn() => Inertia::render('Public/Services'))->name('public.services');
Route::get('/privacy-policy', fn() => Inertia::render('Public/Privacy'))->name('public.privacy');
Route::get('/majors-explorer', [PublicEducationalController::class, 'majors'])->name('public.majors');
Route::get('/teachers-explorer', [PublicEducationalController::class, 'teachers'])->name('public.teachers');

// ── Subscription / Pricing ──────────────────────────────────────────
Route::get('/upgrade-plan', [SubscriptionController::class, 'pricingPage'])->name('subscription.pricing');

Route::middleware(['auth'])->group(function () {
    Route::post('/subscription/subscribe',     [SubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::get('/subscription/my',             [SubscriptionController::class, 'mySubscriptions'])->name('subscription.my');
    Route::patch('/subscription/{id}/cancel',  [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
});

// Admin Subscription Management
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/subscriptions',             [SubscriptionController::class, 'adminIndex'])->name('subscriptions.index');
    Route::get('/subscriptions/{id}',        [SubscriptionController::class, 'adminShow'])->name('subscriptions.show');
    Route::patch('/subscriptions/{id}',      [SubscriptionController::class, 'adminUpdate'])->name('subscriptions.update');
});

Route::get('/theme/custom', fn() => Inertia::render('Theme/costom'));




