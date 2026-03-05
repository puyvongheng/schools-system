<?php
namespace App\Providers;
use Illuminate\Support\Facades\{URL,Vite};
use Illuminate\Support\ServiceProvider;
use App\Services\KHQR\KHQR;
use Mpdf\Tag\Q;
class AppServiceProvider extends ServiceProvider
{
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
    public function boot(): void {}
}
