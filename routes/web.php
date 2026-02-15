<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


Route::get('/dashboard/students', [\App\Http\Controllers\Dashboard\DashboardStudentController::class, 'index'])->name('dashboard.students');
Route::get('/dashboard/teachers', [\App\Http\Controllers\Dashboard\DashboardTeacherController::class, 'index'])->middleware(['auth', 'role:Teacher'])->name('dashboard.teachers');
Route::get('/dashboard', [\App\Http\Controllers\Dashboard\DashboardController::class, 'index'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard');



Route::get('/', function () {

    if (!Auth::check()) {
        return Inertia::render('Welcome', [
            'canLogin'    => Route::has('login'),
            'canRegister' => Route::has('register'),
            'posts' => \App\Models\cms\CmsPost::with('categories')
                        ->where('status', 'published')
                        ->latest()
                        ->take(3)
                        ->get()
        ]);
    }
    /** @var \App\Models\User $user */
    $user = Auth::user();
    return match (true) {
        method_exists($user, 'student') && $user->student()->exists() => redirect()->route('dashboard.students'),
        method_exists($user, 'teacher') && $user->teacher()->exists() => redirect()->route('dashboard.teachers'),
        method_exists($user, 'hasRole') && $user->hasRole('Admin') => redirect()->route('dashboard'),
        method_exists($user, 'hasRole') && $user->hasRole('Accountant') => redirect('studentpayments'),

        method_exists($user, 'hasRole') && $user->hasRole('Teacher') => redirect()->route('dashboard.teachers'),
        default => redirect()->route('register.index'),
    };
})->name('welcome');





require __DIR__ . '/index/err.php';
require __DIR__ . '/auth.php';
Route::middleware('auth')->group(function () {
    require __DIR__ . '/index/Permissions.php';
    require __DIR__ . '/index/system-settings.php';
    require __DIR__ . '/index/profile.php';
});

foreach (glob(__DIR__ . '/Educational/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/Ecommerce/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/System/*.php') as $routeFile) {
    require $routeFile;
}





Route::get('/dashboard/summary', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'summary']);
Route::get('/dashboard/total-users', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'totalUsers']);
Route::get('/dashboard/online-users', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'onlineUsers']);
Route::get('/dashboard/traffic-today', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'trafficToday']);
Route::get('/dashboard/traffic-month', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'trafficThisMonth']);
Route::get('/dashboard/traffic-realtime', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'trafficRealtime']);
Route::get('/dashboard/system-health', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'systemHealth']);

Route::get('/dashboard/total-balance', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'totalBalance']);
Route::get('/dashboard/ecommerce-stats', [\App\Http\Controllers\Dashboard\DashboardSummaryController::class, 'ecommerceStats']);





Route::get('/upgrade-plan', fn() => Inertia::render('Ecommerce/UpgradePlan'));
Route::get('/theme/custom', fn() => Inertia::render('Theme/costom'));



Route::middleware(['auth', 'role:Admin'])->group(function () {
    // Route::resource('brands', \App\Http\Controllers\System\BrandController::class);
    Route::resource('payment-methods', \App\Http\Controllers\Finance\PaymentMethodController::class);

    // 🔁 update status only
    Route::patch(
        'payment-methods/{paymentMethod}/status',
        [\App\Http\Controllers\Finance\PaymentMethodController::class, 'updateStatus']
    )->name('payment-methods.update-status');

    
    Route::get('/sessionspage', fn() =>  Inertia::render('sessions'));
    Route::get('/sessions', [\App\Http\Controllers\SessionController::class, 'index']);
    Route::get('/sessions/{id}', [\App\Http\Controllers\SessionController::class, 'show']);
    Route::delete('/sessions/{id}', [\App\Http\Controllers\SessionController::class, 'destroy']);
    Route::delete('/sessions', [\App\Http\Controllers\SessionController::class, 'clearAll']); // optional
    Route::get('/LoginHistory', [\App\Http\Controllers\SessionController::class, 'LoginHistory']);
    Route::get('/system/control', fn() => Inertia::render('System/SystemControl'));







    // Load all settings
    Route::get('/system/settings', [\App\Http\Controllers\SystemController::class, 'settings']);
    // Update a setting
    Route::post('/system/settings/update', [\App\Http\Controllers\SystemController::class, 'updateSetting']);
    // Active session count
    Route::get('/system/active-sessions', [\App\Http\Controllers\SystemController::class, 'activeSessions']);
    // Limit: check capacity
    Route::post('/system/check-capacity', [\App\Http\Controllers\SystemController::class, 'checkCapacity']);
    // Limit: global throttle
    Route::post('/system/check-global', [\App\Http\Controllers\SystemController::class, 'checkGlobalLimit']);
    // Block bad users
    Route::post('/system/check-abuse', [\App\Http\Controllers\SystemController::class, 'checkAbuse']);
    // Clean idle sessions
    Route::post('/system/clean-idle', [\App\Http\Controllers\SystemController::class, 'cleanIdleSessions']);
    // Clean guest (no user) sessions
    Route::post('/system/clean-guest', [\App\Http\Controllers\SystemController::class, 'cleanGuestSessions']);

    // CMS Routes
    Route::resource('cms/posts', \App\Http\Controllers\cms\CmsPostController::class)->names('cms.posts');
    Route::resource('cms/categories', \App\Http\Controllers\cms\CmsCategoryController::class)->names('cms.categories');
    Route::resource('cms/tags', \App\Http\Controllers\cms\CmsTagController::class)->names('cms.tags');

    // LMS Routes
    Route::prefix('lms')->name('lms.')->group(function () {
        // Public Library Browser
        Route::get('library', [\App\Http\Controllers\lms\LmsPublicController::class, 'index'])->name('public.index');
        Route::get('library/{id}', [\App\Http\Controllers\lms\LmsPublicController::class, 'show'])->name('public.show');

        Route::resource('books', \App\Http\Controllers\lms\LmsBookController::class);
        Route::resource('categories', \App\Http\Controllers\lms\LmsCategoryController::class);
        Route::resource('locations', \App\Http\Controllers\lms\LmsLocationController::class);
        Route::get('borrows/create', [\App\Http\Controllers\lms\LmsBorrowController::class, 'create'])->name('borrows.create');
        Route::get('borrows', [\App\Http\Controllers\lms\LmsBorrowController::class, 'index'])->name('borrows.index');
        Route::post('borrows', [\App\Http\Controllers\lms\LmsBorrowController::class, 'borrow'])->name('borrows.store');
        Route::post('borrows/{id}/return', [\App\Http\Controllers\lms\LmsBorrowController::class, 'returnBook'])->name('borrows.return');
    });

    
    // MS (Messaging) Routes
    Route::prefix('ms')->name('ms.')->group(function () {
        Route::get('/chat', [\App\Http\Controllers\ms\MsMessageController::class, 'index'])->name('chat');
        Route::get('/messages/{id}', [\App\Http\Controllers\ms\MsMessageController::class, 'messages']);
        Route::post('/send', [\App\Http\Controllers\ms\MsMessageController::class, 'sendMessage']);
        Route::post('/start', [\App\Http\Controllers\ms\MsMessageController::class, 'startConversation']);
    });
});



