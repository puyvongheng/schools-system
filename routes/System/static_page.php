<?php
use Inertia\Inertia;
use App\Http\Controllers\Educational\PublicEducationalController;
use App\Http\Controllers\Ecommerce\Customer\SubscriptionController as CustomerSubscriptionController;
use App\Http\Controllers\Ecommerce\Admin\SubscriptionController as AdminSubscriptionController;

Route::get('/about', fn() => Inertia::render('Public/About'))->name('public.about');
Route::get('/contact', fn() => Inertia::render('Public/Contact'))->name('public.contact');
Route::get('/services', fn() => Inertia::render('Public/Services'))->name('public.services');
Route::get('/privacy-policy', fn() => Inertia::render('Public/Privacy'))->name('public.privacy');
Route::get('/majors-explorer', [PublicEducationalController::class, 'majors'])->name('public.majors');
Route::get('/teachers-explorer', [PublicEducationalController::class, 'teachers'])->name('public.teachers');

// ── Subscription / Pricing ──────────────────────────────────────────
Route::get('/upgrade-plan', [CustomerSubscriptionController::class, 'pricingPage'])->name('subscription.pricing');

Route::middleware(['auth'])->group(function () {
    Route::post('/subscription/subscribe',     [CustomerSubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::get('/subscription/my',             [CustomerSubscriptionController::class, 'mySubscriptions'])->name('subscription.my');
    Route::patch('/subscription/{id}/cancel',  [CustomerSubscriptionController::class, 'cancel'])->name('subscription.cancel');
});

// Admin Subscription Management
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/subscriptions',             [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/subscriptions/{id}',        [AdminSubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::patch('/subscriptions/{id}',      [AdminSubscriptionController::class, 'update'])->name('subscriptions.update');
});

Route::get('/theme/custom', fn() => Inertia::render('Theme/costom'));




