<?php

namespace App\Http\Controllers\UserInformation;

use App\Http\Controllers\Controller;
use App\Models\UserInformation\UserInformation;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function Profile(Request $request): Response
    {
        $user = Auth::user();

        $getRecord = function () use ($user) {
            // Load necessary information for the profile page
            $user->load([
                'userInformation.birthAddress',
                'userInformation.currentAddress',
                'userInformation.telegramChat',
                'userInformation.mom',
                'userInformation.dad',
                'student.academicYear',
                'student.generation',
                'teacher.subjects',
                'roles:id,name,display_name,color',
            ]);

            return $user;
        };

        return Inertia::render('Profile/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'record' => Inertia::defer($getRecord), // Send the full user object as record
        ]);
    }

    public function Security(Request $request): Response
    {
        $user = Auth::user();

        return Inertia::render('Profile/Security', [
            'record' => $user,
        ]);
    }

    public function Sessions(Request $request): Response
    {
        $user = Auth::user();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderBy('last_activity', 'desc')
            ->get()
            ->map(function ($session) use ($request) {
                $agent = tap(new \Jenssegers\Agent\Agent, function ($a) use ($session) {
                    $a->setUserAgent($session->user_agent);
                });

                $location = $this->getLocationFromIp($session->ip_address);

                return (object) [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'is_current_device' => $session->id === $request->session()->getId(),
                    'agent_info' => [
                        'is_desktop' => $agent->isDesktop(),
                        'platform' => $agent->platform(),
                        'browser' => $agent->browser(),
                        'device' => $agent->device(),
                    ],
                    'location' => [
                        'city' => $location['city'] ?? 'Unknown',
                        'country' => $location['country'] ?? 'Unknown',
                    ],
                    'last_active_human' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                ];
            });

        return Inertia::render('Profile/Sessions', [
            'record' => $user,
            'sessions' => $sessions,
        ]);
    }

    public function DangerZone(Request $request): Response
    {
        $user = Auth::user();

        return Inertia::render('Profile/DangerZone', [
            'record' => $user,
        ]);
    }

    /**
     * Get location from IP address without using tagged cache.
     */
    protected function getLocationFromIp($ip)
    {
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return ['city' => 'Localhost', 'country' => 'Localhost'];
        }

        try {
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,city");
            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['status']) && $data['status'] === 'success') {
                    return $data;
                }
            }
        } catch (\Exception $e) {
        }

        return ['city' => 'Unknown', 'country' => 'Unknown'];
    }

    public function logoutOtherSessions(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        DB::table('sessions')
            ->where('user_id', Auth::user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return back()->with('status', 'Other browser sessions have been logged out.');
    }

    public function Telegram(Request $request): Response
    {
        $user = Auth::user();
        $user->load('userInformation.telegramChat');
        $botUsername = config('services.telegram.bot_username', 'tscbot_koy_bot');
        $connectUrl = "https://t.me/{$botUsername}?start=link_".base64_encode($user->id);

        return Inertia::render('Profile/Telegram', [
            'record' => $user,
            'bot_username' => $botUsername,
            'connect_url' => $connectUrl,
        ]);
    }

    public function testTelegram(Request $request)
    {
        $user = Auth::user();
        $user->load('userInformation.telegramChat');

        $chatId = $user->userInformation?->telegramChat?->chat_id;

        if (! $chatId) {
            return back()->with('error', 'No connected Telegram account found.');
        }

        try {
            $response = \App\Services\Notification\TelegramFluent::make()
                ->chat($chatId)
                ->title('✅ Connection Successful!')
                ->message('Your Telegram account is correctly linked.')
                ->footer('Student Portal System')
                ->send();

            if (isset($response['ok']) && $response['ok'] === false) {
                $errorMsg = $response['description'] ?? 'Unknown Telegram Error';
                \Illuminate\Support\Facades\Log::error('Telegram test failed: '.$errorMsg);

                return back()->with('error', 'Failed to send message: '.$errorMsg);
            }

            return back()->with('success', 'Test message sent successfully! Please check your Telegram.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Telegram test failed: '.$e->getMessage());

            return back()->with('error', 'Failed to send test message: '.$e->getMessage());
        }
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        // Validate  user
        $userValidator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6',
        ]);
        // if user login
        $userValidator->validate();

        // Validator user_info
        $infoValidator = Validator::make($request->all(), [
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);
        // if not valid
        $infoValidator->validate();

        // ✅ Update user main info
        $user->fill($request->only(['name', 'email']));
        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }
        $user->save();

        // check if user not info create info ahve id    = user id
        $profile = $user->userInformation ?? UserInformation::createForUser($user->id, []);

        // Update user
        $profile->updateForUser($request->only([
            'first_name',
            'last_name',
            'latin_first_name',
            'latin_last_name',
            'gender',
            'dob',
            'avatar',

            'birth_address',
            'current_address',
            'phone',
        ]));

        return Redirect::route('profile.edit');
    }

    // ✅ New: Show profile data (API-style)
    public function show(Request $request)
    {

        return response()->json([
            'success' => true,
            'data' => $request->user()->load([
                'userInformation.birthAddress',
                'userInformation.currentAddress',
            ]),

        ]);
    }

    public function showById($id)
    {
        $profile = \App\Models\UserInformation\UserInformation::with([
            'user',
            'birthAddress',
            'currentAddress',
            'student',
            'teacher',
        ])
            ->where('user_id', $id)
            // ->orWhere('id', $id)
            ->first();

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'User information not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [

                'id' => $profile->id,
                'user_id' => $profile->user_id,
                'name' => $profile->user?->name,
                'email' => optional($profile->user)->email,
                'full_name' => trim("{$profile->first_name} {$profile->last_name}"),

                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
                'latin_first_name' => $profile->latin_first_name,
                'latin_last_name' => $profile->latin_last_name,
                'gender' => $profile->gender,
                'dob' => $profile->dob,

                'birth_address' => $profile->birthAddress?->only(['id', 'address_line1']),
                'current_address' => $profile->currentAddress?->only(['id', 'address_line1']),
                'avatar' => $profile->avatar ? asset('storage/'.$profile->avatar) : null,

                'student' => $profile->student ? [
                    'id' => $profile->student->id,
                    'school' => $profile->student->school?->name,

                ] : null,

                'teacher' => $profile->teacher ? [
                    'id' => $profile->teacher->id,
                    'school' => $profile->teacher->school?->name,

                ] : null,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                \Illuminate\Validation\Rule::unique(\App\Models\User::class)->ignore($request->user()->id),
            ],
        ]);

        $request->user()->fill($validated);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    public function destroy(Request $request): RedirectResponse
    {

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);
        $user = $request->user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    // ✅ API Endpoints for Mobile App
    public function apiSecurity(Request $request)
    {
        $user = Auth::user();
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderBy('last_activity', 'desc')
            ->get()
            ->map(function ($session) {
                $agent = strtolower($session->user_agent);
                $deviceType = 'Website (វេបសាយ)';

                // Common mobile app indicators
                if (str_contains($agent, 'dart') || str_contains($agent, 'flutter') || str_contains($agent, 'okhttp')) {
                    $deviceType = 'Mobile App (កម្មវិធីទូរស័ព្ទ)';
                }

                return [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'last_active' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    'user_agent' => $session->user_agent,
                    'device_type' => $deviceType,
                ];
            });

        return response()->json([
            'sessions' => $sessions,
        ]);
    }

    public function apiTelegramStatus(Request $request)
    {
        $user = Auth::user()->load('userInformation.telegramChat');

        return response()->json([
            'is_connected' => $user->userInformation?->telegramChat !== null,
            'telegram_user' => $user->userInformation?->telegramChat,
            'bot_username' => config('services.telegram.bot_username', 'StudentPortalBot'),
            'connect_url' => 'https://t.me/'.config('services.telegram.bot_username', 'StudentPortalBot').'?start=link_'.base64_encode($user->id),
        ]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();
        $userInfo = $user->userInformation ?? UserInformation::createForUser($user->id, []);
        $userInfo->updateForUser(['avatar' => $request->file('avatar')]);

        return back()->with('success', 'Avatar updated successfully.');
    }

    public function Notifications(Request $request): Response
    {
        $user = Auth::user();

        return Inertia::render('Profile/Notifications', [
            'record' => $user,
        ]);
    }
}
