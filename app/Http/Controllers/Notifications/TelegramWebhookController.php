<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\Notification\Telegram\Handlers\GroupChatHandler;
use App\Services\Notification\Telegram\Handlers\PrivateChatHandler;
use App\Services\Notification\Telegram\Handlers\MenuCallbackHandler;

class TelegramWebhookController extends Controller
{
    /**
     * Auto configure Telegram Webhook based on the domain being visited
     */
    public function setWebhook(Request $request, $domain = null)
    {
        $token = config('services.telegram.bot_token');
        if (!$token) {
            return response()->json(['success' => false, 'error' => 'TELEGRAM_BOT_TOKEN is not configured in .env'], 400);
        }

        if ($domain) {
            // Ensure the domain has https:// prefix if they just passed the host
            if (!preg_match("~^(?:f|ht)tps?://~i", $domain)) {
                $domain = "https://" . $domain;
            }
            $domain = rtrim($domain, '/');
            $url = $domain . '/telegram/webhook';
        } else {
            $url = $request->getSchemeAndHttpHost() . '/telegram/webhook';
        }

        $response = Http::get("https://api.telegram.org/bot{$token}/setWebhook?url={$url}");

        if ($response->successful()) {
            return response()->json([
                'success' => true, 
                'message' => '✅ Telegram Webhook ត្រូវបានកំណត់ទៅកាន់៖ ' . $url,
                'telegram_response' => $response->json()
            ]);
        }

        return response()->json([
            'success' => false, 
            'error' => 'បរាជ័យក្នុងការកំណត់ Webhook',
            'telegram_response' => $response->json()
        ], 400);
    }

    
    /**
     * Handle Telegram Webhook
     */
    public function handleTelegramWebhook(Request $request)
    {
        $update = $request->all();

        if (isset($update['message'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'] ?? '';
            $chatType = $update['message']['chat']['type'] ?? 'private';

            // --- Group Chat Handling ---
            if (in_array($chatType, ['group', 'supergroup'])) {
                app(GroupChatHandler::class)->handleCommand($chatId, $text);
                return response()->json(['status' => 'ok']);
            }

            // --- Private Chat Handling ---
            app(PrivateChatHandler::class)->handleCommand($update, $chatId, $text);
        }

        if (isset($update['callback_query'])) {
            $callbackQuery = $update['callback_query'];
            $chatId = $callbackQuery['message']['chat']['id'];
            $messageId = $callbackQuery['message']['message_id'];
            $data = $callbackQuery['data'];

            // --- Group Action Handlers ---
            if (str_starts_with($data, 'grp_')) {
                app(GroupChatHandler::class)->handleCallback($chatId, $messageId, $data, $callbackQuery['id']);
            } else {
                // --- General Callback Handlers ---
                app(MenuCallbackHandler::class)->handleCallback($callbackQuery, $chatId, $messageId, $data);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
