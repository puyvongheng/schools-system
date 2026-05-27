<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Http;

class TelegramService
{

    protected static function apiUrl()
    {
        return "https://api.telegram.org/bot" . config('services.telegram.bot_token');
    }

    public static function sendMessage(
        ?string $message = null,
        ?string $chatId = null,
        array $options = []
    ) {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');
        // Base payload
        $payload = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,

        ];
        // Merge additional options (buttons, silent mode, preview off…)
        $payload = array_merge($payload, $options);
        // Send request
        return Http::post(self::apiUrl() . "/sendMessage", $payload)->json();
    }


    public static function sendVoice(string $voiceUrl, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendVoice", [
            'chat_id' => $chatId,
            'voice' => $voiceUrl,
            'caption' => $caption
        ])->json();
    }


    public static function createInviteLink(?string $chatId = null, array $options = [])
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');  // ← FIXED like sendVoice()

        return Http::post(self::apiUrl() . "/createChatInviteLink", array_merge([
            'chat_id' => $chatId,
            'name' => $options['name'] ?? "Join Group",
            'expire_date' => $options['expire_date'] ?? null,
            'member_limit' => $options['member_limit'] ?? null,
            'creates_join_request' => $options['request'] ?? false
        ], []))->json();
    }


    public static function getMemberCount(?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::get(self::apiUrl() . "/getChatMemberCount", [
            'chat_id' => $chatId
        ])->json();
    }


    public static function getMember(?string $chatId = null, ?string $userId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');
        $userId = $userId ?? env('TELEGRAM_USER_ID'); // optional

        return Http::get(self::apiUrl() . "/getChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ])->json();
    }

    public static function sendPhoto(string $photoUrl, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendPhoto", [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ])->json();
    }

    public static function sendPhotoLocal(string $filePath, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::attach(
            'photo',
            file_get_contents($filePath),
            basename($filePath)
        )->post(self::apiUrl() . "/sendPhoto", [
                    'chat_id' => $chatId,
                    'caption' => $caption,
                    'parse_mode' => 'HTML'
                ])->json();
    }

    public static function sendDocumentLocal(string $filePath, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::attach(
            'document',
            file_get_contents($filePath),
            basename($filePath)
        )->post(self::apiUrl() . "/sendDocument", [
                    'chat_id' => $chatId,
                    'caption' => $caption,
                    'parse_mode' => 'HTML'
                ])->json();
    }

    public static function sendVideo(string $videoUrl, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendVideo", [
            'chat_id' => $chatId,
            'video' => $videoUrl,
            'caption' => $caption
        ])->json();
    }

    public static function replyKeyboard(array $buttons, ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendMessage", [
            'chat_id' => $chatId,
            'text' => "Choose an option:",
            'reply_markup' => json_encode([
                'keyboard' => $buttons,
                'resize_keyboard' => true
            ])
        ]);
    }

    public static function forwardMessage($fromChat, $messageId, $toChat)
    {
        return Http::post(self::apiUrl() . "/forwardMessage", [
            'chat_id' => $toChat,
            'from_chat_id' => $fromChat,
            'message_id' => $messageId
        ])->json();
    }
    public static function copyMessage($fromChat, $messageId, $toChat)
    {
        return Http::post(self::apiUrl() . "/copyMessage", [
            'chat_id' => $toChat,
            'from_chat_id' => $fromChat,
            'message_id' => $messageId
        ])->json();
    }


    public static function pinMessage(string $chatId, int $messageId)
    {
        return Http::post(self::apiUrl() . "/pinChatMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ])->json();
    }
    public static function unpinMessage(string $chatId, int $messageId)
    {
        return Http::post(self::apiUrl() . "/unpinChatMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ])->json();
    }

    public static function getChat(string $chatId)
    {
        return Http::get(self::apiUrl() . "/getChat", [
            'chat_id' => $chatId
        ])->json();
    }

    public static function getChatMember(string $chatId, string $userId)
    {
        return Http::get(self::apiUrl() . "/getChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ])->json();
    }

    public static function banUser(string $chatId, string $userId)
    {
        return Http::post(self::apiUrl() . "/banChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ])->json();
    }


    public static function unbanUser(string $chatId, string $userId)
    {
        return Http::post(self::apiUrl() . "/unbanChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ])->json();
    }

    public static function restrictUser($chatId, $userId, $permissions)
    {
        return Http::post(self::apiUrl() . "/restrictChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId,
            'permissions' => $permissions
        ]);
    }


    public static function sendFile(string $filePath, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::attach(
            'document',
            file_get_contents($filePath),
            basename($filePath)
        )->post(self::apiUrl() . "/sendDocument", [
                    'chat_id' => $chatId,
                    'caption' => $caption
                ])->json();
    }

    public static function sendDocumentUrl(string $fileUrl, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendDocument", [
            'chat_id' => $chatId,
            'document' => $fileUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML'
        ])->json();
    }

    public static function sendAnimation(string $gifUrl, string $caption = '', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendAnimation", [
            'chat_id' => $chatId,
            'animation' => $gifUrl,
            'caption' => $caption
        ])->json();
    }



    public static function sendMediaGroup(array $media, ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendMediaGroup", [
            'chat_id' => $chatId,
            'media' => json_encode($media)
        ])->json();
    }

    public static function sendDice(?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendDice", [
            'chat_id' => $chatId
        ])->json();
    }
    public static function sendContact(string $phone, string $name, ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendContact", [
            'chat_id' => $chatId,
            'phone_number' => $phone,
            'first_name' => $name
        ])->json();
    }

    public static function sendSticker(string $sticker, ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        return Http::post(self::apiUrl() . "/sendSticker", [
            'chat_id' => $chatId,
            'sticker' => $sticker
        ])->json();
    }



    public static function broadcast(string $message, array $chatIds, int $delayMs = 200)
    {
        $results = [];
        foreach ($chatIds as $id) {
            $results[] = self::sendMessage($message, $id);
            usleep($delayMs * 1000); // small delay to avoid flood
        }
        return $results;
    }


    public static function typing($chatId)
    {
        return Http::post(self::apiUrl() . "/sendChatAction", [
            'chat_id' => $chatId,
            'action' => 'typing'
        ]);
    }


    public static function sendLocation($lat, $lng, $chatId)
    {
        return Http::post(self::apiUrl() . "/sendLocation", [
            'chat_id' => $chatId,
            'latitude' => $lat,
            'longitude' => $lng
        ]);
    }
    public static function sendPoll(
        string $question,
        array $options,
        ?string $chatId = null,
        array $extra = []
    ) {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        $payload = array_merge([
            'chat_id' => $chatId,
            'question' => $question,
            'options' => json_encode($options),
            'is_anonymous' => false,
            'type' => 'regular',
            'allows_multiple_answers' => false,
        ], $extra);

        return Http::post(self::apiUrl() . "/sendPoll", $payload)->json();
    }


    public static function answerCallbackQuery(string $callbackId, string $text = '')
    {
        return Http::post(self::apiUrl() . "/answerCallbackQuery", [
            'callback_query_id' => $callbackId,
            'text' => $text,
            'show_alert' => false,
        ])->json();
    }


    public static function editMessageText(string $chatId, int $messageId, string $newText, array $options = [])
    {
        $payload = array_merge([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $newText,
            'parse_mode' => 'HTML',
        ], $options);

        return Http::post(self::apiUrl() . "/editMessageText", $payload)->json();
    }




    public static function sendOtp(string $otp, string $expiresIn = '00:50', ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        $message = "🔐 <b>Your OTP Code</b>\n"
            . "👉 <code>{$otp}</code>\n"
            . "⏳ Valid for: {$expiresIn} minutes\n\n"
            . "⚠️ Do NOT share this code with anyone.";

        return self::sendMessage($message, $chatId);
    }




    public static function editButtons(string $chatId, int $messageId, array $buttons)
    {
        return Http::post(self::apiUrl() . "/editMessageReplyMarkup", [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'reply_markup' => json_encode([
                'inline_keyboard' => $buttons
            ])
        ])->json();
    }


    public static function deleteMessage(string $chatId, int $messageId)
    {
        return Http::post(self::apiUrl() . "/deleteMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ])->json();
    }

    public static function sendOtpAutoDelete(string $otp, int $expireSec = 50, ?string $chatId = null)
    {
        $chatId = $chatId ?? env('TELEGRAM_CHAT_ID');

        $message = "🔐 <b>Your OTP Code</b>\n"
            . "👉 <code>{$otp}</code>\n"
            . "⏳ Valid for: {$expireSec} sec\n\n"
            . "⚠️ Do NOT share this code with anyone.";

        $response = self::sendMessage($message, $chatId);

        if (!isset($response['result']['message_id'])) {
            return $response;
        }
        $messageId = $response['result']['message_id'];
        sleep($expireSec);
        return self::deleteMessage($chatId, $messageId);
    }






    public static function getWebhookInfo()
    {
        return Http::get(self::apiUrl() . "/getWebhookInfo")->json();
    }

    public static function setWebhook(string $url)
    {
        return Http::get(self::apiUrl() . "/setWebhook", [
            'url' => $url
        ])->json();
    }

    public static function deleteWebhook()
    {
        return Http::get(self::apiUrl() . "/deleteWebhook")->json();
    }
    public static function registerWebhook(string $baseUrl)
    {
        $url = $baseUrl . "/api/telegram/webhook";
        return self::setWebhook($url);
    }

    public static function updateWebhook(string $baseUrl)
    {
        // same as register
        $url = $baseUrl . "/api/telegram/webhook";
        return self::setWebhook($url);
    }


    public static function resetWebhook(string $baseUrl)
    {
        self::deleteWebhook();
        return self::registerWebhook($baseUrl);
    }




}
