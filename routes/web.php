<?php

use Illuminate\Support\Facades\{Route,Auth};
use Inertia\Inertia;
use App\Http\Controllers\Dashboard\{DashboardStudentController,DashboardTeacherController,DashboardController,DashboardParentController};


Route::get('/dashboard/students', [DashboardStudentController::class, 'index'])->name('dashboard.students');
Route::get('/dashboard/teachers', [DashboardTeacherController::class, 'index'])->middleware(['auth', 'role:Teacher'])->name('dashboard.teachers');
Route::get('/dashboard/parents', [DashboardParentController::class, 'index'])->middleware(['auth', 'role:Parent'])->name('dashboard.parents');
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

    $user = Auth::user();

    // បង្រួម Logic ឱ្យខ្លី និងឆែក Role ជាចម្បង
    if ($user->hasRole('Admin')) {
        return redirect()->route('dashboard');
    }

    if ($user->hasRole('Accountant')) {
        return redirect('studentpayments');
    }

    if ($user->hasRole('Teacher')) {
        return redirect()->route('dashboard.teachers');
    }
    
    if ($user->hasRole('Student')) {
        return redirect()->route('dashboard.students');
    }

    if ($user->hasRole('Parent')) {
        return redirect()->route('dashboard.parents');
    }

    return redirect()->route('login'); // បើអត់មាន Role អ្វីទាំងអស់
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

