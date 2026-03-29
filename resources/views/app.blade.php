<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head.meta')
    @include('partials.head.pwa')
    @include('partials.head.seo')
    @include('partials.head.og')
    @include('partials.head.twitter')
    @include('partials.head.schema')
    @include('partials.head.assets')

    {{-- Telegram WebApp SDK - ចាប់យក Telegram User Info --}}
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script>
        // ចាប់យក Telegram User Info ហើយដាក់ទៅក្នុង window global
        window.telegramUser = null;
        window.telegramWebApp = null;

        if (window.Telegram && window.Telegram.WebApp) {
            var tg = window.Telegram.WebApp;
            tg.ready();

            // ចាប់យក User Info
            var user = tg.initDataUnsafe?.user;
            if (user) {
                window.telegramUser = {
                    id:            user.id,                   // Telegram ID (e.g. 7797068349)
                    first_name:    user.first_name,
                    last_name:     user.last_name   ?? '',
                    username:      user.username    ?? '',
                    photo_url:     user.photo_url   ?? '',
                    language_code: user.language_code ?? '',
                };
                window.telegramWebApp = {
                    platform:    tg.platform,
                    version:     tg.version,
                    colorScheme: tg.colorScheme,  // 'light' or 'dark'
                    initData:    tg.initData,      // raw string (for server verification)
                };
                console.log('[Telegram] User detected:', window.telegramUser);
            } else {
                console.log('[Telegram] WebApp opened but no user data.');
            }
        } else {
            console.log('[Telegram] Not running inside Telegram WebApp.');
        }
    </script>
</head>

<body>
    @inertia
</body>
</html>
