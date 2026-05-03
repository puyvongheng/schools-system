<?php

namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use App\Jobs\SendTelegramNotification;
use App\Services\Notification\TelegramFluent;
use Symfony\Component\HttpFoundation\Response;
class AntiSpamMiddleware
{
    /**
     * កាត់បន្ថយការ Spam ដោយកំណត់ចំនួន Request (៦០ ដងក្នុង ១ នាទី)
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ១. កំណត់អត្តសញ្ញាណអ្នកប្រើប្រាស់ (User Identification)
        // បើ User បាន Login យើងយក User ID, បើអត់ទេ យើងយក IP Address របស់គាត់មកប្រើជា Key
        $userId = $request->user()?->id;
        $key = $userId ? "user:{$userId}" : "guest:{$request->ip()}";
        // បង្កើត Key សម្រាប់ទុកក្នុង Cache (ឧទាហរណ៍៖ antispam:user:5 ឬ antispam:guest:192.168.1.1)
        $limitKey = "antispam:" . $key;
        // ២. ពិនិត្យមើលចំនួន Request ក្នុង RateLimiter
        // បើចំនួន Request លើសពី ៦០ ដងក្នុងរយៈពេល ៦០ វិនាទី (១ នាទី)
        if (RateLimiter::tooManyAttempts($limitKey, 60)) {
            // ផ្ញើដំណឹងទៅ Telegram ដើម្បីប្រាប់ Admin ថាមានអ្នក Spam
            $this->notifySpam($request, $key);
            // បញ្ជូន Response ត្រឡប់ទៅវិញជាមួយ Status Code 429 (Too Many Requests)
            return response()->json([
                'message' => 'សំណើច្រើនពេក! សូមផ្អាកមួយភ្លែត។ អ្នកគ្រប់គ្រងត្រូវបានជូនដំណឹងរួចហើយ។',
                'retry_after' => RateLimiter::availableIn($limitKey) // ប្រាប់ថាត្រូវរង់ចាំប៉ុន្មានវិនាទីទៀតទើបអាចប្រើបានវិញ
            ], 429);
        }
        // ៣. បើមិនទាន់លើសកំណត់ទេ យើងបូកចំនួន Request បន្ថែម (Hit) ចូលក្នុង Cache
        RateLimiter::hit($limitKey, 60);
        // បន្តទៅកាន់ Middleware បន្ទាប់ ឬ Controller
        return $next($request);
    }

    /**
     * ផ្ញើដំណឹងទៅកាន់ Telegram នៅពេលមានការ Spam
     */
    protected function notifySpam(Request $request, string $key): void
    {
        // បង្កើត Key សម្រាប់ទប់ស្កាត់ការផ្ញើ Telegram ច្រើនដងពេក (Spam on Spam)
        $lockKey = "spam_notified:" . $key;
        // ពិនិត្យមើលក្នុង Cache បើមិនទាន់បានផ្ញើដំណឹងក្នុងនាទីនេះទេ ទើបយើងផ្ញើ
        if (!Cache::has($lockKey)) {
            $user = $request->user();
            $userDisplay = $user ? "{$user->id} ({$user->name})" : "Guest";

            // ប្រើ Agent ដើម្បីទាញយកព័ត៌មាន Browser និង Device
            $agent = new \Jenssegers\Agent\Agent();
            $agent->setUserAgent($request->userAgent());
            $browser = $agent->browser();
            $platform = $agent->platform();
            $device = $agent->device();
            $isMobile = $agent->isMobile() ? "Mobile" : "Desktop";

            // បង្ហាញចំនួន Request ដែលបានធ្វើក្នុងនាទីនេះ (Session Pattern)
            $limitKey = "antispam:" . $key;
            $attempts = \Illuminate\Support\Facades\RateLimiter::attempts($limitKey);

            try {
                // ប្រើ Job ដើម្បីផ្ញើដំណឹងទៅកាន់ Telegram Bot
                SendTelegramNotification::dispatch(
                    TelegramFluent::make()
                        ->chat('7797068349') // លេខ ID Telegram របស់ Admin
                        ->title("🚨 Spam Detected!")
                        ->message(
                            "🌐 IP: {$request->ip()}\n" .
                            "👤 User: {$userDisplay}\n" .
                            "🖥️ Device: {$device} ({$platform})\n" .
                            "🌐 Browser: {$browser} ({$isMobile})\n" .
                            "📈 Requests: {$attempts}/min\n" .
                            "🔗 URL: {$request->getRequestUri()}\n" .
                            "⏰ Time: " . now()->format('Y-m-d H:i')
                        )
                );
                // កត់ត្រាចូល Cache រយៈពេល ៦០ វិនាទី ដើម្បីកុំឱ្យផ្ញើ Telegram ជាន់គ្នា
                Cache::put($lockKey, true, 60);
            } catch (\Exception $e) {
                // កត់ត្រា Error ក្នុង Log បើការផ្ញើមានបញ្ហា
                \Log::error("Failed to send anti-spam telegram: " . $e->getMessage());
            }
        }
    }
}
