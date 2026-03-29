<?php
namespace App\Http\Controllers\Notifications;
use App\Http\Controllers\Controller;
use App\Events\SystemNotificationEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Services\Notification\{NotificationService,TelegramService,EmailService,TelegramFluent};
use App\Jobs\{SendEmail,SendTelegramNotification,SendNotification};


class NotificationTestController extends Controller
{


public function send(Request $request)
{
    try {
        // ១. Notification ធម្មតា (រត់ភ្លាមៗ - Synchronous)
        NotificationService::toAdmins()
            ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
            ->subtitle("👤 ចុះឈ្មោះសិស្សថ្មី")
            ->tags(["student", "registration", "system"])
            ->category("student_registration")
            ->message("test")
            ->send();
            

        // ២. Dispatch Telegram (ប្រើ Queue)
        // ត្រូវប្រាកដថា TelegramFluent អាច Serialize បាន (implements Serializable)
        SendTelegramNotification::dispatch(
            TelegramFluent::make()
                ->chat("7797068349")
                ->title("Test Telegram")
                ->message("This is a test telegram.")
        );

        // ៣. Dispatch Notification (ប្រើ Queue)
        SendNotification::dispatch(
            NotificationService::toAdmins()
                ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                ->message("test")
        );

        // ៤. Dispatch Email (ប្រើ Queue)
        SendEmail::dispatch(
            new \App\Mail\InvoiceMail([
                'title' => 'Test Invoice',
                'body' => 'This is a test invoice.'
            ]),
            "vongheng2019@gmail.com" // ប្ដូរមក Email ពិតដើម្បីតេស្ត
        );

        return response()->json([
            'status' => 'success', 
            'message' => 'គ្រប់ Jobs ត្រូវបានរុញទៅកាន់ Queue រួចរាល់!'
        ]);

    } catch (\Exception $e) {
        // បើមាន Error វានឹងបង្ហាញនៅទីនេះ
        return response()->json([
            'status' => 'error',
            'message' => 'មានបញ្ហាក្នុងការផ្ញើ៖ ' . $e->getMessage(),
            'trace' => $e->getTraceAsString() // សម្រាប់ debug មើលថាខុសនៅបន្ទាត់ណា
        ], 500);
    }
}

