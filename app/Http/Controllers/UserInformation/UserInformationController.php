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
        $telegramChat = $userInformation->telegramChat;
        if (!$telegramChat && $userInformation->user && $userInformation->user->userInformation) {
            $telegramChat = $userInformation->user->userInformation->telegramChat;
        }

        // Map telegramChat fields back to frontend expected fields temporarily
        $responseData = null;
        if ($telegramChat) {
            $responseData = [
                'id' => $telegramChat->id,
                'telegram_id' => $telegramChat->chat_id,
                'first_name' => $telegramChat->title,
                'last_name' => '',
                'photo_url' => $telegramChat->photo_url,
            ];
        }

        return response()->json([
            'data' => $responseData,
            'user_id' => $userInformation->user_id,
            'bot_username' => config('services.telegram.bot_username', 'tscbot_koy_bot')
        ]);
    }

    public function updateTelegramUser(Request $request, UserInformation $userInformation)
    {
        $data = $request->validate([
            'telegram_id' => [
                'required',
                'string',
            ],
            'username' => 'nullable|string|max:100',
            'first_name' => 'nullable|string|max:100',
            'last_name' => 'nullable|string|max:100',
        ], [
            'telegram_id.required' => 'Telegram ID is required.',
        ]);

        $chatTitle = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        if (empty($chatTitle)) {
            $chatTitle = $data['username'] ?? 'Unknown User';
        }

        $chat = \App\Models\UserInformation\TelegramChat::updateOrCreate(
            ['chat_id' => $data['telegram_id']],
            [
                'title' => $chatTitle,
                'type' => \App\Models\UserInformation\TelegramChatType::Person,
            ]
        );

        $userInformation->update([
            'telegram_chat_id' => $chat->id,
        ]);

        return redirect()->back()->with('success', 'Telegram User Updated');
    }
}
