<?php

namespace App\Http\Controllers\Educational\PublicRegister;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Educational\PublicRegister\{Applicant, ApplicantDetail};
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, DB, Auth};
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Services\Notification\TelegramFluent; // <-- បន្ថែមនេះ
use App\Services\Notification\NotificationService; // ប្រសិនបើប្រើ
use App\Jobs\{SendTelegramNotification, SendNotification};


class ApplicantRegisterController extends Controller
{
    public function index()
    {

        if (Auth::check()) {
            $user = Auth::user();
            $existingApplicant = Applicant::where('user_id', $user->id)->first();

            if (
                !$existingApplicant ||
                in_array($existingApplicant->status, ['verified', 'admitted'])
            ) {
                return redirect()->route('dashboard.students');
            }


            if ($existingApplicant && $existingApplicant->status === 'pending') {
            }
        }



        // ... (កូដ index របស់បងត្រឹមត្រូវហើយ មិនបាច់កែទេ) ...
        $userData = null;
        $currentStep = 0;
        $shifts = StudyShift::all();
        $majorDegreeLevels = \App\Models\Educational\Structure\MajorDegreeLevel::all();


        $latestAcademicYear = \App\Models\Educational\Calendar\AcademicYear::where('status', true)->orderByDesc('id')->first();



        $curriculums = collect();
        if ($latestAcademicYear) {
            $curriculums = \App\Models\Educational\Curriculum\Curriculum::with([
                'academicYear',
                'semester',
                'studyShift',
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel'
            ])->where('is_active', true)
                ->where('academic_year_id', $latestAcademicYear->id)
                ->get();
        }



        if (Auth::check()) {
            $user = Auth::user();
            $applicant = Applicant::where('user_id', $user->id)->with('details')->first();


            $userData = [
                'user_id' => $user->id,
                'email' => $user->email,
                // photo
                'photo' => $applicant?->photo,
                'note' => $applicant?->note,

                'applicant_id' => $applicant?->id,

                'first_name' => $applicant?->first_name,
                'last_name' => $applicant?->last_name,

                'latin_first_name' => $applicant?->latin_first_name,
                'latin_last_name' => $applicant?->latin_last_name,


                'job' => $applicant?->job,
                'phone' => $applicant?->phone,



                'gender' => $applicant?->gender,
                'dob' => $applicant?->dob,
                'major_degree_level_id' => $applicant?->major_degree_level_id ?? $majorDegreeLevels->first()->id,
                'curriculum_id' => $applicant?->curriculum_id,

                'shift_id' => $applicant?->shift_id ?? 1,
                'year_level' => $applicant?->year_level ?? 1,

                'high_school_name' => $applicant?->details?->high_school_name,


                'high_school_year' => $applicant?->details?->high_school_year,
                'diploma_grade' => $applicant?->details?->diploma_grade,
                'identity_card_photo' => $applicant?->details?->identity_card_photo,
                'high_school_diploma_image' => $applicant?->details?->high_school_diploma_image,




                'father_first_name' => $applicant?->details?->father_first_name,
                'father_last_name' => $applicant?->details?->father_last_name,
                'father_phone' => $applicant?->details?->father_phone,
                'father_job' => $applicant?->details?->father_job,



                'mother_first_name' => $applicant?->details?->mother_first_name,
                'mother_last_name' => $applicant?->details?->mother_last_name,
                'mother_phone' => $applicant?->details?->mother_phone,
                'mother_job' => $applicant?->details?->mother_job,


                'pob_province' => $applicant?->details?->pob_province,
                'pob_district' => $applicant?->details?->pob_district,
                'pob_commune' => $applicant?->details?->pob_commune,
                'pob_village' => $applicant?->details?->pob_village,
                'pob_address_detail' => $applicant?->details?->pob_address_detail,

                'current_province' => $applicant?->details?->current_province,
                'current_district' => $applicant?->details?->current_district,
                'current_commune' => $applicant?->details?->current_commune,
                'current_village' => $applicant?->details?->current_village,
                'current_address_detail' => $applicant?->details?->current_address_detail,


            ];

            if ($applicant?->details)
                $currentStep = 2;
            if ($applicant->status == 'pending')
                $currentStep = 3;
            elseif ($applicant)
                $currentStep = 1;
        }

        $tuitionFees = collect();
        if ($latestAcademicYear) {
            $tuitionFees = \App\Models\Educational\TuitionFee::where('academic_year_id', $latestAcademicYear->id)
                ->where('is_active', true)
                ->get();
        }

        return Inertia::render('Educational/PublicRegister/Register', [
            'existingData' => $userData,
            'initialStep' => $currentStep,
            'dropdowns' => [
                'shifts' => $shifts,
                'majorDegreeLevels' => $majorDegreeLevels,
                'curriculums' => $curriculums,
                'tuitionFees' => $tuitionFees,
            ],
        ]);
    }


