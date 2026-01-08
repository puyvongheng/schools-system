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
};
use App\Models\{UserInformation};
use App\Models\Educational\{StudentParent, StudentEnrollment, StudentPayment};

class AdminApplicantController extends Controller
{
    // 1. List All Applicants
    public function index(Request $request)
    {
        // 1. Optimize Query with Eager Loading
        $query = Applicant::query()
            ->with([
            // 'majorDegreeLevel',       // major + degree

            'majorDegreeLevel.major', 
            'majorDegreeLevel.degreeLevel',
            'shift',
             'user'
            
            ]); 


        // 2. Advanced Search (Name, Phone, Email, App No)
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($subQ) use ($search) {
                // ឆែកក្នុង Table applicants (ប្រាកដថាមាន phone ក្នុង DB សិន)
                $subQ->where('full_name_kh', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('app_no', 'like', "%{$search}%")
                ; // នឹងដើរពេលបង migrate រួច

                // ឆែក email ក្នុង Table users តាមរយៈ Relationship
                $subQ->orWhereHas('user', function ($userQ) use ($search) {
                    $userQ->where('email', 'like', "%{$search}%");
                });

                // បើបងចង់ឆែក phone របស់ឪពុកម្ដាយក្នុង ApplicantDetail ទៀត ក៏បាន៖
                $subQ->orWhereHas('details', function ($detailQ) use ($search) {
                    $detailQ->where('father_phone', 'like', "%{$search}%")
                        ->orWhere('mother_phone', 'like', "%{$search}%");
                });
            });
        });

        // 3. Filter by Status
        $query->when($request->status, function ($q, $status) {
            $q->where('status', $status);
        });

        
        // 4. 🔥 Filter by Program (Major/Degree)
        $query->when($request->program_id, fn($q, $id) => $q->where('major_degree_level_id', $id));

        // 5. 🔥 Filter by Shift
        $query->when($request->shift_id, fn($q, $id) => $q->where('shift_id', $id));



        // 4. Pagination
        $applicants = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/Admin/ApplicantList', [
            'applicants' => $applicants,
            'filters' => $request->only(['search', 'status'])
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

                    // A. បង្កើត User Information សម្រាប់សិស្ស
                    // យើងប្រើ Function ជំនួយដើម្បីបំបែកឈ្មោះ (បើចាំបាច់) ឬដាក់ចូលត្រង់
                    $userInfoData = [
                        'first_name'       => $applicant->full_name_kh, // ដាក់ឈ្មោះពេញខ្មែរ
                        'last_name'        => '',
                        'latin_first_name' => $applicant->full_name_en, // ដាក់ឈ្មោះពេញអង់គ្លេស
                        'latin_last_name'  => '',
                        'gender'           => $applicant->gender,
                        'dob'              => $applicant->dob,
                        'phone'            => $applicant->phone ?? $applicant->details?->emergency_phone,
                        // Copy រូបភាពពី Applicant ទៅ UserInfo (បើសិនរូបភាពនោះ Public)
                        'avatar'           => $applicant->photo,
                    ];

                    // រៀបចំអាសយដ្ឋាន (Convert from detail columns to string for UserInformation logic)
                    if ($applicant->details) {
                        $d = $applicant->details;
                        $userInfoData['birth_address'] = implode(', ', array_filter([$d->pob_address_detail ]));
                        $userInfoData['current_address'] = implode(', ', array_filter([$d->current_address_detail]));
                        
                    }


                    

                    // enrollment info (academic year)
                    
               

                    // បង្កើត UserInfo (ប្រើ createForUser ដែលបងមានស្រាប់ក្នុង Model)
                    // $applicant->user_id គឺជា ID របស់ User account ដែលបានចុះឈ្មោះ
                    $studentUserInfo = UserInformation::createForUser($applicant->user_id, $userInfoData);

                    // B. បង្កើត Student Record
                    $student = Student::firstOrCreate(
                        ['code' => $applicant->app_no],
                        [
                            'user_information_id' => $studentUserInfo->id,
                            'school_id' => 1,
                            'status' => 'active',
                        ]
                    );



                    // major_pricing_id
                    // Create Student Enrollment Record
                    if ($applicant->major_pricing_id) {

                        $academicYear = AcademicYear::currentYear();

                        if (!$academicYear) {
                            throw new \Exception('No active academic year configured.');
                        }

                        $studentEnrollment = StudentEnrollment::firstOrCreate(
                            [
                                'student_id'       => $student->id,
                                'academic_year_id' => $academicYear->id,
                            ],
                            [
                                'major_id'               => $applicant->major_id,
                                'generation_id'          => $academicYear->generations,
                                'major_degree_level_id'  => $applicant->major_degree_level_id,
                                'major_pricing_id'       => $applicant->major_pricing_id,
                                'shift_id'               => $applicant->shift_id,
                                'enrolled_at'            => now(),
                            ]
                        );

                        //  register student payment record
                        $tuition_fee =MajorPricing::find($applicant->major_pricing_id)?->tuition_fee ?? 0;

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


                        // StudentPayment::firstOrCreate(
                        //     [
                        //         'student_id'       => $student->id,
                        //         'academic_year_id' => $academicYear->id,
                        //     ],
                        //     [
                        //         'major_pricing_id' => $applicant->major_pricing_id,
                        //         'total_amount'     => 0, 
                        //         'paid_amount'      => 0,
                        //         'due_amount'       => 0,
                        //     ]
                        // );






                    }

                    //regiser 






                    // C. បង្កើតទិន្នន័យអាណាព្យាបាល (Parents)
                    if ($applicant->details) {
                        // --- 1. ឪពុក (Dad) ---
                        if ($applicant->details->father_name_kh) {
                            $dadInfo = UserInformation::firstOrCreate([
                                'first_name' => $applicant->details->father_name_kh,
                                'phone'      => $applicant->details->father_phone,
                                'gender'     => 'male',
                                // 'job'     => $applicant->details->father_job // បើ UserInfo មាន field job ចាំដាក់
                            ]);

                            StudentParent::create([
                                'student_id'          => $student->id,
                                'user_information_id' => $dadInfo->id,
                                'type'                => 'dad'
                            ]);
                        }

                        // --- 2. ម្តាយ (Mom) ---
                        if ($applicant->details->mother_name_kh) {
                            $momInfo = UserInformation::firstOrCreate([
                                'first_name' => $applicant->details->mother_name_kh,
                                'phone'      => $applicant->details->mother_phone,
                                'gender'     => 'female',
                                // 'job'     => $applicant->details->mother_job
                            ]);

                            StudentParent::create([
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

            // 1️⃣ Delete related StudentParent records if user exists
            if ($applicant->user) {
                // Delete parents linked to user info
                StudentParent::where('student_id', $applicant->user->student?->id)->delete();

                // Delete the user information itself
                $applicant->user->delete();
            }

            // 2️⃣ Delete applicant details
            if ($applicant->details) {
                $applicant->details->delete();
            }

            // 3️⃣ Delete the applicant record itself
            $applicant->delete();
        });

        return redirect()->back()->with('success', 'Rejected applicant and related data deleted successfully!');
    }
}