    public function send00(Request $request)
    {


        // 1. Prepare Data
        $products = [
            ['code' => 'A01', 'name' => 'Apple Pro', 'qty' => 2, 'price' => 2.50],
            ['code' => 'B02', 'name' => 'Banana',    'qty' => 5, 'price' => 1.00],
        ];

        // 2. Format Data for Display (Do calculations here)
        $tableData = [];
        $grandTotal = 0;

        foreach ($products as $p) {
            $total = $p['qty'] * $p['price'];
            $grandTotal += $total;

            $tableData[] = [
                'code'  => $p['code'],
                // Truncate name to 9 chars
                'item'  => mb_strimwidth($p['name'], 0, 9, '.'),
                // Combine Qty and Price (e.g., "2x2.5")
                'qp'    => $p['qty'] . 'x' . $p['price'],
                'total' => number_format($total, 2)
            ];
        }

        // 3. Define Columns Configuration
        $columns = [
            'COD'   => ['key' => 'code',  'width' => 3, 'align' => 'left'],
            'ITEM'  => ['key' => 'item',  'width' => 9, 'align' => 'left'],
            'Q@P'   => ['key' => 'qp',    'width' => 7, 'align' => 'left'],
            'TOTAL' => ['key' => 'total', 'width' => 6, 'align' => 'right'],
        ];

        // 4. Send
        // TelegramFluent::make()
        //     ->title("🧾 Invoice #999")
        //     ->table($tableData, $columns, ['GRAND TOTAL:' => '$' . number_format($grandTotal, 2)])
        //     ->send();

   







        $studentFullName = isset($studentFullName) ? htmlspecialchars($studentFullName) : 'Sok Sao';
        $studentCode     = isset($studentCode)     ? htmlspecialchars($studentCode)     : 'STU-001';
        $schoolName      = isset($schoolName)      ? htmlspecialchars($schoolName)      : 'RUPP';



        // 1. Prepare the message with all HTML tags
        $fullFormatMessage = <<<HTML
<b>Bold Text</b> (Ctrl+B)
<i>Italic Text</i> (Ctrl+I)
<u>Underline Text</u> (Ctrl+U)
<s>Strikethrough</s> (Ctrl+Shift+X)
<code>Monospace / Code</code> (Ctrl+Shift+M)

<tg-spoiler>This is a Spoiler (Hidden Text)</tg-spoiler> (Ctrl+Shift+P)

<a href="https://www.lazada.co.th">This is a Text Link</a> (Ctrl+K)

<blockquote>This is a Quote (Blockquote).
It is useful for replying or highlighting text.</blockquote>
HTML;



        TelegramFluent::make()
        ->title("🚀 New Update Available")
        ->subtitle("Version 2.0 Released")
        
        ->message($fullFormatMessage)

        ->linkPreview("https://www.lazada.co.th/products/pdp-i2997678-s3581788.html?scm=1007.17760.398138.0&pvid=c45daafb-91f1-4ff9-bbb5-13611191fd4c&search=flashsale&spm=a2o4m.homepage.FlashSale.d_2997678")

        ->footer("System Notification")
        ->send();

        TelegramService::sendDocumentUrl(
            "https://tenesha-declivous-ila.ngrok-free.dev/idCardPdf",
            "Here is your confirmation PDF!",
            "7797068349"
        );

        TelegramFluent::make()
            // ->chat("7797068349")
            ->title("🧾 Invoicess132")
            ->subtitle("Order #INV-2025-001")
            ->nav(["Dashboard", "Orders", "Invoice"])
            ->message(
                "<b>🧾 Invoice — INV-2025-001</b>\n" .
                    "<i>Date:</i> 2025-12-02\n\n" .
                    "<b>Customer:</b> Hengw\n\n" .
                    "<b>Items:</b>\n" .
                    "• Keyboard — 1 × <b>$35.50</b>\n" .
                    "• Mouse — 1 × <b>$15.00</b>\n" .
                    "• Monitor — 1 × <b>$85.00</b>\n\n" .
                    "<b>Total:</b> <b>$135.50</b>\n\n" .
                    "<a href=\"https://example.com/invoice/INV-2025-001\">View online</a>"
            )

            // ->photo("https://png.pngtree.com/png-vector/20231019/ourmid/pngtree-user-profile-avatar-png-image_10211467.png", "📄 Invoice Preview")

            ->buttons([
                ['text' => '✅ Confirm', 'callback_data' => 'confirm_INV_2025_001'],
                // ['text' => '❌ Cancel', 'callback_data' => 'cancel_INV_2025_001']
            ])


            ->footer("Thank you for purchasing!")
            ->send();



        // NotificationService::toUser(1)
        //     ->title("Verification Needed")
        //     ->message("Please verify your email.")
        //     ->url("/verify/email")
        //     ->actions([
        //         ['label' => "Verify Now", 'action' => "verify", 'type' => "primary"]
        //     ])
        //     ->send();

        // NotificationService::toAdmins()
        //     ->icon("🛠️")
        //     ->tags(["system", "server"])
        //     ->warning("Server restarting...")
        //     ->send();



        $bot = new TelegramService();
        $notify = new EmailService();




     

        //         $html = '
        // <style>
        //     .email-container {
        //         width: 100%;
        //         max-width: 500px;
        //         margin: 20px auto;
        //         padding: 25px;
        //         background: #ffffff;
        //         border-radius: 12px;
        //         box-shadow: 0 3px 12px rgba(0,0,0,0.1);
        //         font-family: Arial, sans-serif;
        //         border: 1px solid #e6e6e6;
        //     }
        //     .email-title {
        //         font-size: 22px;
        //         font-weight: bold;
        //         color: #333;
        //         margin-bottom: 15px;
        //     }
        //     .email-text {
        //         font-size: 16px;
        //         color: #555;
        //         line-height: 1.6;
        //     }
        //     .btn-primary {
        //         display: inline-block;
        //         padding: 12px 20px;
        //         background: #4CAF50;
        //         color: white !important;
        //         text-decoration: none;
        //         font-size: 16px;
        //         border-radius: 6px;
        //         margin-top: 20px;
        //         font-weight: bold;
        //     }
        //     .footer {
        //         margin-top: 25px;
        //         font-size: 12px;
        //         color: #777;
        //         text-align: center;
        //     }
        // </style>

        // <div class="email-container">
        //     <div class="email-title">🚀 Laravel Notification Test</div>

        //     <div class="email-text">
        //         Hello <b>User</b>, <br><br>
        //         This is a modern HTML email UI sent from your Laravel controller.  
        //         It supports buttons, colors, and beautiful modern styling.<br><br>

        //         Click the button below to continue:
        //     </div>

        //     <a href="https://google.com" class="btn-primary">Open Google</a>

        //     <div class="footer">
        //         © ' . date("Y") . ' My App — All rights reserved.
        //     </div>
        // </div>
        // ';


        //         $notify->send(
        // 'vongheng2019@gmail.com',
        //         'Test Email from Laravel',
        //             $html
        //         );

        // TelegramService::sendLocation(11.5564, 104.9282, "7797068349");


        // TelegramService::typing("7797068349");

        // TelegramService::sendPoll(
        //     "Which feature do you want next?",
        //     ["🔥 Speed", "🎨 UI", "🛡 Security", "⚙ More Functions"],
        //     "7797068349"
        // );

        // TelegramService::typing("7797068349");
        // sleep(1);  // wait 1 second for typing effect

        // $chat = TelegramService::getChat("7797068349");
        // $member = TelegramService::getChatMember("7797068349", "7797068349");

        // $chatJson = json_encode($chat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        // $memberJson = json_encode($member, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);


        //             $message = "
        //     <b>📌 Chat Information</b>

        //     <pre>$chatJson</pre>

        //     <b>👤 Member Information</b>
        //     <pre>$memberJson</pre>
        //     ";

        // TelegramService::sendMessage($message, "7797068349", [
        //     'disable_web_page_preview' => true
        // ]);

        // TelegramService::typing("7797068349");
        // sleep(1);
        // TelegramService::sendDice("7797068349");


        // TelegramService::sendOtpAutoDelete("123456", 30, "7797068349");


        // TelegramService::broadcast("Hello everybody!", [
        //     "7797068349",
        //     "1234567890",
        //     "1122334455"
        // ]);



        // broadcast
        //     TelegramService::broadcast("Hello admins!",
        //         [
        //             "7797068349",
        //             "1234567890",
        //             "1122334455"


        //         ],200
        // );


        // Send a single message




        // $link = TelegramService::createInviteLink(null, [
        //     'member_limit' => 1,        // only 1 user can join
        //     'expire_date' => time() + 3600,  // expires in 1 hour
        //     'name' => "VIP-Access"
        // ]);

        // TelegramService::sendMessage(
        //     "Here is your invite link to join the group:\n" . $link['result']['invite_link'],
        //     "7797068349" // user_id
        // );



        //         TelegramService::sendMessage(
        //             "
        // <b>🔔 New Notification</b>

        // 👤 <b>User:</b> Heng  
        // 📅 <b>Date:</b> " . now()->format('Y-m-d H:i') . "

        // —---------------------------

        // <b>💬 Message:</b>  
        // Hello Heng, please confirm this action.

        // —---------------------------

        // <b>⚙ What would you like to do?</b>
        //     ",
        //     null,
        //     [
        //                 'disable_web_page_preview' => true,
        //                 'reply_markup' => json_encode([
        //                     'inline_keyboard' => [
        //                         [
        //                             ['text' => '🌐 Open Website', 'url' => 'https://example.com']
        //                         ],
        //                         [
        //                             ['text' => '✅ Confirm', 'callback_data' => 'confirm_123'],
        //                             ['text' => '❌ Cancel',  'callback_data' => 'cancel_123']
        //                         ]
        //                     ]
        //                 ])
        //             ]
        //         );

        // $count = TelegramService::getMemberCount();
        // $user  = TelegramService::getMember(null, "7797068349");

        // TelegramService::sendMessage("Total members: " . $count['result']);
        // TelegramService::sendMessage("User Info: " . json_encode($user));




        // TelegramService::sendMessage("Hello from Laravel7797068349!", 7797068349);

        // TelegramService::sendPhoto("https://images.ctfassets.net/hrltx12pl8hq/28ECAQiPJZ78hxatLTa7Ts/2f695d869736ae3b0de3e56ceaca3958/free-nature-images.jpg?fit=fill&w=1200&h=630", "Here is a photo!");

        // TelegramService::sendFile(
        //     storage_path('app/public/students.pdf'),
        //     "Here is the students PDF!"
        // );

        // NotificationService::sendToUser(1, "Hello user.");





        $message = $request->input('send', 'This is a notification.');

        /**
         * ACTION BUTTONS sent to UI
         */
        $actions = [
            ['label' => 'Accept', 'action' => 'accept', 'type' => 'primary'],
            ['label' => 'Reject', 'action' => 'reject', 'type' => 'danger'],
            ['label' => 'Open',   'action' => 'open_url', 'type' => 'default'],
            ['label' => 'Remove', 'action' => 'remove', 'type' => 'default'],
        ];

        $payload = [
            'title'   => 'Broadcast Notification',
            'message' => $message,
            'avatar'  => asset('default.png'),
            'url'     => '/notifications',
            'actions' => $actions,
        ];

        /**
         * ===============================
         * SEND TO ADMINS ONLY
         * ===============================
         */
        if ($request->has('admins')) {

            $admins = User::role('admin')->get();

            foreach ($admins as $admin) {

                // Build personalized payload
                $personal = $payload;
                $personal['message'] = "Hi " . ($admin->name ?? $admin->email) . ", " . $message;

                event(new SystemNotificationEvent(
                    receiver_id: $admin->id,
                    event_type: 'admin_role_broadcast',
                    payload: $personal
                ));
            }

            return response()->json([
                'success' => true,
                'mode'    => 'admins_role',
                'count'   => $admins->count(),
                'payload' => $payload
            ]);
        }

        /**
         * ===============================
         * SEND TO ALL USERS (Everyone gets Hi Name)
         * ===============================
         */
        if ($request->has('all')) {

            $users = User::all();

            foreach ($users as $user) {

                // Personalized payload
                $personal = $payload;
                $personal['message'] = "Hi " . ($user->name ?? $user->email) . ", " . $message;

                event(new SystemNotificationEvent(
                    receiver_id: $user->id,
                    event_type: 'broadcast',
                    payload: $personal
                ));
            }

            return response()->json([
                'success' => true,
                'mode'    => 'all_users',
                'count'   => $users->count(),
                'payload' => $payload
            ]);
        }

        /**
         * ===============================
         * SEND TO A SPECIFIC USER
         * ===============================
         */
        $userId = $request->input('user_id', 1);
        $user   = User::find($userId);

        // personalized payload
        $personal = $payload;
        $personal['message'] = "Hi " . ($user->name ?? $user->email) . ", " . $message;


        event(new SystemNotificationEvent(
            receiver_id: $userId,
            event_type: 'single',
            payload: $personal
        ));

        return response()->json([
            'success' => true,
            'mode'    => 'single_user',
            'send_to' => $userId,
            'payload' => $payload
        ]);
    }

