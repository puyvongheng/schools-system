<?php
namespace App\Providers;
use Illuminate\Support\Facades\{URL,Vite};
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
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
    public function boot(): void
    {
        

 // ឆែកមើលថា Request មកពី Proxy (Cloudflare) ឬអត់
 // ១. បង្ខំឱ្យប្រើ HTTPS ពេលចូលតាម Cloudflare
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        \Illuminate\Support\Facades\URL::forceScheme('https');


        // ២. បង្ខំឱ្យ Vite ឈប់ប្រើ Hot Reload (Localhost) ហើយប្រើ Production Build វិញ
        \Illuminate\Support\Facades\Vite::useHotFile(storage_path('vite.hot.fake')); 
    }



    }
}
