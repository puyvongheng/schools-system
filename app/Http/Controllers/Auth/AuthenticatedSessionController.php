<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use App\Mail\LoginApprovalMail;
use App\Mail\NewLoginNotificationMail;
use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Carbon\Carbon;
use Jenssegers\Agent\Agent;
use App\Services\Notification\NotificationService;
use App\Services\Notification\TelegramFluent;
use App\Jobs\SendTelegramNotification;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->intended('/');
        }
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }


    public function store(LoginRequest $request): Response|RedirectResponse
    {
        // 1. Check credentials without logging in yet
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // 2. Check for other active sessions
        $activeSessionsCount = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>', Carbon::now()->subMinutes(config('session.lifetime'))->getTimestamp())
            ->count();

        // 3. If active elsewhere, send approval email
        if ($activeSessionsCount > 0 && !$request->has('approved')) {
            $approvalUrl = URL::temporarySignedRoute(
                'login.approve',
                now()->addMinutes(15),
                ['user_id' => $user->id, 'remember' => $request->boolean('remember')]
            );

            Mail::to($user->email)->send(new LoginApprovalMail($user->name ?? $user->email, $approvalUrl));

            return back()->with('status', 'យើងបានផ្ញើតំណភ្ជាប់សុំការអនុញ្ញាតទៅកាន់អ៊ីមែលរបស់អ្នកហើយ។ សូមពិនិត្យមើលវាដើម្បីបន្តចូលប្រើប្រាស់។');
        }

        // 3.5 Check for 2FA (Must be before authenticate)
        if ($user->two_factor_enabled && !$request->has('two_factor_verified')) {
            $code = rand(100000, 999999);
            $user->update([
                'two_factor_code' => $code,
                'two_factor_expires_at' => now()->addMinutes(10),
            ]);

            Mail::to($user->email)->send(new TwoFactorCodeMail($user->name ?? $user->email, $code));

            return Inertia::render('Auth/TwoFactorVerify', [
                'email' => $user->email,
                'remember' => $request->boolean('remember'),
            ]);
        }



        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();

        // 5. Send Login Alerts (Respecting security preferences)
        $this->sendLoginAlert($user, $request);

        activity('user_login')
            ->performedOn($user)
            ->causedBy($user)
            ->event('login')
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ])
            ->log("User logged in");


        // --- Auto link telegram if passing telegram info from mini-app login ---
        if ($request->filled('telegram_id')) {
            $existing = \App\Models\UserInformation\TelegramUser::where('telegram_id', $request->telegram_id)
                ->where('user_id', '!=', $user->id)->first();

            if (!$existing) {
                $telegramUserRecord = \App\Models\UserInformation\TelegramUser::where('user_id', $user->id)->first();
                $isNewlyLinked = !$telegramUserRecord || $telegramUserRecord->telegram_id != $request->telegram_id;

                \App\Models\UserInformation\TelegramUser::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'telegram_id' => $request->telegram_id,
                        'username' => $request->telegram_username,
                        'first_name' => $request->telegram_first_name,
                        'last_name' => $request->telegram_last_name,
                    ]
                );
                if ($isNewlyLinked) {
                    $displayName = $user->email ?? $user->name;
                    \App\Jobs\SendTelegramNotification::dispatch(
                        \App\Services\Notification\TelegramFluent::make()
                            ->chat($request->telegram_id)
                            ->title("✅ ជោគជ័យ - ភ្ជាប់ Telegram")
                            ->message("អ្នកបានភ្ជាប់គណនី (Email ឬ ឈ្មោះ): {$displayName} ជាមួយ Telegram ដោយជោគជ័យ។")
                    );
                }
            } else {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => 'Telegram នេះបានភ្ជាប់ជាមួយគណនីផ្សេងរួចហើយ។ សូមប្រើប្រាស់គណនីចាស់របស់អ្នក។',
                ]);
            }
        }

        return $this->redirectByRole($user);
    }

    /**
     * Approve the login from email link.
     */
    public function approveLogin(Request $request, $user_id): RedirectResponse
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'តំណភ្ជាប់នេះបានផុតកំណត់ហើយ។');
        }

        $user = User::findOrFail($user_id);
        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        // Send Login Alerts (from approval)
        $this->sendLoginAlert($user, $request);

        return $this->redirectByRole($user);
    }

    /**
     * Verify the 2FA code.
     */
    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|numeric',
        ]);

        $user = User::where('email', $request->email)
            ->where('two_factor_code', $request->code)
            ->where('two_factor_expires_at', '>', now())
            ->first();

        if (!$user) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => 'លេខកូដមិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ (Invalid or expired code.)',
            ]);
        }

        // Clear the code
        $user->update([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ]);

        // Log the user in
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // Send Login Alerts (from 2FA verify)
        $this->sendLoginAlert($user, $request);

        return $this->redirectByRole($user);
    }
    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            activity('user_login')
                ->performedOn($user)
                ->causedBy($user)
                ->event('logout')
                ->log("User logged out");
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }



    public function apiLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        $user = \App\Models\User::where('email', $request->email)->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user,
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'roles' => $user->getRoleNames(),
        ]);
    }

    public function apiLogout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    public function status(Request $request)
    {
        return response()->json([
            'status' => 'authenticated',
            'user' => $request->user(),
            'permissions' => $request->user()->getAllPermissions()->pluck('name'),
            'roles' => $request->user()->getRoleNames(),
        ]);
    }

    /**
     * Redirect user after login based on their role.
     */
    private function redirectByRole($user): RedirectResponse
    {
        // 1. Check for dynamic default_route in roles
        $roles = $user->roles()->whereNotNull('default_route')->get();
        if ($roles->isNotEmpty()) {
            return redirect($roles->first()->default_route);
        }

        // 2. Fallback to hardcoded logic
        if ($user->hasRole('Admin') || $user->hasRole('Accountant')) {
            return redirect()->route('dashboard');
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
        return redirect('/');
    }

    /**
     * Send login alerts based on specific security preferences.
     */
    private function sendLoginAlert($user, $request)
    {
        $agent = new Agent();
        $device = $agent->browser() . ' on ' . $agent->platform();
        $ip = $request->ip();
        $time = now()->format('Y-m-d H:i:s');

        // 1. Email Login Alert
        if ($user->notify_login_email) {
            Mail::to($user->email)->send(new NewLoginNotificationMail([
                'name' => $user->name ?? $user->email,
                'ip' => $ip,
                'device' => $device,
                'time' => $time,
            ]));
        }

        // 2. Telegram Login Alert
        if ($user->notify_login_telegram && $user->telegramUser) {
            SendTelegramNotification::dispatch(
                TelegramFluent::make()
                    ->chat($user->telegramUser->telegram_id)
                    ->title("🚨 សេចក្តីជូនដំណឹងអំពីការចូលប្រើ (New Login)")
                    ->message("សួស្តី {$user->name}!\n\nគណនីរបស់អ្នកត្រូវបានចូលប្រើប្រាស់។\n\n🌐 Device: {$device}\n📍 IP: {$ip}\n⏰ Time: {$time}")
            );
        }

        // 3. System Login Alert
        if ($user->notify_login_system) {
            NotificationService::toUser($user->id)
                ->title("សេចក្តីជូនដំណឹងអំពីការចូលប្រើ (New Login)")
                ->subtitle($device)
                ->category("system")
                ->message("គណនីរបស់អ្នកត្រូវបានចូលប្រើពី IP: {$ip} នៅម៉ោង {$time}")
                ->send();
        }
    }
}
