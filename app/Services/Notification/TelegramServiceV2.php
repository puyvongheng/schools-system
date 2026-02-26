<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Http;

class TelegramService
{
    protected string $token;
    protected string $baseUrl;

    public function __construct(?string $token = null)
    {
        $this->token = $token ?? env('TELEGRAM_BOT_TOKEN');
        $this->baseUrl = "https://api.telegram.org/bot{$this->token}";
    }

    /** Base API caller */
    protected function request(string $method, array $data = [])
    {
        $url = "{$this->baseUrl}/{$method}";
        return Http::post($url, $data)->json();
    }

    /** Base GET */
    protected function get(string $method, array $data = [])
    {
        $url = "{$this->baseUrl}/{$method}";
        return Http::get($url, $data)->json();
    }

    /* -------------------------
     * MESSAGE SENDING
     * ------------------------- */

    public function sendMessage(string $message, ?string $chatId = null, array $options = [])
    {
        $payload = array_merge([
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'text' => $message,
            'parse_mode' => 'HTML'
        ], $options);

        return $this->request("sendMessage", $payload);
    }
    

    public function sendPhoto(string $url, string $caption = '', ?string $chatId = null)
    {
        return $this->request("sendPhoto", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'photo' => $url,
            'caption' => $caption
        ]);
    }

    public function sendVideo(string $url, string $caption = '', ?string $chatId = null)
    {
        return $this->request("sendVideo", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'video' => $url,
            'caption' => $caption
        ]);
    }

    public function sendAudio(string $url, string $caption = '', ?string $chatId = null)
    {
        return $this->request("sendAudio", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'audio' => $url,
            'caption' => $caption
        ]);
    }

    public function sendAnimation(string $gifUrl, string $caption = '', ?string $chatId = null)
    {
        return $this->request("sendAnimation", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'animation' => $gifUrl,
            'caption' => $caption
        ]);
    }

    public function sendVoice(string $url, string $caption = '', ?string $chatId = null)
    {
        return $this->request("sendVoice", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'voice'   => $url,
            'caption' => $caption
        ]);
    }

    public function sendSticker(string $sticker, ?string $chatId = null)
    {
        return $this->request("sendSticker", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'sticker' => $sticker
        ]);
    }

    public function sendContact(string $phone, string $name, ?string $chatId = null)
    {
        return $this->request("sendContact", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'phone_number' => $phone,
            'first_name'   => $name
        ]);
    }

    public function sendLocation(float $lat, float $lng, ?string $chatId = null)
    {
        return $this->request("sendLocation", [
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'latitude' => $lat,
            'longitude' => $lng
        ]);
    }

    /* -------------------------
     * ADVANCED INTERACTION
     * ------------------------- */

    public function typing(string $chatId)
    {
        return $this->request("sendChatAction", [
            'chat_id' => $chatId,
            'action'  => 'typing'
        ]);
    }

    public function sendPoll(string $question, array $options, ?string $chatId = null, array $extra = [])
    {
        $payload = array_merge([
            'chat_id' => $chatId ?? env('TELEGRAM_CHAT_ID'),
            'question' => $question,
            'options' => json_encode($options),
            'is_anonymous' => false
        ], $extra);

        return $this->request("sendPoll", $payload);
    }

    public function answerCallback(string $callbackId, string $text = '')
    {
        return $this->request("answerCallbackQuery", [
            'callback_query_id' => $callbackId,
            'text' => $text,
            'show_alert' => false
        ]);
    }


    /* -------------------------
     * MESSAGE EDIT / DELETE
     * ------------------------- */

    public function editMessageText(string $chatId, int $messageId, string $newText)
    {
        return $this->request("editMessageText", [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $newText,
            'parse_mode' => 'HTML'
        ]);
    }

    public function deleteMessage(string $chatId, int $messageId)
    {
        return $this->request("deleteMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ]);
    }

    /* -------------------------
     * CHAT MANAGEMENT
     * ------------------------- */

    public function getChat(string $chatId)
    {
        return $this->get("getChat", ['chat_id' => $chatId]);
    }

    public function getChatMember(string $chatId, string $userId)
    {
        return $this->get("getChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ]);
    }

    public function banUser(string $chatId, string $userId)
    {
        return $this->request("banChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ]);
    }

    public function unbanUser(string $chatId, string $userId)
    {
        return $this->request("unbanChatMember", [
            'chat_id' => $chatId,
            'user_id' => $userId
        ]);
    }

    public function pin(string $chatId, int $messageId)
    {
        return $this->request("pinChatMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ]);
    }

    public function unpin(string $chatId, int $messageId)
    {
        return $this->request("unpinChatMessage", [
            'chat_id' => $chatId,
            'message_id' => $messageId
        ]);
    }

    /* -------------------------
     * OTP + AUTODELETE
     * ------------------------- */

    public function sendOtp(string $otp, string $expires = '00:50', ?string $chatId = null)
    {
        $msg = "🔐 <b>Your OTP Code</b>
👉 <code>{$otp}</code>
⏳ Valid for {$expires}

⚠️ Do NOT share this code.";

        return $this->sendMessage($msg, $chatId);
    }

    public function sendOtpAutoDelete(string $otp, int $seconds = 50, ?string $chatId = null)
    {
        $response = $this->sendMessage("OTP: {$otp}", $chatId);

        if (!isset($response['result']['message_id'])) {
            return $response;
        }

        $msgId = $response['result']['message_id'];
        sleep($seconds);

        return $this->deleteMessage($chatId ?? env('TELEGRAM_CHAT_ID'), $msgId);
    }
}