Route::middleware(['auth'])->group(
    function () {
        Route::get('/my-sessions', [\App\Http\Controllers\SessionController::class, 'mySessions']);
        Route::get('/my-sessionspage', fn() => Inertia::render('mySessions'));
    }
);





Route::prefix('geo')->group(function () {
    Route::get('/provinces', [\App\Http\Controllers\System\CambodiaGeographyController::class, 'provinces']);
    Route::get('/districts/{province_code}', [\App\Http\Controllers\System\CambodiaGeographyController::class, 'districts']);
    Route::get('/communes/{district_code}', [\App\Http\Controllers\System\CambodiaGeographyController::class, 'communes']);
    Route::get('/villages/{commune_code}', [\App\Http\Controllers\System\CambodiaGeographyController::class, 'villages']);
});








Route::middleware('auth:sanctum')->group(function () {
    Route::get('/wallet', [\App\Http\Controllers\Finance\WalletController::class, 'showMyWallet']);
    Route::get('/wallet/topup', [\App\Http\Controllers\Finance\WalletController::class, 'generateTopupQr']);
    Route::get('/wallet/topup/check/{md5}', [\App\Http\Controllers\Finance\WalletController::class, 'checkTopupStatus']);
    Route::get('/wallet/transactions', [\App\Http\Controllers\Finance\WalletController::class, 'showMyTransactions']);
    Route::post('/wallet/topup/cancel', [\App\Http\Controllers\Finance\WalletController::class, 'cancelTopup']);

    // Admin
    Route::get('/admin/transactions', [\App\Http\Controllers\Finance\WalletController::class, 'showAllTransactions']);
    Route::get("/qr/create", [\App\Http\Controllers\Finance\PaymentController::class, "create"]);
    Route::get("/qr/status/{md5}", [\App\Http\Controllers\Finance\PaymentController::class, "check"]);
});






Route::middleware('auth')->group(function () {
    Route::get('/notifications/{id}', [\App\Http\Controllers\Notifications\NotificationController::class, 'show']); // modal detail API
    Route::get('/notifications', [\App\Http\Controllers\Notifications\NotificationController::class, 'pageIndex'])->name('notifications.index');
});
Route::get('/test-notification', [\App\Http\Controllers\Notifications\NotificationTestController::class, 'send']);
















// Public Pages
Route::get('/about', fn() => Inertia::render('Public/About'))->name('public.about');
Route::get('/contact', fn() => Inertia::render('Public/Contact'))->name('public.contact');
Route::get('/services', fn() => Inertia::render('Public/Services'))->name('public.services');
Route::get('/privacy-policy', fn() => Inertia::render('Public/Privacy'))->name('public.privacy');



//  for seo 
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index']);
Route::get('/sitemap-shops-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'shops'])->where('page', '[0-9]+');
Route::get('/sitemap-products-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'products'])->where('page', '[0-9]+');
Route::get('/sitemap-general.xml', [\App\Http\Controllers\SitemapController::class, 'general']);




// Public CMS Routes
Route::get('/news', [\App\Http\Controllers\cms\CmsPublicController::class, 'index'])->name('public.news');
Route::get('/news/{slug}', [\App\Http\Controllers\cms\CmsPublicController::class, 'show'])->name('public.news.show');

// Public Educational Explorer
Route::get('/majors-explorer', [\App\Http\Controllers\Educational\PublicEducationalController::class, 'majors'])->name('public.majors');
Route::get('/teachers-explorer', [\App\Http\Controllers\Educational\PublicEducationalController::class, 'teachers'])->name('public.teachers');

Route::post('/userinformation', [\App\Http\Controllers\UserInformationController::class, 'store']);
Route::get('/userinformation/{userInformation}', [\App\Http\Controllers\UserInformationController::class, 'show']);
Route::put('/userinformation/{userInformation}', [\App\Http\Controllers\UserInformationController::class, 'update']);
