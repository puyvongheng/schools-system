<?php

// Define signal constants for Windows if they are not available (since pcntl is missing)
if (! defined('SIGINT')) {
    define('SIGINT', 2);
}
if (! defined('SIGTERM')) {
    define('SIGTERM', 15);
}
if (! defined('SIGHUP')) {
    define('SIGHUP', 1);
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        api: __DIR__.'/../routes/api.php', // ✅ បន្ថែមនេះបើអ្នកប្រើ API routes
    )
    // បន្ថែម middleware ទៅ web group, run រៀងរាល់ web request
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->redirectTo(
            users: function ($request) {
                $user = $request->user();

                if ($user) {
                    // ទាញយកផ្លូវលំនាំដើមតាម Level ខ្ពស់ជាងគេរបស់ Role (ឧទាហរណ៍៖ /dashboard/teachers)
                    $defaultRoute = $user->roles()
                        ->whereNotNull('default_route')
                        ->orderBy('level', 'desc')
                        ->first()?->default_route;

                    return $defaultRoute ?? '/dashboard';
                }

                return '/dashboard';
            }
        );

        $middleware->web(prepend: [
            \App\Http\Middleware\FixSignedUrl::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\UpdateUserLastSeen::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            // \App\Http\Middleware\AntiSpamMiddleware::class,
        ]);

        $middleware->api(prepend: [
            \App\Http\Middleware\SetLocale::class,
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            // \App\Http\Middleware\AntiSpamMiddleware::class,
        ]);

        // ១. ដោះលែង CSRF សម្រាប់តេស្តក្នុង App
        $middleware->validateCsrfTokens(except: [
            '/*', // បើកសិទ្ធិគ្រប់ Route ទាំងអស់ (សម្រាប់តែពេលតេស្ត App ប៉ុណ្ណោះ)
            // ឬបញ្ជាក់ជាក់លាក់៖ 'login', 'register', 'logout'
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->trustProxies(at: '*');

    })->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Routing\Exceptions\InvalidSignatureException $e) {
            return \Inertia\Inertia::render('Errors/Forbidden', [
                'message' => 'តំណភ្ជាប់ផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវ ឬហួសសុពលភាព។ (Invalid or expired verification link.)',
            ])->toResponse(request())->setStatusCode(403);
        });
    })->create();
