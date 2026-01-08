<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Services\KHQR\KHQR;

use Illuminate\Support\Facades\URL; // <--- 1. Import This
use Mpdf\Tag\Q;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // for hosting          
        // if ($this->app->environment('production')) {
        //     $this->app->usePublicPath(base_path('../public_html'));
        // }       



        $this->app->singleton(KHQR::class, function ($app) {
            return new KHQR(env("BAKONG_TOKEN"));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {}
}
