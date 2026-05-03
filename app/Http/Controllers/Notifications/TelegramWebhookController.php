<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Notification\TelegramService;
use App\Models\UserInformation\TelegramUser;
use App\Models\User;
use App\Models\Educational\Leave\StudentLeaveRequest;
use App\Models\Educational\Leave\LeaveApproval;
use App\Models\Educational\Announcement\Announcement;
use App\Models\Educational\PublicRegister\Applicant;
use App\Models\Educational\Timetable\Timetable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class TelegramWebhookController extends Controller
{
    /**
     * Handle Telegram Webhook
     */
    public function handleTelegramWebhook(Request $request)
    {
        $update = $request->all();

        if (isset($update['message'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'] ?? '';

            // Handle Deep Linking (/start link_USERID)
            if (str_starts_with($text, '/start link_')) {
                $payload = str_replace('/start link_', '', $text);
                $userId = base64_decode($payload);

                if (is_numeric($userId)) {
                    $user = User::find($userId);
                    if ($user) {
                        TelegramUser::updateOrCreate(
                            ['user_id' => $user->id],
                            [
                                'telegram_id' => $chatId,
                                'user_information_id' => $user->userInformation?->id,
                                'username' => $update['message']['from']['username'] ?? null,
                                'first_name' => $update['message']['from']['first_name'] ?? null,
                                'last_name' => $update['message']['from']['last_name'] ?? null,
                            ]
                        );
                        TelegramService::sendMessage("✅ <b>ការភ្ជាប់បានជោគជ័យ!</b>\nគណនីរបស់អ្នក (<b>{$user->name}</b>) ត្រូវបានភ្ជាប់ជាមួយ Telegram នេះរួចរាល់ហើយ។", $chatId);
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

                $tgUser = TelegramUser::where('telegram_id', $chatId)->with(['userInformation.student', 'userInformation.teacher'])->first();
                if ($tgUser) {
                    // Check Admin Role via User
                    if ($tgUser->user_id) {
                        $user = User::find($tgUser->user_id);
                        if ($user && $user->hasRole('Admin')) {
                            $buttons[] = [
                                ['text' => '📊 Dashboard', 'callback_data' => 'menu_dashboard'],
                                ['text' => '📈 Summary', 'callback_data' => 'menu_summary']
                            ];
                        }
                    }

                    // Check Student/Teacher Role via UserInformation
                    if ($tgUser->userInformation) {
                        if ($tgUser->userInformation->student) {
                            $buttons[] = [['text' => '🎓 អ្នកជានិស្សិត', 'callback_data' => 'menu_info']];
                        } elseif ($tgUser->userInformation->teacher) {
                            $buttons[] = [['text' => '👨‍🏫 អ្នកជាគ្រូ', 'callback_data' => 'menu_info']];
                        }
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
                $tgUser = TelegramUser::where('telegram_id', $chatId)->first();
                if (!$tgUser || !$tgUser->user_id) {
                    TelegramService::sendMessage("❌ អ្នកមិនទាន់បានភ្ជាប់គណនីជាមួយប្រព័ន្ធនៅឡើយទេ។", $chatId);
                    TelegramService::answerCallbackQuery($callbackQuery['id']);
                    return response()->json(['status' => 'ok']);
                }

                $user = User::find($tgUser->user_id);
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
                $totalApplicants = Applicant::count();
                $newToday = Applicant::whereDate('created_at', now())->count();
                $dashText = "📊 <b>Admin Dashboard Summary</b>\n\n";
                $dashText .= "👥 <b>សរុបអ្នកប្រើប្រាស់៖</b> {$totalUsers} នាក់\n";
                $dashText .= "📝 <b>សរុបអ្នកចុះឈ្មោះ៖</b> {$totalApplicants} នាក់\n";
                $dashText .= "✨ <b>ចុះឈ្មោះថ្មីថ្ងៃនេះ៖</b> {$newToday} នាក់\n";
                TelegramService::sendMessage($dashText, $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
            }

            if ($data == 'menu_summary') {
                $statusSummary = Applicant::select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->get();

                $sumText = "📈 <b>របាយការណ៍សង្ខេប (Status)</b>\n\n";
                foreach ($statusSummary as $item) {
                    $statusName = strtoupper($item->status ?: 'N/A');
                    $sumText .= "• {$statusName}: <b>{$item->total}</b> នាក់\n";
                }

                TelegramService::sendMessage($sumText, $chatId);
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

                $tgUser = TelegramUser::where('telegram_id', $chatId)->first();
                $approverId = $tgUser ? $tgUser->user_id : null;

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
        }

        return response()->json(['status' => 'ok']);
    }

    protected function getTelegramUserInfo($chatId)
    {
        $telegramUser = TelegramUser::where('telegram_id', $chatId)->first();
        if ($telegramUser && $telegramUser->user_id) {
            $user = User::find($telegramUser->user_id);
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


            $applicant = Applicant::where('user_id', $user->id)->first();
            if ($applicant) {
                $gender = $applicant->gender == 'male' ? 'ប្រុស' : ($applicant->gender == 'female' ? 'ស្រី' : 'មិនបញ្ជាក់');
                $phone = $applicant->phone ?? 'មិនមាន';
                $infoText .= "• <b>ភេទ៖</b> $gender\n";
                $infoText .= "• <b>លេខទូរស័ព្ទ៖</b> $phone\n";
                $infoText .= "• <b>ស្ថានភាព៖</b> " . strtoupper($applicant->status ?? 'N/A') . "\n";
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
}
