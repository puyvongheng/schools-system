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

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();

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
                // Return explicitly with error so inertia catches it on the login page
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => 'Telegram នេះបានភ្ជាប់ជាមួយគណនីផ្សេងរួចហើយ។ សូមប្រើប្រាស់គណនីចាស់របស់អ្នក។',
                ]);
            }
        }

        return redirect()->intended('/');
    }
    public function destroy(Request $request) // no : RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['message' => 'Logged out'], 200);
    }



    public function apiLogin(Request $request)
    {
        $credentials = $request->only('email', 'password');
        if (!Auth::attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $user = $request->user();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user,
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'roles' => $user->getRoleNames(),
        ]);
    }


}
