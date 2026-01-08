<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Notification\TelegramService;

use App\Events\SystemNotificationEvent;
use App\Models\User;


class TelegramWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $update = $request->all();

        // handle callback_query
        if (isset($update['callback_query'])) {
            $cq = $update['callback_query'];
            $callbackId = $cq['id']; // callback_query id
            $from = $cq['from'];
            $chatId = $cq['message']['chat']['id'] ?? $from['id'];
            $messageId = $cq['message']['message_id'] ?? null;
            $data = $cq['data']; // e.g. "confirm_123"

            // 1) answer callback (removes "loading..." bubble)
            TelegramService::answerCallbackQuery(
                $callbackId,
                "✅ ដំណើរការជោគជ័យ!\n🎉 សូមអរគុណសម្រាប់សកម្មភាពរបស់អ្នក។"
            );

            // 2) handle specific action
            if (str_starts_with($data, 'confirm_')) {
                // do your app logic: update DB, mark as confirmed, etc.

                // 3) update the message text in chat (optional)
                if ($messageId) {

            



                    TelegramService::sendMessage(
                        "🎉 <b>Order Confirmed!</b>\nYour order has been processed successfully.",
                        $chatId,
                        [
                            'reply_to_message_id' => $messageId,
                            'parse_mode' => 'HTML'
                        ]
                    );

                    TelegramService::editButtons(
                        $chatId,
                        $messageId,
                        [
                            [
                                ['text' => '✔ Confirmed', 'callback_data' => 'none']
                            ]
                        ]
                    );
            


                    // TelegramService::editMessageText(
                    //     (string) $chatId,
                    //     (int) $messageId,
                    //     "✅ Confirmed — thank you!"
                    // );

                }

                $userId = $request->input('user_id', 1);
                $user   = User::find($userId);

                $message = "Your action has been confirmed via Telegram.";
                // personalized payload
                $personal['message'] = "Hi " . ($user->name ?? $user->email) . ", " . $message;


                event(new SystemNotificationEvent(
                    receiver_id: $userId,
                    event_type: 'single',
                    payload: $personal
                ));



                // or send a new message to user as acknowledgement
                // TelegramService::sendMessage("✅ Thanks — we've recorded your confirmation.", (string) $chatId);
            }

            // return 200 to Telegram
            return response()->json(['ok' => true]);
        }

        // handle other update types here...
        return response()->json(['status' => 'ignored']);
    }
}
