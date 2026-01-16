<?php

namespace App\Http\Controllers\Educational\PublicRegister;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Educational\PublicRegister\Applicant;
use App\Models\Educational\PublicRegister\ApplicantDetail;
use App\Models\Educational\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

use App\Services\Notification\{NotificationService, TelegramFluent};


class ApplicantRegisterController extends Controller
{
    public function index()
    {
         if (Auth::check()) {
            $user = Auth::user();
            $existingApplicant = Applicant::where('user_id', $user->id)->first();
            if ($existingApplicant && in_array($existingApplicant->status, ['verified', 'admitted'])) {
                return redirect('/');
            }
            if ($existingApplicant && $existingApplicant->status === 'pending') {
            }
        }
        

        
        // ... (កូដ index របស់បងត្រឹមត្រូវហើយ មិនបាច់កែទេ) ...
        $userData = null;
        $currentStep = 0;
        $shifts =StudyShift::all();
        $majorDegreeLevels = \App\Models\Educational\MajorDegreeLevel::all();
        $schools = \App\Models\Educational\School::all();

        // ក្នុង ApplicantRegisterController.php
        $major_pricing = \App\Models\Educational\MajorPricing::with([
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel'
        ])->where('is_active', true)->get();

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
                'major_pricing_id' => $applicant?->major_pricing_id,

                'shift_id' => $applicant?->shift_id ?? 1,

                'high_school_name' => $applicant?->details?->high_school_name,


                'high_school_year' => $applicant?->details?->high_school_year,
                'diploma_grade' => $applicant?->details?->diploma_grade,
                'identity_card_photo' => $applicant?->details?->identity_card_photo,
                'high_school_diploma_image' => $applicant?->details?->high_school_diploma_image,

                'school_id' => $applicant?->school_id ?? $schools->first()->id,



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
            if ($applicant?->details) $currentStep = 2;
            elseif ($applicant) $currentStep = 1;
        }

