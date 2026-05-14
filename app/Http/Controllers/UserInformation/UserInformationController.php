<?php
namespace App\Http\Controllers\UserInformation;
use App\Http\Controllers\Controller;
use App\Models\UserInformation\UserInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class UserInformationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'latin_first_name' => 'nullable|string|max:100',
            'latin_last_name' => 'nullable|string|max:100',
            'profession' => 'nullable|string|max:150',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|image|max:2048',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $userId = $request->user_id ?? Auth::id();
        if ($request->user_id && $request->user_id != Auth::id()) {
            if (!Auth::user()->can('system.monitor.edit')) {
                abort(403);
            }
        }

        $userInfo = UserInformation::createForUser($userId, $data);

        return $request->wantsJson() 
            ? response()->json(['success' => true, 'data' => $userInfo]) 
            : redirect()->back();
    }


    public function show(UserInformation $userInformation)
    {
        return response()->json($userInformation);
    }



    public function update(Request $request, UserInformation $userInformation)
    {
        $data = $request->validate([
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',

            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'latin_first_name' => 'nullable|string|max:100',
            'latin_last_name' => 'nullable|string|max:100',

            'profession' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:20',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
        ]);


        $userInformation->updateForUser($data);

        // ✅ ប្តូរពី return json មកជា redirect វិញ
        return redirect()->back();
    }

    public function getTelegramUser(UserInformation $userInformation)
    {
        $telegramUser = $userInformation->telegramUser;
        if (!$telegramUser && $userInformation->user) {
            $telegramUser = $userInformation->user->telegramUser;
        }

        return response()->json([
            'data' => $telegramUser,
            'user_id' => $userInformation->user_id,
            'bot_username' => config('services.telegram.bot_username', 'tscbot_koy_bot')
        ]);
    }

    public function updateTelegramUser(Request $request, UserInformation $userInformation)
    {
        // Try to find if an existing link already exists to ignore it in uniqueness check
        $existingTelegram = $userInformation->telegramUser;
        if (!$existingTelegram && $userInformation->user) {
            $existingTelegram = $userInformation->user->telegramUser;
        }

        $data = $request->validate([
            'telegram_id' => [
                'required',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::unique('telegram_users', 'telegram_id')->ignore($existingTelegram?->id),
            ],
            'username' => 'nullable|string|max:100',
            'first_name' => 'nullable|string|max:100',
            'last_name' => 'nullable|string|max:100',
        ], [
            'telegram_id.unique' => 'This Telegram ID is already linked to another user.'
        ]);

        // Prioritize linking to user_information_id to support all cases
        $telegramUser = \App\Models\UserInformation\TelegramUser::updateOrCreate(
            ['telegram_id' => $data['telegram_id']],
            array_merge($data, [
                'user_information_id' => $userInformation->id,
                'user_id' => $userInformation->user_id // Keep user_id link if available
            ])
        );

        return redirect()->back()->with('success', 'Telegram User Updated');
    }
}
