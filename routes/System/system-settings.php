<?php
use App\Http\Controllers\Finance\PaymentMethodController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
// គ្រប់គ្រងវិធីសាស្ត្របង់ប្រាក់
Route::resource('payment-methods', PaymentMethodController::class)->middleware('role:Admin');
Route::patch('payment-methods/{paymentMethod}/status', [PaymentMethodController::class, 'updateStatus'])->name('payment-methods.update-status')->middleware('role:Admin');
Route::get('/sessionspage', fn() => Inertia::render('sessions'));
Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
Route::get('/sessions/{id}', [SessionController::class, 'show'])->name('sessions.show');
Route::delete('/sessions/{id}', [SessionController::class, 'destroy'])->name('sessions.destroy');
Route::delete('/sessions', [SessionController::class, 'clearAll'])->name('sessions.clear-all');
Route::get('/LoginHistory', [SessionController::class, 'LoginHistory'])->name('sessions.login-history');

use App\Http\Controllers\System\SystemMonitorController;
Route::get('/system/control', [SystemMonitorController::class, 'index'])->name('system.control');
// Route::get('/system/activity', [SystemMonitorController::class, 'activityLogs'])->name('system.activity');
Route::get('/system/errors', [SystemMonitorController::class, 'errorIntelligence'])->name('system.errors');
Route::get('/system/env', [SystemMonitorController::class, 'appEnvironment'])->name('system.env');
Route::get('/system/routes', [SystemMonitorController::class, 'routesList'])->name('system.routes');
Route::get('/system/readme', [SystemMonitorController::class, 'readme'])->name('system.readme');
Route::get('/system/docs', [SystemMonitorController::class, 'documents'])->name('system.docs');
Route::delete('/system/logs', [SystemMonitorController::class, 'clearLogs'])->name('system.logs.clear');
Route::delete('/system/errors/delete', [SystemMonitorController::class, 'deleteErrorLog'])->name('system.errors.delete');
Route::post('/system/command', [SystemMonitorController::class, 'runCommand'])->name('system.command.run');
Route::get('/system/failed-jobs', [SystemMonitorController::class, 'failedJobs'])->name('system.failed-jobs');
Route::post('/system/failed-jobs/retry-all', [SystemMonitorController::class, 'retryAllFailedJobs'])->name('system.failed-jobs.retry-all');
Route::delete('/system/failed-jobs/clear-all', [SystemMonitorController::class, 'clearAllFailedJobs'])->name('system.failed-jobs.clear-all');
Route::post('/system/failed-jobs/{id}/retry', [SystemMonitorController::class, 'retryJob'])->name('system.failed-jobs.retry');
Route::delete('/system/failed-jobs/{id}', [SystemMonitorController::class, 'deleteJob'])->name('system.failed-jobs.delete');
Route::middleware(['auth'])->group(
    function () {
        Route::get('/my-sessions', [SessionController::class, 'mySessions'])->name('my-sessions');
        Route::get('/my-sessionspage', [SessionController::class, 'index'])->name('my-sessions-page');
    }
);