    /**
     * Handle Telegram Webhook
     */
    public function handleTelegramWebhook(Request $request)
    {
        $update = $request->all();
        \Log::info('Telegram Webhook Received:', $update);

        if (isset($update['message'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'] ?? '';

            if ($text == '/start') {
                TelegramService::sendMessage("Welcome! Click a button to test:", $chatId, [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '📤 Send New', 'callback_data' => 'test_send'],
                                ['text' => '✏️ Edit Me', 'callback_data' => 'test_edit']
                            ],
                            [
                                ['text' => '❌ Delete Me', 'callback_data' => 'test_delete']
                            ]
                        ]
                    ])
                ]);
            }
        }

        if (isset($update['callback_query'])) {
            $callbackQuery = $update['callback_query'];
            $chatId = $callbackQuery['message']['chat']['id'];
            $messageId = $callbackQuery['message']['message_id'];
            $data = $callbackQuery['data'];

            if ($data == 'test_send') {
                TelegramService::sendMessage("This is a NEW message sent at " . now()->toDateTimeString(), $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Sent!");
            }

            if ($data == 'test_edit') {
                TelegramService::editMessageText($chatId, $messageId, "✅ <b>Message Edited!</b>\nUpdated at: " . now()->toDateTimeString(), [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '🔙 Back', 'callback_data' => 'test_reset'],
                                ['text' => '❌ Delete Now', 'callback_data' => 'test_delete']
                            ]
                        ]
                    ])
                ]);
                TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Edited!");
            }

            if ($data == 'test_reset') {
                 TelegramService::editMessageText($chatId, $messageId, "Welcome! Click a button to test:", [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '📤 Send New', 'callback_data' => 'test_send'],
                                ['text' => '✏️ Edit Me', 'callback_data' => 'test_edit']
                            ],
                            [
                                ['text' => '❌ Delete Me', 'callback_data' => 'test_delete']
                            ]
                        ]
                    ])
                ]);
            }

            if ($data == 'test_delete') {
                TelegramService::deleteMessage($chatId, $messageId);
                TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Deleted!");
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Send Example with specific Chat ID
     * Test URL: /api/test-telegram/send?chat_id=YOUR_ID
     */
    public function sendExample(Request $request)
    {
        // Get chat ID from request, or use default
        $chatId = $request->input('chat_id', "7797068349"); 
        
        $response = TelegramService::sendMessage("🚀 <b>Test Message</b>\nSent at: " . now()->format('H:i:s'), $chatId, [
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [
                        ['text' => '✏️ Edit this message', 'callback_data' => 'test_edit'],
                        ['text' => '❌ Delete this message', 'callback_data' => 'test_delete']
                    ]
                ]
            ])
        ]);

        if (isset($response['ok']) && $response['ok']) {
            $messageId = $response['result']['message_id'];
            return response()->json([
                'success' => true,
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'full_response' => $response
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to send message',
            'error' => $response
        ], 500);
    }

    /**
     * Edit Example
     */
    public function editExample(Request $request)
    {
        $chatId = $request->input('chat_id');
        $messageId = $request->input('message_id');
        
        $response = TelegramService::editMessageText($chatId, $messageId, "Message updated at " . now());
        return response()->json($response);
    }

    /**
     * Delete Example
     */
    public function deleteExample(Request $request)
    {
        $chatId = $request->input('chat_id');
        $messageId = $request->input('message_id');

        $response = TelegramService::deleteMessage($chatId, $messageId);
        return response()->json($response);
    }
}
