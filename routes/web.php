<?php
use Inertia\Inertia;
use Illuminate\Support\Facades\{Route, Auth};
use App\Http\Controllers\Dashboard\{DashboardStudentController, DashboardTeacherController, DashboardController, DashboardParentController};
Route::get('/dashboard/students', [DashboardStudentController::class, 'index'])->name('dashboard.students');
Route::get('/dashboard/teachers', [DashboardTeacherController::class, 'index'])->middleware(['auth', 'role:Teacher'])->name('dashboard.teachers');
Route::get('/dashboard/parents', [DashboardParentController::class, 'index'])->middleware(['auth', 'role:Parent'])->name('dashboard.parents');
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard');
Route::get('/dashboard/tuition-fee-distribution', [DashboardController::class, 'tuitionFeeDistribution'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard.tuition.distribution');
Route::get('/dashboard/curriculum-distribution', [DashboardController::class, 'curriculumDistribution'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard.curriculum.distribution');
Route::get('/dashboard/curriculum-distribution/timetable', [DashboardController::class, 'curriculumTimetableDistribution'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard.curriculum.timetable.distribution');
Route::get('/dashboard/financial-distribution', [DashboardController::class, 'financialDistribution'])->middleware(['auth', 'role:Admin|Accountant'])->name('dashboard.financial.distribution');

Route::get('/', function () {
    if (!Auth::check()) {
        return Inertia::render('Public/Welcome/Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'posts' => \App\Models\cms\CmsPost::with('categories')
                ->where('status', 'published')
                ->latest()
                ->take(3)
                ->get()
        ]);
    }

    $user = Auth::user();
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


    return Inertia::render('Public/Welcome/Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'posts' => \App\Models\cms\CmsPost::with('categories')
            ->where('status', 'published')
            ->latest()
            ->take(3)
            ->get()
    ]);
})->name('welcome');

require __DIR__ . '/auth.php';

foreach (glob(__DIR__ . '/Educational/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/Ecommerce/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/System/*.php') as $routeFile) {
    require $routeFile;
}
foreach (glob(__DIR__ . '/Financial/*.php') as $routeFile) {
    require $routeFile;
}

Route::any('/telegram/webhook', [\App\Http\Controllers\Notifications\TelegramWebhookController::class, 'handleTelegramWebhook']);
use App\Http\Controllers\ms\MsMessageController;
Route::prefix('ms')->name('ms.')->group(function () {
    Route::get('/chat', [MsMessageController::class, 'index'])->name('chat');
    Route::get('/messages/{id}', [MsMessageController::class, 'messages']);
    Route::post('/send', [MsMessageController::class, 'sendMessage']);
    Route::post('/start', [MsMessageController::class, 'startConversation']);
});



Route::get('/myTranscript', [\App\Http\Controllers\Educational\Score\TranscriptController::class, 'myTranscript'])
    ->middleware(['auth'])
    ->name('transcript.myTranscript');

Route::get('/myAttendance', [\App\Http\Controllers\Educational\Student\StudentAttendanceController::class, 'myAttendance'])
    ->middleware(['auth'])
    ->name('student.myAttendance');

Route::get('/myTimetables', [\App\Http\Controllers\Educational\Student\StudentTimetableController::class, 'myTimetables'])
    ->middleware(['auth'])
    ->name('student.myTimetables');

Route::get('/myTimetables_teachers', [\App\Http\Controllers\Educational\Teacher\TeacherTimetableController::class, 'myTimetables'])
    ->middleware(['auth'])
    ->name('teacher.myTimetables');