    public function downloadRegistrationPdf(Applicant $applicant)
    {
        try {
            // Load relationships with null-safe handling
            $applicant->load([
                'curriculum.academicYear',
                'user',
                'details',
                'majorDegreeLevel.major',
                'majorDegreeLevel.degreeLevel',
                'shift',
            ]);

            // Ensure required data exists before rendering
            $this->validateApplicantData($applicant);

            $html = view('Educational.pdf.registration_form', [
                'applicant' => $applicant,
                'exportedAt' => now()->format('d/m/Y'),
            ])->render();


            // Initialize mPDF with optimized settings for Khmer text
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4-L',  // Landscape A4
                'default_font' => 'battambang',  // Good for default text

                'margin_top' => 35,      // space for header
                'margin_bottom' => 20,   // space for footer
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'autoArabic' => true,
                'useSubstitutions' => false,

                'useOTL' => 0,              // បន្ថែមត្រង់នេះ៖ បិទ OTL ជា Global
                'simpleTables' => true,      // ជួយឱ្យការ Render តារាងលឿនជាងមុន

                'fontDir' => [public_path('fonts')],

                'fontdata' => [
                    'battambang' => [
                        'R' => 'KhmerOSbattambang.ttf',
                        'useOTL' => 0x80, // ប្រើ 0x80 ដើម្បីឱ្យអក្សរមានជើងស្អាត
                    ],
                    'muol' => [
                        'R' => 'KHMMOOL.TTF',
                        'useOTL' => 0x00, // ប្តូរពី 0xFF មក 0x00
                    ],
                    'tacteng' => [
                        'R' => 'TACTENG.TTF',
                        'useOTL' => 0x00,
                    ],
                ],

            ]);

            $mpdf->dpi = 300;
            $mpdf->SetFontSize(12);
            $mpdf->SetProtection(['print'], '', 'admin123');

            // Add watermark text
            $mpdf->SetWatermarkText('MCU - សាកលវិទ្យាល័យជាតិមានជ័យ');
            $mpdf->showWatermarkText = true;
            $mpdf->watermark_font = 'battambang';
            $mpdf->watermarkTextAlpha = 0.05;

            // Add watermark image (logo)
            $logoPath = public_path('img/logo/tra.png');
            if (file_exists($logoPath)) {
                $mpdf->watermarkImageAlpha = 0.5;
                $mpdf->SetWatermarkImage(
                    $logoPath,
                    $mpdf->watermarkImageAlpha,
                    [60, 60],    // [width, height] in mm
                    [130, 20]    // [x, y] position
                );
                $mpdf->showWatermarkImage = true;
            }

            $mpdf->SetTitle('ពាក្យចុះឈ្មោះសិស្ស');

            // Write HTML with error handling for rendering issues
            try {
                $mpdf->WriteHTML($html);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('PDF rendering warning (non-fatal): ' . $e->getMessage());
                // Continue anyway - some rendering issues are non-fatal
            }

