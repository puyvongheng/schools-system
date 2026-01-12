<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


Route::get('/dashboard/students', [\App\Http\Controllers\Dashboard\DashboardStudentController::class, 'index'])->name('dashboard.students');
Route::get('/dashboard', [\App\Http\Controllers\Dashboard\DashboardController::class, 'index'])->middleware(['auth', 'role:Admin|Teacher'])->name('dashboard');



Route::get('/', function () {

    if (!Auth::check()) {
        return Inertia::render('Welcome', [
            'canLogin'    => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
    /** @var \App\Models\User $user */
    $user = Auth::user();
    return match (true) {
        method_exists($user, 'student') && $user->student()->exists() => redirect()->route('dashboard.students'),
        method_exists($user, 'hasRole') && $user->hasRole('Admin') => redirect()->route('dashboard'),

        // method_exists($user, 'hasRole') && $user->hasRole('Teacher') => redirect()->route('dashboard'),
        default => redirect()->route('register.index'),
    };
});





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
    Route::resource('brands', \App\Http\Controllers\System\BrandController::class);
    Route::resource('payment-methods', \App\Http\Controllers\Finance\PaymentMethodController::class);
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









Route::get('/chat', fn() => Inertia::render('Chat'));
Route::get('/send', [\App\Http\Controllers\ChatController::class, 'send']);
Route::middleware(['auth'])->group(function () {
    Route::get('/messenger', [\App\Http\Controllers\Mesger\MessengerController::class, 'index'])->name('messenger.index');
    // Private chat
    Route::get('/messenger/open/{id}', [\App\Http\Controllers\Mesger\MessengerController::class, 'openChat']);
    // Group chat
    Route::post('/messenger/group/create', [\App\Http\Controllers\Mesger\MessengerController::class, 'createGroup']);
    Route::get('/messenger/group/{id}', [\App\Http\Controllers\Mesger\MessengerController::class, 'openGroup']);
    Route::post('/messenger/group/invite', [\App\Http\Controllers\Mesger\MessengerController::class, 'inviteToGroup']);
    // Send message
    Route::post('/messenger/send', [\App\Http\Controllers\Mesger\MessengerController::class, 'sendMessage']);
    Route::post('/messenger/message/edit', [\App\Http\Controllers\Mesger\MessengerController::class, 'editMessage']);
    Route::post('/messenger/message/delete', [\App\Http\Controllers\Mesger\MessengerController::class, 'deleteMessage']);
    Route::post('/messenger/group/rename', [\App\Http\Controllers\Mesger\MessengerController::class, 'renameGroup']);
    Route::post('/messenger/group/leave', [\App\Http\Controllers\Mesger\MessengerController::class, 'leaveGroup']);
    Route::post('/messenger/group/delete', [\App\Http\Controllers\Mesger\MessengerController::class, 'deleteGroup']);
    Route::post('/messenger/group/remove-member', [\App\Http\Controllers\Mesger\MessengerController::class, 'removeMember']);
});








// Company Info Group
Route::prefix('company-info')->group(function () {
    Route::inertia('/about-us', 'company-info/about-us')->name('about-us');
    Route::inertia('/privacy-policy', 'company-info/privacy-policy')->name('privacy-policy');
});
// Customer Care Group
Route::prefix('customer-care')->group(function () {
    Route::inertia('/contact-us', 'customer-care/contact-us')->name('contact-us');
    Route::inertia('/help-center', 'customer-care/help-center')->name('help-center');
});

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index']);
Route::get('/sitemap-shops-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'shops'])->where('page', '[0-9]+');
Route::get('/sitemap-products-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'products'])->where('page', '[0-9]+');
Route::get('/sitemap-general.xml', [\App\Http\Controllers\SitemapController::class, 'general']);





Route::post('/userinformation', [\App\Http\Controllers\UserInformationController::class, 'store']);
Route::get('/userinformation/{userInformation}', [\App\Http\Controllers\UserInformationController::class, 'show']);

Route::put('/userinformation/{userInformation}', [\App\Http\Controllers\UserInformationController::class, 'update']);