        return Inertia::render('Educational/PublicRegister/Register', [
            'existingData' => $userData,
            'initialStep' => $currentStep,
            'dropdowns' => [
                'shifts' => $shifts,
                'majorDegreeLevels' => $majorDegreeLevels,
                'major_pricing' => $major_pricing,
                'schools' => $schools,
            ],
        ]);
    }

    // 🔥 KACH (FIXED SAVE FUNCTION)
    public function save(Request $request)
    {

        $step = $request->integer('current_step', 0);

        $userId = Auth::id() ?? $request->input('user_id');

        return DB::transaction(function () use ($request, $step, $userId) {

            $applicantId = $request->input('applicant_id');

            // --- STEP 1: ACCOUNT & BLANK APPLICANT ---
            if ($step === 0 || $request->filled('email')) {
                $request->validate([
                    'email' => ['required', 'email', Rule::unique('users')->ignore($userId)],
                    'password' => $userId ? 'nullable|min:6' : 'required|min:6',
                ]);
                $tempName = explode('@', $request->email)[0];
                $userData = ['name' => $tempName, 'email' => $request->email];
                if ($request->filled('password')) {
                    $userData['password'] = Hash::make($request->password);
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
                $applicant = Applicant::firstOrCreate(
                    ['user_id' => $userId],
                    [
                        'app_no' => 'APP-' . strtoupper(Str::random(8)),
                        'status' => 'draft',
                    ]
                );
                $applicantId = $applicant->id;
            }


            // --- STEP 2: FILL APPLICANT INFO ---
            $shouldSaveApplicant = ($step === 1);

            if ($shouldSaveApplicant) {


                // if ($step === 1) {
                //     $request->validate([
                //         'photo' => 'required|image|max:2048',
                //         'first_name' => 'required',
                //         'last_name' => 'required',
                //         'latin_first_name' => 'required',
                //         'latin_last_name' => 'required',
                //         'job' => 'required',
                //         'phone' => 'required',
                //         'gender' => 'required',
                //         'dob' => 'required|date',
                //     ]);
                // }


                $applicantData = [
                    'status' => $step === 2 ? 'pending' : 'draft',
                ];

                // Update តែអ្វីដែល User បញ្ជូនមក
                if ($request->filled('first_name')) $applicantData['first_name'] = $request->first_name;
                if ($request->filled('last_name')) $applicantData['last_name'] = $request->last_name;
                if ($request->filled('latin_first_name')) $applicantData['latin_first_name'] = $request->latin_first_name;
                if ($request->filled('latin_last_name')) $applicantData['latin_last_name'] = $request->latin_last_name;
                if ($request->filled('job')) $applicantData['job'] = $request->job;
                if ($request->filled('phone')) $applicantData['phone'] = $request->phone;
                if ($request->filled('gender')) $applicantData['gender'] = $request->gender;
                if ($request->filled('dob')) $applicantData['dob'] = $request->dob;
                if ($request->filled('major_pricing_id')) $applicantData['major_pricing_id'] = $request->major_pricing_id;
                if ($request->filled('major_degree_level_id')) $applicantData['major_degree_level_id'] = $request->major_degree_level_id;
                if ($request->filled('shift_id')) $applicantData['shift_id'] = $request->shift_id;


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
                // Parent Info 
                if ($request->filled('father_first_name')) $detailData['father_first_name'] = $request->father_first_name;
                if ($request->filled('father_last_name')) $detailData['father_last_name'] = $request->father_last_name;

                if ($request->filled('father_phone')) $detailData['father_phone'] = $request->father_phone;
                if ($request->filled('father_job')) $detailData['father_job'] = $request->father_job;


                if ($request->filled('mother_first_name')) $detailData['mother_first_name'] = $request->mother_first_name;
                if ($request->filled('mother_last_name')) $detailData['mother_last_name'] = $request->mother_last_name;

                if ($request->filled('mother_phone')) $detailData['mother_phone'] = $request->mother_phone;
                if ($request->filled('mother_job')) $detailData['mother_job'] = $request->mother_job;



                // Emergency Contact
                if ($request->filled('high_school_name')) $detailData['high_school_name'] = $request->high_school_name;
                if ($request->filled('high_school_year')) $detailData['high_school_year'] = $request->high_school_year;
                if ($request->filled('diploma_grade')) $detailData['diploma_grade'] = $request->diploma_grade; // a b c d e f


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
                if ($request->filled('pob_province')) $detailData['pob_province'] = $request->pob_province; 
                if ($request->filled('pob_district')) $detailData['pob_district'] = $request->pob_district;
                if ($request->filled('pob_commune')) $detailData['pob_commune'] = $request->pob_commune;
                if ($request->filled('pob_village')) $detailData['pob_village'] = $request->pob_village;
                if ($request->filled('pob_address_detail')) $detailData['pob_address_detail'] = $request->pob_address_detail;

                //  Current address
                if ($request->filled('current_province')) $detailData['current_province'] = $request->current_province;
                if ($request->filled('current_district')) $detailData['current_district'] = $request->current_district;
                if ($request->filled('current_commune')) $detailData['current_commune'] = $request->current_commune;
                if ($request->filled('current_village')) $detailData['current_village'] = $request->current_village;
                if ($request->filled('current_address_detail')) $detailData['current_address_detail']   = $request->current_address_detail;     



                if (!empty($detailData)) {
                    ApplicantDetail::updateOrCreate(
                        ['applicant_id' => $applicantId],
                        $detailData
                    );
                }



                // 🔥 ONLY SEND NOTIFICATIONS WHEN STEP 2 IS COMPLETED
                if ($step === 2) {

                    // 1. Telegram
                    TelegramFluent::make()
                            ->chat("7797068349")
                            ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                            ->subtitle("ស្ថានភាព៖ បានបញ្ចប់ដោយជោគជ័យ")
                            ->nav(["Dashboard", "Students", "Registration"])
                            ->message(
                                "👤 {['last_name']} {['first_name']} បានចុះឈ្មោះ។"
                                

                            )

                        ->footer("✔️ ផ្ញើដោយប្រព័ន្ធ Student Management System")
                        ->send();
                        // 2. System Notification (Database)
                        NotificationService::toAdmins()
                            ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                            ->subtitle("👤'first_name']} បានចុះឈ្មោះ។")
                            ->icon("🟦")
                            ->tags(["student", "registration", "system"])
                            ->category("student_registration")
                            ->priority(2)
                            ->meta([
                                "registered_at" => now()->format("Y-m-d H:i"),
                            ])
                            ->message("👤 {['last_name']} {['first_name']} បានចុះឈ្មោះ។")

                            ->actions([
                                ["label" => "👁 មើលសិស្ស", "action" => "open_url", "type" => "primary"],
                            ])
                            ->success("ការចុះឈ្មោះត្រូវបានបញ្ចប់ដោយជោគជ័យ")
                            ->send();
                }   



            }

            return response()->json([
                'message' => 'Saved successfully',
                'user_id' => $userId,
                'applicant_id' => $applicantId, // ឥឡូវនេះ applicant_id នឹងមានតាំងពី Step 0
                'status' => $step === 2 ? 'pending' : 'draft'
            ]);
        });
    }
}