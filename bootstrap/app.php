<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\RoleMiddleware;



return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
    web: __DIR__ . '/../routes/web.php',
    commands: __DIR__ . '/../routes/console.php',
    channels: __DIR__ . '/../routes/channels.php',
    health: '/up',
    api: __DIR__ . '/../routes/api.php', // ✅ បន្ថែមនេះបើអ្នកប្រើ API routes

)

    // បន្ថែម middleware ទៅ web group, run រៀងរាល់ web request
    ->withMiddleware(function (Middleware $middleware): void {

    $middleware->web(append: [
        \App\Http\Middleware\HandleInertiaRequests::class,
        \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        // \App\Http\Middleware\CheckSystemHealth::class,   // ✅ FIXED HERE
    ]);


    // ដាក់ឈ្មោះកាត់ (alias) middleware ដើម្បីងាយប្រើin routes
    $middleware->alias([
        'capacity'  => \App\Http\Middleware\CheckSystemCapacity::class,   // ✅ FIXED HERE

        'role' => RoleMiddleware::class,
        // 'permission' => \Spatie\Permission\Middlewares\PermissionMiddleware::class,
        // 'role_or_permission' => \Spatie\Permission\Middlewares\RoleOrPermissionMiddleware::class,
    ]);

    // ✅ API middleware stack (with Sanctum)
    $middleware->api(prepend: [
        \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,

    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {})->create();
