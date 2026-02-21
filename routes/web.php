<?php

use Illuminate\Support\Facades\{Route,Auth};
use Inertia\Inertia;
use App\Http\Controllers\Dashboard\{DashboardStudentController,DashboardTeacherController,DashboardController};


Route::get('/dashboard/students', [DashboardStudentController::class, 'index'])->name('dashboard.students');
Route::get('/dashboard/teachers', [DashboardTeacherController::class, 'index'])->middleware(['auth', 'role:Teacher'])->name('dashboard.teachers');
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard');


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






// require __DIR__ . '/index/err.php';
require __DIR__ . '/auth.php';
//  require __DIR__ . '/index/sitemap.php';
// require __DIR__ . '/index/static_page.php';



foreach (glob(__DIR__ . '/Educational/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/Ecommerce/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/System/*.php') as $routeFile) {
    require $routeFile;
}




use App\Http\Controllers\ms\MsMessageController;
 Route::prefix('ms')->name('ms.')->group(function () {
        Route::get('/chat', [MsMessageController::class, 'index'])->name('chat');
        Route::get('/messages/{id}', [MsMessageController::class, 'messages']);
        Route::post('/send', [MsMessageController::class, 'sendMessage']);
        Route::post('/start', [MsMessageController::class, 'startConversation']);
    });

