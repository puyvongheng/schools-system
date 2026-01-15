<?php

namespace App\Http\Controllers\Educational\Admin;

use App\Http\Controllers\Controller;
use App\Models\Educational\PublicRegister\Applicant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB; // ប្រើ Transaction

use App\Models\Educational\{Student, AcademicYear,
    MajorPricing,
    StudentRegister,
    StudentEducation,
    StudentDocument
};
use App\Models\{Address, UserInformation};
use App\Models\Educational\{StudentParent, StudentEnrollment, StudentPayment};
use Illuminate\Support\Facades\Storage;
use App\Helpers\FileHelper;


class AdminApplicantController extends Controller
{
    // 1. List All Applicants
    public function index(Request $request)
    {
        $query = Applicant::query()
            ->with([
                'majorDegreeLevel:id,major_id,degree_level_id',
                'majorDegreeLevel.major:id,name',
                'majorDegreeLevel.degreeLevel:id,name',
                'shift:id,name_en',
                'user:id,email',
            ]);

        /* 🔍 SEARCH */
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name_kh', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('app_no', 'like', "%{$search}%")
                    ->orWhereHas(
                        'user',
                        fn($u) =>
                        $u->where('email', 'like', "%{$search}%")
                    )
                    ->orWhereHas(
                        'details',
                        fn($d) =>
                        $d->where('father_phone', 'like', "%{$search}%")
                            ->orWhere('mother_phone', 'like', "%{$search}%")
                    );
            });
        }

        /* 🔎 FILTERS */
        $query->when($request->status, fn($q, $v) => $q->where('status', $v));
        $query->when($request->program_id, fn($q, $v) => $q->where('major_degree_level_id', $v));
        $query->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v));

        /* 🔃 SORTING */
        $allowedSorts = ['created_at', 'updated_at', 'app_no', 'status'];

        if ($request->filled('sort_field') && in_array($request->sort_field, $allowedSorts)) {
            $query->orderBy(
                $request->sort_field,
                $request->sort_order === 'ascend' ? 'asc' : 'desc'
            );
        } else {
            $query->orderBy('created_at', 'desc');
        }

        /* 📄 PAGINATION */
        $applicants = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/Admin/ApplicantList', [
            'applicants' => $applicants,
            'filters' => $request->only([
                'search',
                'status',
                'program_id',
                'shift_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }

    // 2. Show Single Applicant Detail
    public function show($id)
    {
        $applicant = Applicant::with([
        'details', 
        'payment', 
        'user',
            // Major & Degree info

            // 'majorDegreeLevel',
            'majorDegreeLevel.major', 
         'majorDegreeLevel.degreeLevel',
        'shift'
          ])
            ->findOrFail($id);


        return Inertia::render('Educational/Admin/ApplicantDetail', [
            'applicant' => $applicant
        ]);
    }

    // 3. Update Status (Approve/Reject)
    // 🔥 UPDATED: Update Status with Reason/Note
    public function updateStatus(Request $request, $id)
    {
        // 1. Validate: បើ Reject ឬ Action Required ទាមទារឱ្យមាន Note
        $request->validate([
            'status' => 'required|in:verified,rejected,admitted,pending',
            'note'   => 'nullable|string|max:500', // ដាក់ហេតុផល (Optional ឬ Required តាមចិត្តបង)
        ]);

        // $applicant = Applicant::findOrFail($id);
        $applicant = Applicant::with(['details', 'user'])->findOrFail($id);




        // ប្រើ DB Transaction ដើម្បីធានាថាទិន្នន័យមិនបាត់បង់នៅពាក់កណ្តាលផ្លូវ
        DB::transaction(
            function () use ($request, $applicant) {

                // 1. បើ Status ប្តូរទៅជា 'admitted' ហើយសិស្សនេះមិនទាន់មានទិន្នន័យក្នុង Table students
                if ($request->status === 'verified' && $applicant->status !== ' ') {
                    $academicYear = AcademicYear::currentYear();
                    if (!$academicYear) {
                        throw new \Exception('No active academic year configured.');
                    }

                    $avatar = FileHelper::copyToStudent(
                        $applicant->photo,
                        'avatars'
                    );

                    $userInfo = UserInformation::updateOrCreate(
                        [
                            'user_id' => $applicant->user_id, // unique key
                        ],
                        [
                            'first_name'        => $applicant->first_name,
                            'last_name'         => $applicant->last_name,
                            'latin_first_name'  => $applicant->latin_first_name,
                            'latin_last_name'   => $applicant->latin_last_name,
                            'gender'            => $applicant->gender,
                            'dob'               => $applicant->dob,
                            'profession'        => $applicant->job,
                            'phone'             => $applicant->phone,
                            'avatar'            => $avatar,


                        ]
                    );

                    $birthAddress = Address::updateOrCreate(
                        ['id' => $userInfo->birth_address_id],
                        [
                            'address_line1' => $applicant->details->pob_address_detail,
                            'village'       => $applicant->details->pob_village,
                            'commune'       => $applicant->details->pob_commune,
                            'district'      => $applicant->details->pob_district,
                            'province'      => $applicant->details->pob_province,
                            'country'       => 'Cambodia',
                        ]
                    );
                    $currentAddress = Address::updateOrCreate(
                        ['id' => $userInfo->current_address_id],
                        [
                            'address_line1' => $applicant->details->current_address_detail,
                            'village'       => $applicant->details->current_village,
                            'commune'       => $applicant->details->current_commune,
                            'district'      => $applicant->details->current_district,
                            'province'      => $applicant->details->current_province,
                            'country'       => 'Cambodia',
                        ]
                    );
                    $userInfo->update([
                        'birth_address_id'   => $birthAddress->id,
                        'current_address_id' => $currentAddress->id,
                    ]);





                    $student = Student::updateOrCreate(
                        [
                            // 'code' => $applicant->app_no

                            'code' => 'STU-' . strtoupper(substr(uniqid(), -6)),

                        ],
                        [
                            'user_information_id' => $userInfo->id,
                            'school_id' => 1,
                            'academic_year_id' => $academicYear->id,
                            'status' => 'active',
                        ]
                    );







                    if ($applicant->major_pricing_id) {

                        $studentEnrollment = StudentEnrollment::firstOrCreate(
                            [
                                'student_id'       => $student->id, //get id studen 
                                'academic_year_id' => $academicYear->id,
                            ],

                            [
                                'year_level' => 1,
                                'major_id'               => $applicant->major_id,
                                'major_degree_level_id'  => $applicant->major_degree_level_id,
                                'major_pricing_id'       => $applicant->major_pricing_id,
                                'shift_id'               => $applicant->shift_id,
                                'enrolled_at'            => now(),
                            ]
                        );


                        //  register student payment record
                        $tuition_fee = MajorPricing::find($applicant->major_pricing_id)?->tuition_fee ?? 0;
                        $discount_type = MajorPricing::find($applicant->major_pricing_id)?->discount_type ?? null;
                        $discount_value = MajorPricing::find($applicant->major_pricing_id)?->discount_value ?? 0;

                        if ($discount_type === 'fixed') {
                            $tuition_fee -= $discount_value;
                        } elseif ($discount_type === 'percent') {
                            $tuition_fee -= ($tuition_fee * $discount_value / 100);
                        }


                        StudentRegister::firstOrCreate(
                            [
                                'student_id'             => $student->id,
                                'student_enrollment_id'  => $studentEnrollment->id,
                                'major_pricing_id'       => $applicant->major_pricing_id,
                            ],
                            [
                                'tuition_fee' => $tuition_fee,       
                                'status'      => 'registered',
                            ]
                        );
                    }

                    if ($applicant->details) {



                        StudentEducation::updateOrCreate(
                            [
                                'student_id' => $student->id,
                            ],
                            [
                                'high_school_name' => $applicant->details->high_school_name,
                                'high_school_year' => $applicant->details->high_school_year,
                                'diploma_no'       => $applicant->details->diploma_no,
                                'diploma_grade'    => $applicant->details->diploma_grade,
                            ]
                        );

                        $identityCardPhoto = FileHelper::copyToStudent(
                            $applicant->details->identity_card_photo,
                            'students/identity_cards'
                        );
                        $diplomaImage = FileHelper::copyToStudent(
                            $applicant->details->high_school_diploma_image,
                            'students/diplomas'
                        );

                        StudentDocument::updateOrCreate(
                            [
                                'student_id' => $student->id,
                            ],
                            [
                                'identity_card_no'           => $applicant->details->identity_card_no,
                                'identity_card_photo'       => $identityCardPhoto,
                                'high_school_diploma_image' => $diplomaImage,
                            ]
                        );
                    }






                    // C. បង្កើតទិន្នន័យអាណាព្យាបាល (Parents)
                    if ($applicant->details) {
                        // --- 1. ឪពុក (Dad) ---
                        if ($applicant->details->father_first_name) {
                            $dadInfo = UserInformation::updateOrCreate([
                                'first_name' => $applicant->details->father_first_name,
                                'last_name' => $applicant->details->father_last_name,
                                'profession'      => $applicant->job,
                                'phone'      => $applicant->details->father_phone,
                                'gender'     => 'male',
                            ]);
                            StudentParent::updateOrCreate([
                                'student_id'          => $student->id,
                                'user_information_id' => $dadInfo->id,
                                'type'                => 'dad'
                            ]);
                        }
                        // --- 2. ម្តាយ (Mom) ---
                        if ($applicant->details->mother_first_name) {
                            $momInfo = UserInformation::updateOrCreate([
                                'first_name' => $applicant->details->mother_first_name,
                                'last_name' => $applicant->details->mother_last_name,
                                'profession'    => $applicant->mother_job,

                                'phone'      => $applicant->details->mother_phone,
                                'gender'     => 'female',
                            ]);


                            StudentParent::updateOrCreate([
                                'student_id'          => $student->id,
                                'user_information_id' => $momInfo->id,
                                'type'                => 'mom'
                            ]);
                        }
                    }
                }


                // 2. Update Status ចុងក្រោយ
                $applicant->update([
                    'status' => $request->status,
                    'note'   => $request->note ?? $applicant->note,
                ]);
            }
        );
        // 💡 Idea: បងអាចបន្ថែម Function ផ្ញើ Notification ទៅសិស្សនៅទីនេះ
        // if ($request->status == 'action_required') { ... send email ... }

        return redirect()->back()->with('success', 'Applicant status updated successfully!');
    }





    // 4. Delete Applicant (Only if status = rejected)
    public function destroy($id)
    {
        $applicant = Applicant::with('details', 'user')->findOrFail($id);

        if ($applicant->status !== 'rejected') {
            return redirect()->back()->with('error', 'Only rejected applicants can be deleted.');
        }




        DB::transaction(function () use ($applicant) {



            // 🗑️ 1. DELETE FILES FIRST (IMPORTANT)
            if ($applicant->photo) {
                Storage::disk('public')->delete($applicant->photo);
            }

            if ($applicant->details) {
                foreach (
                    [
                        'identity_card_photo',
                        'high_school_diploma_image'
                    ] as $field
                ) {
                    if ($applicant->details->$field) {
                        Storage::disk('public')->delete($applicant->details->$field);
                    }
                }
            }

            if ($applicant->payment?->receipt_image) {
                Storage::disk('public')->delete($applicant->payment->receipt_image);
            }
            if ($applicant->user) {
                $hasUserInformation = $applicant->user->userInformation !== null;
                $hasStudent         = $applicant->user->student !== null;
                $hasTeacher         = $applicant->user->teacher !== null;
                if (!$hasUserInformation && !$hasStudent && !$hasTeacher) {
                    $applicant->user->delete();
                }
            }

            optional($applicant->details)->delete();
            // optional($applicant->user)->delete();
            $applicant->delete();
        });
        return redirect()->back()->with('success', 'Rejected applicant and related data deleted successfully!');
    }
}
