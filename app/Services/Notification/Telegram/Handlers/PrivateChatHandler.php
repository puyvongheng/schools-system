<?php

namespace App\Services\Notification\Telegram\Handlers;

use App\Models\User;
use App\Models\UserInformation\TelegramChat;
use App\Models\UserInformation\UserInformation;
use App\Services\Notification\TelegramService;

class PrivateChatHandler
{
    public function handleCommand($update, $chatId, $text)
    {
        // Handle Deep Linking (/start link_USERID)
        if (str_starts_with($text, '/start link_')) {
            $payload = str_replace('/start link_', '', $text);
            $userId = base64_decode($payload);

            if (is_numeric($userId)) {
                $user = User::find($userId);
                if ($user) {
                    $userInfo = $user->userInformation;
                    if (! $userInfo) {
                        $userInfo = UserInformation::createForUser($user->id, [
                            'first_name' => $update['message']['from']['first_name'] ?? $user->name ?? '',
                            'last_name' => $update['message']['from']['last_name'] ?? '',
                        ]);
                    }

                    // Check if this telegram_id is already linked to ANOTHER user
                    $existingLink = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                        $q->where('chat_id', (string) $chatId);
                    })->where('user_id', '!=', $user->id)->first();

                    if ($existingLink) {
                        TelegramService::sendMessage("❌ Telegram នេះត្រូវបានភ្ជាប់ជាមួយគណនីផ្សេងរួចហើយ。\n(This Telegram is already linked to another account.)", $chatId);
                    } else {
                        $chat = TelegramChat::firstOrCreate(
                            ['chat_id' => (string) $chatId],
                            [
                                'title' => trim(($update['message']['from']['first_name'] ?? '').' '.($update['message']['from']['last_name'] ?? '')) ?: ($update['message']['from']['username'] ?? 'Unknown'),
                                'type' => \App\Models\UserInformation\TelegramChatType::Person,
                            ]
                        );

                        $userInfo->update([
                            'telegram_chat_id' => $chat->id,
                        ]);
                        TelegramService::sendMessage("✅ <b>ការភ្ជាប់បានជោគជ័យ!</b>\nគណនីរបស់អ្នក (<b>{$user->name}</b>) ត្រូវបានភ្ជាប់ជាមួយ Telegram នេះរួចរាល់ហើយ។", $chatId);
                    }
                    $text = '/start'; // Continue to show main menu
                }
            }
        }

        if ($text == '/start') {
            $this->showMainMenu($chatId);
        } elseif ($text == '/info') {
            $infoText = app(MenuCallbackHandler::class)->getTelegramUserInfo($chatId);
            TelegramService::sendMessage($infoText, $chatId);
        } elseif ($text == '/help') {
            $helpText = "🤖 <b>តើអ្នកត្រូវការជំនួយមែនទេ?</b>\n\n";
            $helpText .= "អ្នកអាចបញ្ជាខ្ញុំតាមរយៈ Command ដូចខាងក្រោម៖\n";
            $helpText .= "/start - ចាប់ផ្តើម និងបង្ហាញម៉ឺនុយមេ\n";
            $helpText .= "/info - មើលព័ត៌មានគណនីរបស់អ្នក\n";
            $helpText .= "/help - បង្ហាញបញ្ជីជំនួយនេះ\n\n";
            $helpText .= 'ឬអ្នកក៏អាចប្រើប្រាស់ប៊ូតុងបញ្ជាដែលបង្ហាញនៅលើអេក្រង់ស្រាប់ផងដែរ។';

            TelegramService::sendMessage($helpText, $chatId);
        } else {
            // --- Fallback ---
            $fallbackText = "⚠️ <b>សោកស្តាយ! ខ្ញុំមិនយល់ពីសារនេះទេ។</b>\n\n";
            $fallbackText .= 'សូមប្រើប្រាស់ប៊ូតុងបញ្ជាខាងក្រោម ឬវាយពាក្យ /start ដើម្បីចាប់ផ្តើមឡើងវិញ៖';

            TelegramService::sendMessage($fallbackText, $chatId, []);
        }
    }

    protected function showMainMenu($chatId)
    {
        $welcomeText = 'សូមជ្រើសរើសជម្រើសខាងក្រោម៖';
        $buttons = [
            [
                ['text' => '👤 ព័ត៌មានផ្ទាល់ខ្លួន (Profile)', 'callback_data' => 'menu_profile'],
                ['text' => '📅 កាលវិភាគ (Timetable)', 'callback_data' => 'menu_timetable'],
            ],
            [
                ['text' => '🆔 មើល Chat ID', 'callback_data' => 'menu_chat_id'],
                ['text' => '📢 ការប្រកាស', 'callback_data' => 'menu_announcement'],
            ],
        ];

        $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
            $q->where('chat_id', (string) $chatId);
        })->with(['student', 'teacher'])->first();

        if ($userInfo) {
            // Check Admin Role via User
            if ($userInfo->user_id) {
                $user = User::find($userInfo->user_id);
                if ($user && $user->hasRole('Admin')) {
                    $buttons[] = [
                        ['text' => '📊 Dashboard', 'callback_data' => 'menu_dashboard'],
                    ];
                }
            }

            // Check Student/Teacher Role via UserInformation
            if ($userInfo->student) {
                $buttons[] = [['text' => '🎓 អ្នកជានិស្សិត', 'callback_data' => 'menu_info']];
            } elseif ($userInfo->teacher) {
                $buttons[] = [['text' => '👨‍🏫 អ្នកជាគ្រូ', 'callback_data' => 'menu_info']];
            }
        }

        $buttons[] = [
            ['text' => '📤 តេស្ត Send', 'callback_data' => 'test_send'],
            ['text' => '✏️ តេស្ត Edit', 'callback_data' => 'test_edit'],
        ];
        TelegramService::sendMessage($welcomeText, $chatId, [
            'reply_markup' => json_encode([
                'inline_keyboard' => $buttons,
                'resize_keyboard' => true,
            ]),
        ]);
    }
}
