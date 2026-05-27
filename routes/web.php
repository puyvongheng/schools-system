<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\DashboardParentController;
use App\Http\Controllers\Dashboard\DashboardStudentController;
use App\Http\Controllers\Dashboard\DashboardTeacherController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    // Guest: render the public Welcome page
    if (! Auth::check()) {
        return Inertia::render('Public/Welcome/Welcome', [

            // ទិន្នន័យ static ចេញភ្លាមៗ (ពឹងលើ Route helper ប៉ុណ្ណោះ)
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),

            // ✅ Async: posts ចេញក្រោយ shell render ហើយ (ជួយឱ្យទំព័រលេចចេញភ្លាមៗ)
            'posts' => Inertia::defer(fn () => Cache::remember(
                'welcome_posts',
                now()->addMinutes(10),
                fn () => \App\Models\cms\CmsPost::query()
                    ->with('category')
                    ->where('status', 'published')
                    ->orderByDesc('is_featured')
                    ->latest()
                    ->take(3)
                    ->get()
            )
            ),

            // ✅ Async: slideshows ចេញក្រោយ shell render ហើយ
            'slideshows' => Inertia::defer(
                fn () => \App\Models\Content\Slideshow::getPublicSlides()
            ),

        ])->withViewData([
            'meta_title' => 'ទំព័រដើម',
            'meta_description' => 'សាកលវិទ្យាល័យជាតិមានជ័យ (National Meanchey University - NMU) គឺជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ ផ្ដល់ជូនការបណ្ដុះបណ្ដាលកម្រិតបរិញ្ញាបត្ររង បរិញ្ញាបត្រ និងបរិញ្ញាបត្រជាន់ខ្ពស់ ប្រកបដោយគុណភាព និងសមត្ថភាពខ្ពស់។',
            'seo_body' => '<h1>សាកលវិទ្យាល័យជាតិមានជ័យ (National Meanchey University)</h1><p>ស្វាគមន៍មកកាន់សាកលវិទ្យាល័យជាតិមានជ័យ ដែលជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ។ យើងផ្តល់ជូនការអប់រំប្រកបដោយគុណភាព ដើម្បីអនាគតដ៏ភ្លឺស្វាងរបស់អ្នក។</p>',
        ]);
    }

    // Authenticated: redirect to the role's default_route
    $user = Auth::user();
    // 🔥 ទាញយកផ្ទាល់ភ្លាមៗ (មិនប្រើ Defer ទេ) តាមរយៈលក្ខខណ្ឌ Level ពីធំទៅតូច
    $defaultRoute = $user->roles()
        ->orderBy('level', 'desc')
        ->whereNotNull('default_route')
        ->first()?->default_route;

    return redirect($defaultRoute ?? '/dashboard');
})->name('welcome');

