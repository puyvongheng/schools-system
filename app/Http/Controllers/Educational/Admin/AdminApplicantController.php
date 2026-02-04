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
    StudentDocument,
    Major,
    DegreeLevel,
    StudyShift
};
use App\Models\{Address, UserInformation};
use App\Models\Educational\{StudentParent, StudentEnrollment, StudentPayment};
use Illuminate\Support\Facades\Storage;
use App\Helpers\FileHelper;
use Illuminate\Database\Eloquent\Builder;

class AdminApplicantController extends Controller
{





    private function applyFilters(Builder $query, Request $request)
    {
        // 🔍 SEARCH
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($subQ) use ($search) {
                $subQ->where('full_name_kh', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('app_no', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"))
                    ->orWhereHas('details', function ($d) use ($search) {
                        $d->where('father_phone', 'like', "%{$search}%")
                            ->orWhere('mother_phone', 'like', "%{$search}%");
                    });
            });
        });


        // 🔎 FILTERS
        // Status (Support both String and Array)
        $query->when($request->status, function ($q, $status) {
            $statuses = is_array($status) ? $status : [$status];
            $q->whereIn('status', $statuses);
        });

        $query->when($request->program_id, fn($q, $v) => $q->where('major_degree_level_id', $v));
        $query->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v));

        // 🔃 SORTING
        $allowedSorts = ['id', 'created_at', 'updated_at', 'app_no', 'status']; // Fixed typo 'reated_at'

        if ($request->filled('sort_field') && in_array($request->sort_field, $allowedSorts)) {
            $direction = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            // Only sort if direction is present
            if ($request->sort_order) {
                $query->orderBy($request->sort_field, $direction);
            }
        } else {
            // Default Sort
            $query->orderBy('created_at', 'desc');
        }
    }




    public function index(Request $request)
    {
        // 1. Base Query & Relationships
        $query = Applicant::query()
            ->with([
                'majorDegreeLevel:id,major_id,degree_level_id',
                'majorDegreeLevel.major:id,name',
                'majorDegreeLevel.degreeLevel:id,name',
                'shift:id,name_en',
                'user:id,email',
            ]);

        if ($request->filled('details')) {
            $query->with('details');
        }

        // 2. ហៅ Function Filter ដាច់ដោយឡែក
        $this->applyFilters($query, $request);

        // 3. Pagination & Return
        $applicants = $query
            ->paginate($request->per_page ?? 10)
            ->withQueryString();


        $dropdowns = [
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name','generations']),
            'majors' => Major::orderBy('name')->get(['id', 'name']),
            'degreeLevels' => DegreeLevel::orderBy('name')->get(['id', 'name']),
            'shifts' => StudyShift::orderBy('name_en')->get(['id', 'name_kh as name']),
        ];



        return Inertia::render('Educational/Admin/ApplicantList', [
            'applicants' => $applicants,
            'dropdowns' => $dropdowns,
       
            'filters' => $request->only([
                'search',
                'status',
                'program_id',
                'shift_id',
                'sort_field',
                'sort_order'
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
            'note'   => 'nullable|string|max:500', 
        ]);
        $applicant = Applicant::with(['details', 'user'])->findOrFail($id);


        try {
            // ប្រើ DB Transaction ហើយ Return លទ្ធផលចេញមកក្រៅវិញ
            return DB::transaction(function () use ($request, $applicant) {


                // 1. បើ Status ប្តូរទៅជា 'admitted' ហើយសិស្សនេះមិនទាន់មានទិន្នន័យក្នុង Table students
                if ($request->status === 'verified' && $applicant->status !== ' ') {


                    // 🛑 UPDATE MAX STUDENTS (កាត់ចំនួនសិស្ស -1)
                    if ($applicant->major_pricing_id) {
                        // ប្រើ lockForUpdate ដើម្បី "កាន់" ទិន្នន័យនេះសិន កុំឱ្យអ្នកផ្សេងកែបានក្នុងពេលដំណាលគ្នា
                        $pricing = MajorPricing::lockForUpdate()->find($applicant->major_pricing_id);

                        if ($pricing) {
                            // ពិនិត្យមើលសិន ថាមានកន្លែងទំនេរឬអត់?
                            if ($pricing->max_students <= 0) {
                                throw new \Exception("❌ មិនអាចចុះឈ្មោះបានទេ! ជំនាញនេះពេញចំនួនកំណត់ហើយ (0 seats left)។");
                            }

                            // ✅ កាត់បន្ថយចំនួនសិស្ស 1 នាក់ (max_students - 1)
                            $pricing->decrement('max_students');
                        }
                    }



                    // A. រៀបចំឆ្នាំសិក្សា
                    $academicYear = AcademicYear::currentYear();
                    if (!$academicYear) {
                        throw new \Exception('No active academic year configured.');
                    }


                    // Move Profile Photo
                    $avatar = FileHelper::copyToStudent(
                    $applicant->photo,
                        'avatars'
                    );

                    // C. Update/Create User Information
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
                            'code' => $applicant->app_no
                        ],

                        [
                            'user_information_id' => $userInfo->id,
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
                                'generation_id'  => $academicYear->id,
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


                    // I. Cleanup
                    if ($applicant->payment?->receipt_image) {
                        Storage::disk('public')->delete($applicant->payment->receipt_image);
                    }
                    optional($applicant->payment)->delete();
                    optional($applicant->details)->delete();
                    $applicant->delete();


// ✅ Redirect ទៅ Index ព្រោះ Applicant នេះត្រូវបានលុបហើយ
                return redirect()
                    ->route('admin.applicants.index')
                    ->with('success', '✅ Applicant has been VERIFIED and moved to Student list successfully.');

            } else {
                // =========================================================
                // CASE 2: REJECTED / PENDING / ADMITTED (គ្រាន់តែ Update Status)
                // =========================================================
                $applicant->update([
                    'status' => $request->status,
                    'note'   => $request->note ?? $applicant->note,
                ]);
                return redirect()->back()
                    ->with('success', 'Status updated to ' . strtoupper($request->status));
            }
        });

    } catch (\Exception $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
}




    // 4. Delete Applicant (Only if status = rejected)
    public function destroy($id)
    {
        $applicant = Applicant::with('details', 'user')->findOrFail($id);

        if ($applicant->status !== 'rejected') {
            return redirect()->back()->with('error', 'Only rejected applicants can be deleted.');
        }

        DB::transaction(function () use ($applicant) {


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
        // ✅ IMPORTANT FIX
        return redirect()
            ->route('admin.applicants.index')
            ->with('success', 'Rejected applicant deleted successfully.');
            
            }


}
