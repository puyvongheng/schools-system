<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Mail\LoginApprovalMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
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

    public function store(LoginRequest $request): Response|RedirectResponse
    {
        // 1. Check credentials without logging in yet
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'អ៊ីមែលនេះមិនមាននៅក្នុងប្រព័ន្ធទេ។ (Email not found)',
            ]);
        }

        if (! \Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => 'លេខសម្ងាត់មិនត្រឹមត្រូវទេ។ (Wrong password)',
            ]);
        }

        // 2. Check for other active sessions

        /* $activeSessionsCount = DB::table('sessions')
             ->where('user_id', $user->id)
             ->where('last_activity', '>', Carbon::now()->subMinutes(config('session.lifetime'))->getTimestamp())
             ->count();*/

        // 3. If active elsewhere, send approval email
        // if ($activeSessionsCount > 0 && !$request->has('approved')) {
        //     $approvalUrl = URL::temporarySignedRoute(
        //         'login.approve',
        //         now()->addMinutes(15),
        //         ['user_id' => $user->id, 'remember' => $request->boolean('remember')]
        //     );

        //     Mail::to($user->email)->send(new LoginApprovalMail($user->name ?? $user->email, $approvalUrl));

        //     return back()->with('status', 'យើងបានផ្ញើតំណភ្ជាប់សុំការអនុញ្ញាតទៅកាន់អ៊ីមែលរបស់អ្នកហើយ។ សូមពិនិត្យមើលវាដើម្បីបន្តចូលប្រើប្រាស់។');
        // }

        $request->authenticate();
        $request->session()->regenerate();
        $user = Auth::user();

        // 5. Send Login Alerts (Respecting security preferences)
        /*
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
*/

        // --- Auto link telegram if passing telegram info from mini-app login ---
        /*
          if ($request->filled('telegram_id')) {
              $existing = \App\Models\UserInformation\TelegramUser::where('telegram_id', $request->telegram_id)
                  ->where('user_id', '!=', $user->id)->first();

              if (!$existing) {
                  $telegramChatRecord = \App\Models\UserInformation\UserInformation::where('user_id', $user->id)
                      ->whereHas('telegramChat', function ($q) use ($request) {
                          $q->where('chat_id', $request->telegram_id);
                      })->first();
                  $isNewlyLinked = !$telegramChatRecord;

                  $chat = \App\Models\UserInformation\TelegramChat::updateOrCreate(
                      ['chat_id' => $request->telegram_id],
                      [
                          'title' => trim(($request->telegram_first_name ?? '') . ' ' . ($request->telegram_last_name ?? '')) ?: ($request->telegram_username ?? 'Unknown'),
                          'type' => \App\Models\UserInformation\TelegramChatType::Person,
                          'photo_url' => $request->telegram_photo_url,
                      ]
                  );

                  if ($user->userInformation) {
                      $user->userInformation->update(['telegram_chat_id' => $chat->id]);
                  }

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
  */

        return $this->redirectByRole($user);
    }

    /**
     * Approve the login from email link.
     */
    public function approveLogin(Request $request, $user_id): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'តំណភ្ជាប់នេះបានផុតកំណត់ហើយ។');
        }

        $user = User::findOrFail($user_id);
        Auth::login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::user();
        // if ($user) {
        //     activity('user_login')
        //         ->performedOn($user)
        //         ->causedBy($user)
        //         ->event('logout')
        //         ->log('User logged out');
        // }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function apiLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        $user = \App\Models\User::where('email', $request->email)->first();

        if (! $user || ! \Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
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
            'message' => 'Logged out successfully',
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

    private function redirectByRole($user): RedirectResponse
    {
        // ✅ បន្ថែម orderBy('level', 'desc') ដើម្បីឱ្យចាប់យក Role ដែលមាន Level ធំជាងគេមុនគេ ដូចនៅ Route '/' ដែរ
        $role = $user->roles()
            ->whereNotNull('default_route')
            ->orderBy('level', 'desc')
            ->first();

        return redirect($role->default_route ?? '/');
    }
}