Route::get('/sitemap.xml', [\App\Http\Controllers\Public\SitemapController::class, 'index']);

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard/students', [DashboardStudentController::class, 'index'])->name('dashboard.students');
    Route::get('/dashboard/teachers', [DashboardTeacherController::class, 'index'])->middleware(['role:Teacher'])->name('dashboard.teachers');
    Route::get('/dashboard/teachers/evaluations', [DashboardTeacherController::class, 'myEvaluation'])->middleware(['role:Teacher'])->name('dashboard.teachers.evaluation');
    Route::get('/dashboard/parents', [DashboardParentController::class, 'index'])->middleware(['role:Parent'])->name('dashboard.parents');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard');
    Route::post('/dashboard/pdf', [DashboardController::class, 'pdf'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard.pdf');
    Route::get('/dashboard/tuition-fee-distribution', [DashboardController::class, 'tuitionFeeDistribution'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard.tuition.distribution');
    Route::get('/dashboard/curriculum-distribution', [DashboardController::class, 'curriculumDistribution'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard.curriculum.distribution');
    Route::get('/dashboard/curriculum-distribution/timetable', [DashboardController::class, 'curriculumTimetableDistribution'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard.curriculum.timetable.distribution');
    Route::get('/dashboard/financial-distribution', [DashboardController::class, 'financialDistribution'])->middleware(['role:Admin|Accountant|Super-Admin|Department Admin|AcademicManager'])->name('dashboard.financial.distribution');
    Route::get('/portal', [\App\Http\Controllers\Portal\PortalController::class, 'index'])->name('portal');
});

require __DIR__.'/auth.php';
Route::any('/telegram/webhook', [\App\Http\Controllers\Notifications\TelegramWebhookController::class, 'handleTelegramWebhook']);
Route::get('/admin/config-telegram-bot/{domain?}', [\App\Http\Controllers\Notifications\TelegramWebhookController::class, 'setWebhook'])
    ->middleware(['auth', 'role:Admin|Super-Admin'])
    ->name('admin.config.telegram');
foreach (glob(__DIR__.'/Public/*.php') as $routeFile) {
    require $routeFile;
}

// --- Dynamic Route Loading (Educational Module) ---
$educationalPath = __DIR__.'/Educational';
if (is_dir($educationalPath)) {
    $it = new RecursiveDirectoryIterator($educationalPath);
    foreach (new RecursiveIteratorIterator($it) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            require $file->getPathname();
        }
    }
}

Route::middleware(['auth', 'verified'])->group(function () {
    foreach (glob(__DIR__.'/Ecommerce/*.php') as $routeFile) {
        require $routeFile;
    }
    foreach (glob(__DIR__.'/System/*.php') as $routeFile) {
        require $routeFile;
    }

    foreach (glob(__DIR__.'/Financial/*.php') as $routeFile) {
        require $routeFile;
    }

    foreach (glob(__DIR__.'/teachers/*.php') as $routeFile) {
        require $routeFile;
    }

    foreach (glob(__DIR__.'/students/*.php') as $routeFile) {
        require $routeFile;
    }
});

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

Route::get('/test-bunny', function () {
    $storageZone = 'koykoy';
    $accessKey = 'ea462d53-beaf-4e37-8eb0d292e644-bca6-460e';
    // ១. ទីតាំង File ក្នុងកុំព្យូទ័ររបស់បង (Local Path)
    $localFilePath = 'E:\laravel\laravel _vue\New folder\myapp\storage\logs\laravel.log';
    // ២. ឈ្មោះដែលចង់ឱ្យបង្ហាញនៅលើ Bunny.net (Remote Name)
    // យើងប្រើ basename() ដើម្បីយកតែឈ្មោះ "laravel.log" មិនយក Path វែងៗមកជាមួយទេ
    $remoteFileName = 'logs/'.basename($localFilePath);

    // ៣. អានខ្លឹមសារក្នុង File នោះមកប្រើ
    if (! File::exists($localFilePath)) {
        return 'រកមិនឃើញ File នៅក្នុងម៉ាស៊ីនបងទេ៖ '.$localFilePath;
    }
    $fileContent = File::get($localFilePath);
    // ៤. ផ្ញើទៅ Bunny
    $response = Http::withoutVerifying()
        ->withHeaders([
            'AccessKey' => $accessKey,
            'Content-Type' => 'application/octet-stream',
        ])
        ->withBody($fileContent, 'text/plain')
        ->put("https://ny.storage.bunnycdn.com/{$storageZone}/{$remoteFileName}");

    if ($response->successful()) {
        return 'ជោគជ័យ! File ត្រូវបាន Copy ពីម៉ាស៊ីនបងទៅដល់ Bunny ហើយ។';
    }

    return 'នៅតែបរាជ័យ: Status '.$response->status().' - '.$response->body();
});
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Notifications\NotificationTestController;

Route::get('/test-notification', [NotificationTestController::class, 'send']);
Route::get(
    '/test-realtime',
    function () {
        $user = auth()->user();
        if (! $user) {
            return 'Login first';
        }
        broadcast(new \App\Events\SystemNotificationEvent(
            $user->id,
            'test',
            ['title' => 'Direct Test', 'message' => 'This bypasses the queue!']
        ));

        return response()->json([
            'status' => 'success',
            'message' => 'Event broadcasted successfully',
        ]);
    }
)->middleware('auth');

use Illuminate\Support\Facades\Broadcast;

Route::middleware('auth')->group(function () {
    Broadcast::routes();
    Route::post('/notifications/settings', [NotificationController::class, 'updateSettings']);
    Route::post('/notifications/subscription', [NotificationController::class, 'updateSubscription']);
    Route::get('/notifications/vapid-key', [NotificationController::class, 'vapidPublicKey']);

    Route::get('/payment-methods-list', function () {
        return \App\Models\Payment\PaymentMethod::where('status', true)->get();
    });
});
