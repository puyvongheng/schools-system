<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Notification\TelegramService;
use App\Models\UserInformation\UserInformation;
use App\Models\UserInformation\TelegramChat;
use App\Models\User;
use App\Models\Educational\Leave\StudentLeaveRequest;
use App\Models\Educational\Leave\LeaveApproval;
use App\Models\Educational\Announcement\Announcement;
use App\Models\Educational\Timetable\Timetable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class TelegramWebhookController extends Controller
{
    /**
     * Auto configure Telegram Webhook based on the domain being visited
     */
    public function setWebhook(Request $request, $domain = null)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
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
                $curriculum = Curriculum::where('telegram_chat_id', $chatId)->first();
                if ($curriculum && ($text === '/start' || str_starts_with($text, '/start@'))) {
                    $this->showGroupMenu($chatId, $curriculum);
                }
                // Stop further processing for groups so it doesn't trigger private bot commands
                return response()->json(['status' => 'ok']);
            }


            // Handle Deep Linking (/start link_USERID)
            if (str_starts_with($text, '/start link_')) {
                $payload = str_replace('/start link_', '', $text);
                $userId = base64_decode($payload);

                if (is_numeric($userId)) {
                    $user = User::find($userId);
                    if ($user) {
                        // Ensure user_information exists — prevent ghost data
                        $userInfo = $user->userInformation;
                        if (!$userInfo) {
                            $userInfo = \App\Models\UserInformation\UserInformation::createForUser($user->id, [
                                'first_name' => $update['message']['from']['first_name'] ?? $user->name ?? '',
                                'last_name' => $update['message']['from']['last_name'] ?? '',
                            ]);
                        }

                        // Check if this telegram_id is already linked to ANOTHER user
                        $existingLink = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                            $q->where('chat_id', $chatId);
                        })->where('user_id', '!=', $user->id)->first();

                        if ($existingLink) {
                            TelegramService::sendMessage("❌ Telegram នេះត្រូវបានភ្ជាប់ជាមួយគណនីផ្សេងរួចហើយ។\n(This Telegram is already linked to another account.)", $chatId);
                        } else {
                            $chat = \App\Models\UserInformation\TelegramChat::firstOrCreate(
                                ['chat_id' => $chatId],
                                [
                                    'title' => trim(($update['message']['from']['first_name'] ?? '') . ' ' . ($update['message']['from']['last_name'] ?? '')) ?: ($update['message']['from']['username'] ?? 'Unknown'),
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
                $welcomeText = "សូមជ្រើសរើសជម្រើសខាងក្រោម៖";
                $buttons = [
                    [
                        ['text' => '👤 ព័ត៌មានផ្ទាល់ខ្លួន (Profile)', 'callback_data' => 'menu_profile'],
                        ['text' => '📅 កាលវិភាគ (Timetable)', 'callback_data' => 'menu_timetable']
                    ],
                    [
                        ['text' => '🆔 មើល Chat ID', 'callback_data' => 'menu_chat_id'],
                        ['text' => '📢 ការប្រកាស', 'callback_data' => 'menu_announcement']
                    ]
                ];

                $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                    $q->where('chat_id', $chatId);
                })->with(['student', 'teacher'])->first();
                if ($userInfo) {
                    // Check Admin Role via User
                    if ($userInfo->user_id) {
                        $user = User::find($userInfo->user_id);
                        if ($user && $user->hasRole('Admin')) {
                            $buttons[] = [
                                ['text' => '📊 Dashboard', 'callback_data' => 'menu_dashboard']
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
                    ['text' => '✏️ តេស្ត Edit', 'callback_data' => 'test_edit']
                ];
                TelegramService::sendMessage($welcomeText, $chatId, [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => $buttons,
                        'resize_keyboard' => true, // ធ្វើឱ្យប៊ូតុងតូចសមល្មម
                    ])
                ]);
            } elseif ($text == '/info') {
                TelegramService::sendMessage($this->getTelegramUserInfo($chatId), $chatId);
            } elseif ($text == '/help') {
                $helpText = "🤖 <b>តើអ្នកត្រូវការជំនួយមែនទេ?</b>\n\n";
                $helpText .= "អ្នកអាចបញ្ជាខ្ញុំតាមរយៈ Command ដូចខាងក្រោម៖\n";
                $helpText .= "/start - ចាប់ផ្តើម និងបង្ហាញម៉ឺនុយមេ\n";
                $helpText .= "/info - មើលព័ត៌មានគណនីរបស់អ្នក\n";
                $helpText .= "/help - បង្ហាញបញ្ជីជំនួយនេះ\n\n";
                $helpText .= "ឬអ្នកក៏អាចប្រើប្រាស់ប៊ូតុងបញ្ជាដែលបង្ហាញនៅលើអេក្រង់ស្រាប់ផងដែរ។";

                TelegramService::sendMessage($helpText, $chatId);
            } else {
                // --- ករណី User វាយអក្សរផ្សេងៗដែល Bot មិនស្គាល់ ---
                $fallbackText = "⚠️ <b>សោកស្តាយ! ខ្ញុំមិនយល់ពីសារនេះទេ។</b>\n\n";
                $fallbackText .= "សូមប្រើប្រាស់ប៊ូតុងបញ្ជាខាងក្រោម ឬវាយពាក្យ /start ដើម្បីចាប់ផ្តើមឡើងវិញ៖";

                TelegramService::sendMessage($fallbackText, $chatId, []);
            }
        }

        if (isset($update['callback_query'])) {
            $callbackQuery = $update['callback_query'];
            $chatId = $callbackQuery['message']['chat']['id'];
            $messageId = $callbackQuery['message']['message_id'];
            $data = $callbackQuery['data'];

            // Auto-remove/Delete message when clicked
            if (!str_starts_with($data, 'test_') && !str_contains($data, '_leave_')) {
                TelegramService::deleteMessage($chatId, $messageId);
            } else {
                TelegramService::editButtons($chatId, $messageId, []);
            }

            if ($data == 'menu_profile') {
                $info = $this->getTelegramUserInfo($chatId);
                $fullProfileUrl = url('/profile');

                TelegramService::sendMessage($info, $chatId, [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => '🔗 មើលព័ត៌មានលម្អិត (Full Profile)', 'url' => $fullProfileUrl]
                            ]
                        ]
                    ])
                ]);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_timetable') {
                $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                    $q->where('chat_id', $chatId);
                })->first();
                if (!$userInfo || !$userInfo->user_id) {
                    TelegramService::sendMessage("❌ អ្នកមិនទាន់បានភ្ជាប់គណនីជាមួយប្រព័ន្ធនៅឡើយទេ។", $chatId);
                    TelegramService::answerCallbackQuery($callbackQuery['id']);
                    return response()->json(['status' => 'ok']);
                }

                $user = User::find($userInfo->user_id);
                if (!$user) {
                    TelegramService::sendMessage("❌ រកមិនឃើញគណនីអ្នកប្រើប្រាស់។", $chatId);
                    TelegramService::answerCallbackQuery($callbackQuery['id']);
                    return response()->json(['status' => 'ok']);
                }

                $timetableUrl = "";
                $filters = [];

                if ($user->hasRole('Student')) {
                    $student = $user->student;
                    if ($student && $student->latestEnrollment && $student->latestEnrollment->curriculum) {
                        $curr = $student->latestEnrollment->curriculum;
                        $filters = [
                            'academic_years_id' => $curr->academic_year_id,
                            'generation_id' => $curr->generation_id,
                            'major_degree_level_id' => $curr->major_degree_level_id,
                            'semester_id' => $curr->semester_id,
                            'shift_id' => $curr->shift_id,
                            'year_level' => $curr->year_level,
                        ];
                        $timetableUrl = url("/timetables/export/pdf?" . http_build_query($filters));
                    }
                } elseif ($user->hasRole('Teacher')) {
                    $teacher = $user->teacher;
                    if ($teacher) {
                        $filters = ['teacher_id' => $teacher->id];
                        $timetableUrl = url("/teachers/export/pdf?teacher_id={$teacher->id}");
                    }
                }

                if ($timetableUrl) {
                    $timetableText = $this->getTimetableText($filters);
                    TelegramService::sendMessage($timetableText, $chatId);

                    $msg = "📄 <b>ទាញយកកាលវិភាគពេញលេញ (PDF)</b>\n\nលោកអ្នកក៏អាចទាញយក ឬមើលតាមរយៈវេបសាយបានផងដែរ៖";
                    TelegramService::sendMessage($msg, $chatId, [
                        'reply_markup' => json_encode([
                            'inline_keyboard' => [
                                [['text' => '📄 ទាញយក PDF', 'url' => $timetableUrl]],
                                [['text' => '🌐 មើលតាមរយៈវេបសាយ', 'url' => url('/dashboard')]]
                            ]
                        ])
                    ]);
                } else {
                    TelegramService::sendMessage("⚠️ មិនទាន់មានកាលវិភាគសម្រាប់លោកអ្នកនៅឡើយទេ។", $chatId);
                }

                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_info') {
                TelegramService::sendMessage($this->getTelegramUserInfo($chatId), $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_chat_id') {
                $msg = "🔑 Chat ID របស់អ្នកគឺ៖\n<code>{$chatId}</code>\n\n" .
                    "<i>(សូមចុចលើលេខខាងលើដើម្បីចម្លងទុក)</i>";
                TelegramService::sendMessage($msg, $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_pdf') {
                TelegramService::sendMessage("⏳ កំពុងទាញយកឯកសារ PDF រង់ចាំបន្តិច...", $chatId);
                try {
                    $pdfUrl = "http://127.0.0.1:8000/timetables/export/pdf?academic_years_id=6&generation_id=4&major_degree_level_id=1&semester_id=6&shift_id=1&year_level=4";
                    $response = Http::timeout(30)->get($pdfUrl);

                    if ($response->successful()) {
                        $tempFile = storage_path('app/public/timetable_' . uniqid() . '.pdf');
                        file_put_contents($tempFile, $response->body());
                        TelegramService::sendFile($tempFile, "📄 កាលវិភាគរបស់អ្នក / Your Timetable", $chatId);
                        @unlink($tempFile);
                    } else {
                        TelegramService::sendMessage("⚠️ បរាជ័យក្នុងការបង្កើតឯកសារ PDF។ (Status: {$response->status()})", $chatId);
                    }
                } catch (\Exception $e) {
                    TelegramService::sendMessage("⚠️ មានបញ្ហាក្នុងការទាញយក PDF៖ " . $e->getMessage(), $chatId);
                }

                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_announcement') {
                $announcements = Announcement::active()
                    ->latest('publish_date')
                    ->take(3)
                    ->get();

                if ($announcements->isEmpty()) {
                    TelegramService::sendMessage("📭 មិនមានការប្រកាសថ្មីៗនៅឡើយទេ។", $chatId);
                } else {
                    foreach ($announcements as $ann) {
                        $msg = "📢 <b>{$ann->title}</b>\n";
                        $msg .= "📅 {$ann->publish_date->format('d-M-Y')}\n\n";
                        $msg .= strip_tags($ann->content);

                        if ($ann->image) {
                            if (filter_var($ann->image, FILTER_VALIDATE_URL)) {
                                TelegramService::sendPhoto($ann->image, $msg, $chatId);
                            } else {
                                $localPath = storage_path('app/public/' . $ann->image);
                                if (file_exists($localPath)) {
                                    TelegramService::sendPhotoLocal($localPath, $msg, $chatId);
                                } else {
                                    TelegramService::sendMessage($msg, $chatId);
                                }
                            }
                        } else {
                            TelegramService::sendMessage($msg, $chatId);
                        }
                    }
                }
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_dashboard') {
                $totalUsers = User::count();
                $dashText = "📊 <b>Admin Dashboard Summary</b>\n\n";
                $dashText .= "👥 <b>សរុបអ្នកប្រើប្រាស់៖</b> {$totalUsers} នាក់\n";
                TelegramService::sendMessage($dashText, $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }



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

            if (str_starts_with($data, 'test_delete')) {
                TelegramService::deleteMessage($chatId, $messageId);
                TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Deleted!");
            }

            // --- Student Leave Request Approval Handler ---
            if (str_starts_with($data, 'approve_leave_') || str_starts_with($data, 'reject_leave_')) {
                $isApprove = str_starts_with($data, 'approve_leave_');
                $leaveId = $isApprove ? str_replace('approve_leave_', '', $data) : str_replace('reject_leave_', '', $data);
                $status = $isApprove ? 'approved' : 'rejected';
                $statusText = $isApprove ? '✅ យល់ព្រម' : '❌ បដិសេធ';

                $leaveRequest = StudentLeaveRequest::find($leaveId);

                if (!$leaveRequest) {
                    TelegramService::answerCallbackQuery($callbackQuery['id'], "រកមិនឃើញពាក្យសុំច្បាប់នេះទេ!");
                    return response()->json(['status' => 'not_found']);
                }

                if ($leaveRequest->status !== 'pending') {
                    TelegramService::answerCallbackQuery($callbackQuery['id'], "ពាក្យសុំច្បាប់នេះត្រូវបានពិនិត្យរួចរាល់ហើយ!");
                    return response()->json(['status' => 'already_processed']);
                }

                $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                    $q->where('chat_id', $chatId);
                })->first();
                $approverId = $userInfo ? $userInfo->user_id : null;

                $leaveRequest->update(['status' => $status]);

                LeaveApproval::create([
                    'leave_request_id' => $leaveRequest->id,
                    'approver_id' => $approverId,
                    'status' => $status,
                    'comment' => 'ពិនិត្យតាមរយៈ Telegram',
                    'is_final' => true,
                ]);

                $originalText = $callbackQuery['message']['text'] ?? '';
                $newText = "<b>[បានពិនិត្យរួចរាល់ - {$statusText}]</b>\n\n" . $originalText;

                TelegramService::editMessageText($chatId, $messageId, $newText, [
                    'reply_markup' => json_encode(['inline_keyboard' => []])
                ]);

                TelegramService::answerCallbackQuery($callbackQuery['id'], "បានរក្សាទុក៖ " . $status);
            }

            // --- Group Action Handlers ---
            if (str_starts_with($data, 'grp_')) {
                $this->handleGroupCallback($chatId, $messageId, $data, $callbackQuery['id']);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function getTelegramUserInfo($chatId)
    {
        $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
            $q->where('chat_id', $chatId);
        })->first();
        if ($userInfo && $userInfo->user_id) {
            $user = User::find($userInfo->user_id);
            if (!$user)
                return "❌ រកមិនឃើញគណនីអ្នកប្រើប្រាស់។";

            $infoText = "👤 <b>ព័ត៌មានគណនីរបស់អ្នក</b>\n\n";
            $infoText .= "• <b>ឈ្មោះ៖</b> {$user->name}\n";
            $infoText .= "• <b>អ៊ីមែល៖</b> {$user->email}\n";

            // Role identification
            if ($user->hasRole('Teacher')) {
                $teacher = $user->teacher;
                $infoText .= "• <b>តួនាទី៖</b> គ្រូបង្រៀន (Teacher)\n";
                if ($teacher) {
                    $infoText .= "• <b>អត្តលេខ៖</b> <code>{$teacher->code}</code>\n";
                    $infoText .= "• <b>មុខតំណែង៖</b> " . ($teacher->position ?: 'មិនកំណត់') . "\n";
                }
            } elseif ($user->hasRole('Student')) {
                $student = $user->student;
                $infoText .= "• <b>តួនាទី៖</b> សិស្ស (Student)\n";
                if ($student) {
                    $infoText .= "• <b>អត្តលេខ៖</b> <code>{$student->code}</code>\n";
                    if ($student->latestEnrollment && $student->latestEnrollment->curriculum) {
                        $curr = $student->latestEnrollment->curriculum;
                        $infoText .= "• <b>ថ្នាក់សិក្សា៖</b> " . ($curr->majorDegreeLevel?->major?->name ?: 'N/A') . " (ឆ្នាំទី {$curr->year_level})\n";
                    }
                }
            }



            return $infoText;
        }
        return "❌ អ្នកមិនទាន់បានភ្ជាប់គណនីជាមួយប្រព័ន្ធនៅឡើយទេ។";
    }

    protected function getTimetableText($filters)
    {
        $timetables = Timetable::filter($filters)
            ->with(['subject', 'room', 'timeSlot', 'teacher.userInformation', 'majorDegreeLevel.major'])
            ->get();

        if ($timetables->isEmpty()) {
            return "📭 មិនទាន់មានកាលវិភាគសម្រាប់លោកអ្នកនៅឡើយទេ។";
        }

        $grouped = $timetables->groupBy(fn($item) => $item->timeSlot->session_day ?? 'N/A')
            ->map(fn($day) => $day->sortBy(fn($item) => $item->timeSlot->session_time_start));

        $daysMap = [
            'Monday' => 'ច័ន្ទ',
            'Tuesday' => 'អង្គារ',
            'Wednesday' => 'ពុធ',
            'Thursday' => 'ព្រហស្បតិ៍',
            'Friday' => 'សុក្រ',
            'Saturday' => 'សៅរ៍',
            'Sunday' => 'អាទិត្យ',
        ];

        $text = "📅 <b>កាលវិភាគសិក្សារបស់លោកអ្នក</b>\n";
        $text .= "--------------------------------\n\n";

        foreach ($grouped as $day => $sessions) {
            $khDay = $daysMap[$day] ?? $day;
            $text .= "🗓 <b>ថ្ងៃ {$khDay}</b>\n";
            foreach ($sessions as $session) {
                $time = $session->timeSlot ? "{$session->timeSlot->session_time_start} - {$session->timeSlot->session_time_end}" : "N/A";
                $subject = $session->subject->name ?? 'N/A';
                $room = $session->room->name ?? 'N/A';
                $teacher = $session->teacher ? ($session->teacher->userInformation->full_name ?? $session->teacher->code) : 'N/A';

                $text .= "• <code>{$time}</code>\n";
                $text .= "  📖 <b>{$subject}</b>\n";
                $text .= "  📍 បន្ទប់: <code>{$room}</code>";

                if (isset($filters['teacher_id'])) {
                    $major = $session->majorDegreeLevel->major->name ?? 'N/A';
                    $text .= " | 🎓 ជំនាញ: {$major}";
                } else {
                    $text .= " | 👤 គ្រូ: {$teacher}";
                }
                $text .= "\n\n";
            }
            $text .= "--------------------------------\n";
        }

        return $text;
    }

    protected function showGroupMenu($chatId, $curriculum)
    {
        $text = "🏫 <b>សូមស្វាគមន៍មកកាន់ថ្នាក់៖ {$curriculum->name}</b>\n\nសូមជ្រើសរើសជម្រើសខាងក្រោម៖";
        $buttons = [
            [
                ['text' => '🏫 ព័ត៌មានថ្នាក់ (Class Details)', 'callback_data' => "grp_details_{$curriculum->id}"],
                ['text' => '👥 សិស្សសរុប (Total Students)', 'callback_data' => "grp_students_{$curriculum->id}"]
            ],
            [
                ['text' => '📋 គ្រូបង្រៀន (Teacher Subjects)', 'callback_data' => "grp_teachers_{$curriculum->id}"],
                ['text' => '❌ សិស្សមិនទាន់វាយតម្លៃ', 'callback_data' => "grp_missing_{$curriculum->id}"]
            ]
        ];

        TelegramService::sendMessage($text, $chatId, [
            'reply_markup' => json_encode([
                'inline_keyboard' => $buttons
            ])
        ]);
    }

    protected function handleGroupCallback($chatId, $messageId, $data, $callbackId)
    {
        $parts = explode('_', $data);
        $action = $parts[1] ?? '';
        $curriculumId = end($parts);

        $curriculum = \App\Models\Educational\Curriculum\Curriculum::with(['academicYear', 'semester', 'studyShift', 'majorDegreeLevel.major'])->find($curriculumId);
        
        if (!$curriculum) {
            TelegramService::answerCallbackQuery($callbackId, "រកមិនឃើញថ្នាក់នេះទេ។");
            return;
        }

        if ($action == 'details') {
            $msg = "🏫 <b>ព័ត៌មានថ្នាក់ (Class Details)</b>\n";
            $msg .= "• <b>ID:</b> {$curriculum->id}\n";
            $msg .= "• <b>ឈ្មោះ:</b> {$curriculum->name}\n";
            $msg .= "• <b>ឆ្នាំសិក្សា:</b> " . ($curriculum->academicYear->name ?? 'N/A') . "\n";
            $msg .= "• <b>ឆមាស:</b> " . ($curriculum->semester->name ?? 'N/A') . "\n";
            $msg .= "• <b>វេន:</b> " . ($curriculum->studyShift->name ?? 'N/A') . "\n";
            $msg .= "• <b>ឆ្នាំទី:</b> {$curriculum->year_level}\n";
            $msg .= "• <b>ជំនាញ:</b> " . ($curriculum->majorDegreeLevel->major->name ?? 'N/A') . "\n";

            TelegramService::sendMessage($msg, $chatId);
            TelegramService::answerCallbackQuery($callbackId);
        }
        elseif ($action == 'students') {
            $total = $curriculum->enrollments()->count();
            $msg = "👥 <b>ចំនួនសិស្សសរុបក្នុងថ្នាក់នេះ៖</b> {$total} នាក់";
            TelegramService::sendMessage($msg, $chatId);
            TelegramService::answerCallbackQuery($callbackId);
        }
        elseif ($action == 'teachers') {
            $subjects = $curriculum->subjects()->withPivot('teacher_id')->get();
            if ($subjects->isEmpty()) {
                TelegramService::sendMessage("📭 មិនទាន់មានគ្រូបង្រៀនមុខវិជ្ជានៅឡើយទេ។", $chatId);
            } else {
                $msg = "📋 <b>បញ្ជីគ្រូបង្រៀន និងមុខវិជ្ជា៖</b>\n\n";
                foreach ($subjects as $subject) {
                    $teacher = \App\Models\Educational\Teacher\Teacher::with('userInformation')->find($subject->pivot->teacher_id);
                    $teacherName = $teacher ? ($teacher->userInformation->full_name ?? $teacher->code) : 'មិនទាន់កំណត់';
                    $msg .= "• 📖 <b>{$subject->name}</b>\n";
                    $msg .= "  👨‍🏫 បង្រៀនដោយ៖ {$teacherName}\n\n";
                }
                TelegramService::sendMessage($msg, $chatId);
            }
            TelegramService::answerCallbackQuery($callbackId);
        }
        elseif ($action == 'missing') {
            // Find active evaluation form
            $form = \App\Models\Educational\Evaluation\EvaluationForm::where('academic_year_id', $curriculum->academic_year_id)
                ->where('is_active', true)->first();
            
            if (!$form) {
                TelegramService::sendMessage("⚠️ មិនមានទម្រង់វាយតម្លៃដែលកំពុងបើកដំណើរការទេ។", $chatId);
                TelegramService::answerCallbackQuery($callbackId);
                return;
            }

            // Get teachers for this curriculum
            $teacherIds = $curriculum->subjects()->pluck('curriculum_subjects.teacher_id')->filter()->unique();
            
            if ($teacherIds->isEmpty()) {
                TelegramService::sendMessage("⚠️ មិនទាន់មានគ្រូបង្រៀនសម្រាប់ថ្នាក់នេះទេ។", $chatId);
                TelegramService::answerCallbackQuery($callbackId);
                return;
            }

            // Get all students
            $enrollments = $curriculum->enrollments()->with('student.userInformation', 'student.userInformation.user')->get();
            $missingStudents = [];

            foreach ($enrollments as $enrollment) {
                $student = $enrollment->student;
                // Student's user_id is in userInformation
                $userId = $student->userInformation->user_id ?? null;
                
                if (!$userId) continue;

                $identifier = $userId; // Using user_id as identifier since they log in to evaluate
                $hasEvaluatedAll = true;

                foreach ($teacherIds as $teacherId) {
                    $hash = \App\Models\Educational\Evaluation\Evaluation::generate_hash($identifier, $teacherId, $form->id, $curriculum->academic_year_id);
                    $exists = \App\Models\Educational\Evaluation\Evaluation::where('hashed_student_token', $hash)->exists();
                    
                    if (!$exists) {
                        $hasEvaluatedAll = false;
                        break;
                    }
                }

                if (!$hasEvaluatedAll) {
                    $missingStudents[] = $student->userInformation->full_name ?? $student->code;
                }
            }

            if (empty($missingStudents)) {
                TelegramService::sendMessage("✅ សិស្សទាំងអស់បានវាយតម្លៃរួចរាល់!", $chatId);
            } else {
                $msg = "❌ <b>បញ្ជីឈ្មោះសិស្សមិនទាន់បានវាយតម្លៃសរុប " . count($missingStudents) . " នាក់៖</b>\n\n";
                foreach ($missingStudents as $index => $name) {
                    $msg .= ($index + 1) . ". {$name}\n";
                }
                TelegramService::sendMessage($msg, $chatId);
            }
            TelegramService::answerCallbackQuery($callbackId);
        }
    }
}