            return $mpdf->Output(
                'registration_' . ($applicant->app_no ?? 'document') . '.pdf',
                'I' // D = download | I = preview
            );

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('PDF Download Error: ' . $e->getMessage(), [
                'applicant_id' => $applicant->id ?? null,
                'applicant_name' => ($applicant->first_name ?? '') . ' ' . ($applicant->last_name ?? ''),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Validate that applicant has required data for PDF generation
     * 
     * @param Applicant $applicant
     * @throws \Exception
     */
    private function validateApplicantData(Applicant $applicant): void
    {
        $requiredFields = [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'gender' => 'Gender',
            'dob' => 'Date of birth',
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($applicant->{$field})) {
                throw new \Exception("Applicant is missing required field: {$label}");
            }
        }
    }


    // 🔥 KACH (FIXED SAVE FUNCTION)
    public function save(Request $request)
    {

        $step = $request->integer('current_step', 0);

        $userId = Auth::id() ?? $request->input('user_id');

        return DB::transaction(function () use ($request, $step, $userId) {

            $applicantId = $request->input('applicant_id');
            $applicant = null;
            if ($applicantId) {
                $applicant = Applicant::find($applicantId);
            }

            // --- STEP 1: ACCOUNT & BLANK APPLICANT ---
            if ($step === 0 || $request->filled('email')) {
                $isTelegram = $request->filled('telegram_id');

                $request->validate([
                    'email' => [
                        $isTelegram ? 'nullable' : 'required',
                        'email',
                        Rule::unique('users')->ignore($userId)
                    ],
                    'password' => ($userId || $isTelegram) ? 'nullable|min:6' : 'required|min:6',
                ]);

                // Generate dummy email for telegram users if email is blank
                $email = $request->email ?: "tg_{$request->telegram_id}@mcu.edu.kh";
                $tempName = $request->email ? explode('@', $request->email)[0] : "tg_user_{$request->telegram_id}";

                $userData = ['name' => $tempName, 'email' => $email];
                if ($request->filled('password')) {
                    $userData['password'] = Hash::make($request->password);
                } elseif (!$userId) {
                    // For new users through Telegram (who don't provide a password)
                    // We generate a long random password as they will login via Telegram ID anyway
                    $userData['password'] = Hash::make(Str::random(32));
                }


                $user = User::updateOrCreate(
                    [
                        'id' => $userId
                    ],
                    $userData
                );

                if (!Auth::check()) {
                    Auth::login($user, true); // true = remember
                }

                $userId = $user->id;

                // --- Sync Telegram Info (If from Mini App) ---
                if ($request->filled('telegram_id')) {
                    // Make sure it's not already linked to another user
                    $existing = \App\Models\UserInformation\TelegramUser::where('telegram_id', $request->telegram_id)
                        ->where('user_id', '!=', $userId)->first();

                    if ($existing) {
                        abort(400, 'Telegram នេះបានភ្ជាប់ជាមួយគណនីផ្សេងរួចហើយ។ សូមប្រើ Telegram ផ្សេង។');
                    }

                    $telegramUserRecord = \App\Models\UserInformation\TelegramUser::where('user_id', $userId)->first();
                    $isNewlyLinked = !$telegramUserRecord || $telegramUserRecord->telegram_id != $request->telegram_id;

                    \App\Models\UserInformation\TelegramUser::updateOrCreate(
                        ['user_id' => $userId],
                        [
                            'telegram_id' => $request->telegram_id,
                            'username' => $request->telegram_username,
                            'first_name' => $request->telegram_first_name,
                            'last_name' => $request->telegram_last_name,
                        ]
                    );

                    if ($isNewlyLinked) {
                        $displayName = $user->email ?? $user->name;
                        SendTelegramNotification::dispatch(
                            TelegramFluent::make()
                                ->chat($request->telegram_id)
                                ->title("✅ ជោគជ័យ - ភ្ជាប់ Telegram")
                                ->message("អ្នកបានភ្ជាប់គណនី (Email ឬ ឈ្មោះ): {$displayName} ជាមួយ Telegram ដោយជោគជ័យ។")
                        );
                    }
                }
                $applicant = Applicant::firstOrCreate(
                    ['user_id' => $userId],
                    [
                        'app_no' => 'STU-' . strtoupper(Str::random(8)),
                        'status' => 'draft',
                    ]
                );
                $applicantId = $applicant->id;
            }


            // --- STEP 2: FILL APPLICANT INFO ---
            $shouldSaveApplicant = ($step === 1);

            if ($shouldSaveApplicant) {

                //  update status to 
                $applicantData = [
                    'status' => $step === 2 ? 'pending' : 'draft',
                ];

                // Update តែអ្វីដែល User បញ្ជូនមក
                if ($request->filled('first_name'))
                    $applicantData['first_name'] = $request->first_name;
                if ($request->filled('last_name'))
                    $applicantData['last_name'] = $request->last_name;
                if ($request->filled('latin_first_name'))
                    $applicantData['latin_first_name'] = $request->latin_first_name;
                if ($request->filled('latin_last_name'))
                    $applicantData['latin_last_name'] = $request->latin_last_name;
                if ($request->filled('job'))
                    $applicantData['job'] = $request->job;
                if ($request->filled('phone'))
                    $applicantData['phone'] = $request->phone;
                if ($request->filled('gender'))
                    $applicantData['gender'] = $request->gender;
                if ($request->filled('dob'))
                    $applicantData['dob'] = $request->dob;
                if ($request->filled('curriculum_id'))
                    $applicantData['curriculum_id'] = $request->curriculum_id;
                if ($request->filled('major_degree_level_id'))
                    $applicantData['major_degree_level_id'] = $request->major_degree_level_id;
                if ($request->filled('shift_id'))
                    $applicantData['shift_id'] = $request->shift_id;
                if ($request->filled('year_level'))
                    $applicantData['year_level'] = $request->year_level;


                // Handle photo upload
                if ($request->hasFile('photo')) {

                    $oldPhoto = $applicant->photo ?? null;

                    if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                        Storage::disk('public')->delete($oldPhoto);
                    }

                    $applicantData['photo'] = $request
                        ->file('photo')
                        ->store('applicants/photos', 'public');
                }



                Applicant::where('id', $applicantId)->update($applicantData);
            }


            // --- STEP 3: DETAILS ---
            // ... (Logic នៅដដែល) ...
            $shouldSaveDetails = ($step === 2) || $request->filled('father_job');


            if ($applicantId && $shouldSaveDetails) {
                $detailData = [];

                if ($request->filled('father_first_name'))
                    $detailData['father_first_name'] = $request->father_first_name;
                if ($request->filled('father_last_name'))
                    $detailData['father_last_name'] = $request->father_last_name;

                if ($request->filled('father_phone'))
                    $detailData['father_phone'] = $request->father_phone;
                if ($request->filled('father_job'))
                    $detailData['father_job'] = $request->father_job;


                if ($request->filled('mother_first_name'))
                    $detailData['mother_first_name'] = $request->mother_first_name;
                if ($request->filled('mother_last_name'))
                    $detailData['mother_last_name'] = $request->mother_last_name;

                if ($request->filled('mother_phone'))
                    $detailData['mother_phone'] = $request->mother_phone;
                if ($request->filled('mother_job'))
                    $detailData['mother_job'] = $request->mother_job;



                // Emergency Contact
                if ($request->filled('high_school_name'))
                    $detailData['high_school_name'] = $request->high_school_name;
                if ($request->filled('high_school_year'))
                    $detailData['high_school_year'] = $request->high_school_year;
                if ($request->filled('diploma_grade'))
                    $detailData['diploma_grade'] = $request->diploma_grade; // a b c d e f


                // High School Diploma Image​ សញ្ញាបត្រ បាក់ឌុប
                if ($request->hasFile('high_school_diploma_image')) {
                    $diplomaImagePath = $request->file('high_school_diploma_image')->store('applicants/diplomas', 'public');
                    $detailData['high_school_diploma_image'] = $diplomaImagePath;
                }


                // អត្តសញ្ញាណប័ណ្ណ
                if ($request->hasFile('identity_card_photo')) {
                    $identityCardPhotoPath = $request->file('identity_card_photo')->store('applicants/identity_cards', 'public');
                    $detailData['identity_card_photo'] = $identityCardPhotoPath;
                }



                //  Place of Birth
                if ($request->filled('pob_province'))
                    $detailData['pob_province'] = $request->pob_province;
                if ($request->filled('pob_district'))
                    $detailData['pob_district'] = $request->pob_district;
                if ($request->filled('pob_commune'))
                    $detailData['pob_commune'] = $request->pob_commune;
                if ($request->filled('pob_village'))
                    $detailData['pob_village'] = $request->pob_village;
                if ($request->filled('pob_address_detail'))
                    $detailData['pob_address_detail'] = $request->pob_address_detail;

                //  Current address
                if ($request->filled('current_province'))
                    $detailData['current_province'] = $request->current_province;
                if ($request->filled('current_district'))
                    $detailData['current_district'] = $request->current_district;
                if ($request->filled('current_commune'))
                    $detailData['current_commune'] = $request->current_commune;
                if ($request->filled('current_village'))
                    $detailData['current_village'] = $request->current_village;
                if ($request->filled('current_address_detail'))
                    $detailData['current_address_detail'] = $request->current_address_detail;





                // 
                $applicantData = [
                    'status' => $step === 2 ? 'pending' : 'draft',
                ];


                if ($request->filled('curriculum_id'))
                    $applicantData['curriculum_id'] = $request->curriculum_id;
                if ($request->filled('major_degree_level_id'))
                    $applicantData['major_degree_level_id'] = $request->major_degree_level_id;
                if ($request->filled('shift_id'))
                    $applicantData['shift_id'] = $request->shift_id;
                $applicant = Applicant::updateOrCreate(['id' => $applicantId], $applicantData);



                if (!empty($detailData)) {

                    ApplicantDetail::updateOrCreate(
                        ['applicant_id' => $applicantId],
                        $detailData
                    );
                }




                SendTelegramNotification::dispatch(
                    TelegramFluent::make()
                        ->chat("7797068349")
                        ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                        ->subtitle("ស្ថានភាព៖ {$applicant->status}")
                        ->nav(["Dashboard", "Students", "Registration"])
                        ->message(
                            "👤 {$applicant->last_name} {$applicant->first_name} បានចុះឈ្មោះ។"
                        )
                );

                SendNotification::dispatch(
                    NotificationService::toAdmins()
                        ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                        ->subtitle("👤 {$applicant->first_name} {$applicant->last_name} បានចុះឈ្មោះ។")
                        ->icon("🟦")
                        ->tags(["student", "registration", "system"])
                        ->category("student_registration")
                        ->message("👤 {$applicant->first_name} {$applicant->last_name} បានចុះឈ្មោះ។")
                );



                // 🔥 ONLY SEND NOTIFICATIONS WHEN STEP 2 IS COMPLETED
                // if ($step === 2) {

                //     // 1. Telegram
                //     TelegramFluent::make()
                //             ->chat("7797068349")
                //             ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                //             ->subtitle("ស្ថានភាព៖ បានបញ្ចប់ដោយជោគជ័យ")
                //             ->nav(["Dashboard", "Students", "Registration"])
                //             ->message(
                //         "👤 {['last_name']} {['first_name']} បានចុះឈ្មោះ។"

                //     )

                //         ->footer("✔️ ផ្ញើដោយប្រព័ន្ធ Student Management System")
                //         ->send();
                //         // 2. System Notification (Database)
                //         NotificationService::toAdmins()
                //             ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                //             ->subtitle("👤'first_name']} បានចុះឈ្មោះ។")
                //             ->icon("🟦")
                //             ->tags(["student", "registration", "system"])
                //             ->category("student_registration")
                //             ->priority(2)
                //             ->meta([
                //                 "registered_at" => now()->format("Y-m-d H:i"),
                //             ])
                //             ->message("👤 {['last_name']} {['first_name']} បានចុះឈ្មោះ។")

                //             ->actions([
                //                 ["label" => "👁 មើលសិស្ស", "action" => "open_url", "type" => "primary"],
                //             ])
                //             ->success("ការចុះឈ្មោះត្រូវបានបញ្ចប់ដោយជោគជ័យ")
                //             ->send();
                // }   



            }

            return response()->json([
                'message' => 'Saved successfully',
                'user_id' => $userId,
                'applicant_id' => $applicantId, // ឥឡូវនេះ applicant_id នឹងមានតាំងពី Step 0
                'status' => $step === 2 ? 'pending' : 'draft'
            ]);
        });
    }

    public function telegramLogin(Request $request)
    {
        $telegramId = $request->input('telegram_id');
        if (!$telegramId)
            return response()->json(['success' => false]);

        $telegramUser = \App\Models\UserInformation\TelegramUser::with('user')->where('telegram_id', $telegramId)->first();

        if ($telegramUser && $telegramUser->user) {
            if (!Auth::check() || Auth::id() !== $telegramUser->user_id) {
                Auth::login($telegramUser->user, true); // true = remember
                return response()->json(['success' => true]);
            }
            return response()->json(['success' => true]); // already logged in
        }

        return response()->json(['success' => false]);
    }
}
