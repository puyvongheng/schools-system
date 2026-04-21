<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\{DegreeLevel, Major};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\{
    Student,
    StudentDocument,
    StudentEducation,
    StudentEnrollment,
};
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use App\Models\UserInformation\UserInformation;
use Inertia\Inertia;
use Illuminate\Support\Facades\{Log, DB, Auth, Storage};

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Mpdf\Mpdf;



use Barryvdh\Snappy\Facades\SnappyPdf;

use Intervention\Image\Encoders\WebpEncoder;

class StudentController extends Controller
{
    public function create()
    {
        return Inertia::render('Educational/Student/Page/Create', [
            'mode' => 'create',
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Student $student)
    {
        $student->load([
            'userInformation.birthAddress',
            'userInformation.currentAddress',
            'userInformation.mom',
            'userInformation.dad',
            'education',
            'document',
        ]);

        return Inertia::render('Educational/Student/Page/Create', [
            'mode' => 'edit',
            'student' => $student,
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
        ]);
    }



    private function filterStudents(Request $request)
    {
        return Student::filter($request->all());
    }


    private function getSummaryStats()
    {
        return Student::toBase()
            ->selectRaw("count(*) as total")
            ->selectRaw("count(case when verification_status = 'verified' then 1 end) as verified")
            ->selectRaw("count(case when verification_status = 'pending' then 1 end) as pending")
            ->selectRaw("count(case when verification_status = 'rejected' then 1 end) as rejected")
            ->selectRaw("count(case when verification_status = 'unverified' then 1 end) as unverified")
            ->selectRaw("count(case when created_at >= ? then 1 end) as new_this_week", [now()->subDays(7)])
            ->first();
    }

    public function index(Request $request)
    {
        $stats = $this->getSummaryStats();

        $studentsQuery = $this->filterStudents($request)
            ->with([
                'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id'
            ])
            ->when($request->boolean('address_show_details'), function ($query) {
                $query->with([
                    'userInformation.birthAddress:id,address_line1',
                    'userInformation.currentAddress:id,address_line1',
                ]);
            })
            ->when($request->boolean('mom_show_details'), function ($query) {
                $query->with(['userInformation.mom:id,first_name,last_name,phone']);
            })
            ->when($request->boolean('dad_show_details'), function ($query) {
                $query->with(['userInformation.dad:id,first_name,last_name,phone']);
            })


            ->when($request->filled('academic_year_id') || $request->filled('generation_id') || $request->boolean('major_show_details'), function ($query) {

                $query->with(['academicYear:id,name,generations']);
                $query->with([
                    'latestEnrollment' => function ($q) {
                        $q->select([
                            'student_enrollments.id',
                            'student_enrollments.student_id',
                            'student_enrollments.curriculum_id',
                            'student_enrollments.status',
                        ])->with([
                                    'curriculum:id,academic_year_id,generation_id,shift_id,year_level,major_degree_level_id',
                                    'curriculum.academicYear:id,name',
                                    'curriculum.generation:id,generations',
                                    'curriculum.studyShift:id,name',
                                    'curriculum.majorDegreeLevel.major:id,name'
                                ]);
                    }
                ]);
            });

        // Use pagination for best performance
        $perPage = $request->input('per_page', 10);
        $paginatedStudents = $studentsQuery->paginate($perPage)->withQueryString();

        $dropdowns = [
            'genders' => ['male', 'female', 'other'],
            'verification_statuses' => ['unverified', 'pending', 'verified', 'rejected'],
            'degree_levels' => DegreeLevel::select('id', 'name')->get(),
            'majors' => Major::select('id', 'name')->get(),
            'generations' => AcademicYear::whereNotNull('generations')->select('id', 'generations')->get(),
            'academic_years' => AcademicYear::select('id', 'name')->get(),
            'shifts' => StudyShift::select('id', 'name')->get(),
        ];

        $dropdowns['semesters'] = Semester::when($request->filled('academic_year_id'), function ($q) use ($request) {
            $q->where('academic_year_id', $request->academic_year_id);
        })
            ->orderBy('id', 'desc')
            ->limit($request->filled('academic_year_id') ? 10 : 2)
            ->get();

        return Inertia::render('Educational/Student/Index', [
            'students' => $paginatedStudents->items(), // Keep Array for now to avoid breaking UI, or send full paginator
            'pagination' => [
                'current_page' => $paginatedStudents->currentPage(),
                'total' => $paginatedStudents->total(),
                'per_page' => $paginatedStudents->perPage(),
            ],
            'dropdowns' => $dropdowns,
            'stats' => $stats,
            'filters' => $request->all(),
        ]);
    }








    public function xls(Request $request)
    {
        // 🔥 Use same filter + sorting as index page
        $students = $this->filterStudents($request)
            ->with([
                'userInformation',
                'userInformation.user'
            ])
            ->get();
        // Render Blade HTML
        $html = view('Educational.pdf.students', [
            'students' => $students,
            'schoolName' => 'សាលារៀនខ្មែរ',
            'exportedBy' => auth()->user()->email ?? 'Unknown',
            'date' => now()->format('d/m/Y'),
            'typefile' => 'xls', // ⬅️ Add this

        ])->render();

        $filename = 'students_' . now()->format('Ymd_His') . '.xls';
        $bom = "\xEF\xBB\xBF";
        return response($bom . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }


    public function pdf(Request $request)
    {
        $students = $this->filterStudents($request)
            ->with([
                'userInformation',
                'userInformation.user'
            ])->get();

        $html = view('Educational.pdf.students', [
            'students' => $students,
            'exportedBy' => auth()->user()->email,
            'date' => now()->format('d/m/Y'),
            'typefile' => 'pdf'
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',  // Landscape A4
            // 'default_font' => 'siemreap',  // Good for default text

            'margin_top' => 35,      // space for header
            'margin_bottom' => 20,   // space for footer
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'useSubstitutions' => false,

            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'Kantumruy_Pro' => [
                    'R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
                'siemreap' => [
                    'R' => 'KhmerOSsiemreap.ttf',
                    'useOTL' => 0xFF,
                ],
                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],
            ],


        ]);

        $mpdf->dpi = 300;

        $mpdf->SetFontSize(12);
        $mpdf->SetProtection(['print'], '', 'admin123');


        $mpdf->SetTitle('របាយការណ៍បញ្ជីសិស្ស');
        $mpdf->SetAuthor(auth()->user()->email ?? 'Unknown');
        $mpdf->SetSubject('របាយការណ៍បញ្ជីសិស្ស Export');
        $mpdf->SetKeywords('សិស្ស, សាលារៀន, របាយការណ៍, ការអប់រំ');
        $mpdf->SetCreator('Student Management System v1.0');


        $mpdf->SetWatermarkText('CONFIDENTIAL', 0.05);
        $mpdf->showWatermarkText = true;

        // $mpdf->SetWatermarkImage(
        //     public_path('logo.jpg'),
        //     0.1,          // opacity
        //     'P',          // size mode → P = manual
        //     [10, 10]      // width, height (mm)
        // );
        // $mpdf->showWatermarkImage = true;

        $mpdf->Bookmark('ផ្នែកទី១');
        $mpdf->Bookmark('ផ្នែកទី២');

        $welcome = '

                <div style="text-align:center; margin-top:150px; font-family:muol;">
                    <div style="font-size:40px;  font-family:muol;">ស្វាគមន៍</div>
                    <div style="font-size:22px; margin-top:20px;  font-family:muol;">របាយការណ៍សិស្ស</div>
                    <div style="font-size:16px; margin-top:10px;  font-family:muol;">សាកលវិទ្យាល័យជាតិមានជ័យ</div>
                    <div style="margin-top:50px; font-size:14px;">
                        បង្កើតនៅថ្ងៃទី ' . now()->format('d/m/Y') . '
                    </div>
                </div>
                ';

        $mpdf->WriteHTML($welcome);
        $mpdf->AddPage();


        $header = '
                <table width="100%" style="border-collapse: collapse; margin-top:5px;">
                    <tr>
                        <td style="width:50%; text-align:left; border:0;">
                            <img src="' . public_path('logo.jpg') . '" width="30">
                        </td>
                        <td style="width:50%; text-align:right; border:0; font-family:Moul;">
                            សាកលវិទ្យាល័យជាតិមានជ័យ
                        </td>
                    </tr>
                </table>
                ';

        $mpdf->SetHTMLHeader($header, 'O', true);

        $footerPAGENO = '
                        <hr/>
                    <div style="text-align:center; font-size: 12px;">
                        ទំព័រ {PAGENO} នៃ {nbpg}
                    </div>
                ';

        $footer = '
                    <div style="width:100%;">
                        <hr style="border:0; border-top:1px solid #2A7BD4; margin:0; padding:0;">
                        <div style="text-align:center; font-size:11px; color:#0B3D91; margin-top:3px; font-family:Battambang;">
                            សាកលវិទ្យាល័យជាតិមានជ័យ បង្កើតឡើងដើម្បីផ្តល់សេវាកម្ម ការអប់រំ ការស្រាវជ្រាវ និងសហគមន៍  
                            ទូរស័ព្ទ ៖ (០១១) ២៣៤​ ៥៦៧ / (០១៥) ៩៨៧​ ៦៥៤ / អ៊ីម៉ែល ៖ info@num.edu.kh
                        </div>
                    </div>
                    ';

        $mpdf->SetHTMLFooter($footer);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('students.pdf', 'I');
    }



    public function updateVerificationStatus(Request $request, $id)
    {
        $request->validate([
            'verification_status' => 'required|in:unverified,pending,verified,rejected',
        ]);
        try {
            $student = Student::findOrFail($id);
            $student->verification_status = $request->verification_status;
            $student->save();
            return response()->json([
                'success' => true,
                'message' => 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពផ្ទៀងផ្ទាត់ជោគជ័យ ✅',
                'data' => $student
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'មិនអាចធ្វើបច្ចុប្បន្នភាពស្ថានភាពបានទេ ❌',
            ], 500);
        }
    }


    public function show(Student $student)
    {

        try {

            $student->load([
                'academicYear',
                'userInformation.birthAddress',
                'userInformation.currentAddress',
                'userInformation.mom.user',
                'userInformation.dad.user',
            ]);

            $userInfo = $student->userInformation;



            if (!$userInfo) {
                // Create empty UserInformation if missing
                $userInfo = UserInformation::create([
                    'first_name' => null,
                    'last_name' => null,
                    'gender' => null,
                    'dob' => null,
                ]);
                $student->user_information_id = $userInfo->id;
                $student->save();
            }

            // Auto-create mom if missing
            if (!$userInfo->mom) {
                $mom = UserInformation::create([
                    'first_name' => null,
                    'last_name' => null,
                    'gender' => 'female',
                    'dob' => null,
                ]);
                $userInfo->mom_user_information_id = $mom->id;
                $userInfo->save();
                $userInfo->setRelation('mom', $mom);
            }

            // Auto-create dad if missing
            if (!$userInfo->dad) {
                $dad = UserInformation::create([
                    'first_name' => null,
                    'last_name' => null,
                    'gender' => 'male',
                    'dob' => null,
                ]);
                $userInfo->dad_user_information_id = $dad->id;
                $userInfo->save();
                $userInfo->setRelation('dad', $dad);
            }






            return Inertia::render('Educational/Student/Show', [
                'student' => [
                    'user_information_id' => $student->user_information_id,
                    'user_information' => $student->userInformation->user,
                    'id' => $student->id,
                    'code' => $student->code,
                    'status' => $student->status,
                    'student_type' => $student->student_type,
                    'created_at' => $student->created_at?->format('Y-m-d H:i'),
                    'academic_year' => $student->academicYear ?? null,

                    'education' => $student->education,
                    'document' => $student->document,


                ],

                'profile' => $student->userInformation,
                'birth_address' => $student->userInformation?->birthAddress,
                'current_address' => $student->userInformation?->currentAddress,
                'mom' => $userInfo?->mom,
                'dad' => $userInfo?->dad,

                'scholarships' => StudentScholarship::where('student_id', $student->id)->with(['scholarship', 'verifier', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel'])->get(),
                'allScholarships' => Scholarship::where('is_active', true)->get(),
                'majorDegreeLevels' => \App\Models\Educational\Structure\MajorDegreeLevel::with('major', 'degreeLevel')->get(),

                'can_edit_parents' => auth()->user()->role === 'admin', // ✅ Only admin

                // 'parents' => $parents,

            ]);
        } catch (\Exception $e) {

            Log::error('❌ Error loading student', [
                'student_id' => $student->id ?? null,
                'user_id' => auth()->id(),
                'message' => $e->getMessage(),
            ]);
            abort(500, 'បរាជ័យក្នុងការទាញយកព័ត៌មានសិស្ស ❌');
        }
    }

    public function createParentUser(Request $request, $user_information_id)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'nullable|min:6'
        ]);

        try {
            DB::beginTransaction();

            // 1. Base record from route
            $inputUserInfo = UserInformation::findOrFail($user_information_id);

            if ($inputUserInfo->user_id) {
                return redirect()->back()->with('error', 'គណនីនេះបានភ្ជាប់រួចហើយ');
            }

            // 2. Find or create user
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                $user = User::create([
                    'name' => $inputUserInfo->full_name ?? 'Parent User',
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);
            }

            // 3. Always reload canonical UserInformation
            $canonicalInfo = $user->userInformation;

            // 4. If no canonical record → attach input
            if (!$canonicalInfo) {
                $inputUserInfo->update([
                    'user_id' => $user->id
                ]);

                $canonicalInfo = $inputUserInfo;
            }

            // 5. If different record → merge safely
            if ($canonicalInfo->id !== $inputUserInfo->id) {
                $this->mergeParentInformation($inputUserInfo, $canonicalInfo);
            }

            // 6. Ensure role
            if (!$user->hasRole('Parent')) {
                $user->assignRole('Parent');
            }

            DB::commit();

            return redirect()->back()->with(
                'success',
                'បានភ្ជាប់គណនីជោគជ័យ: ' . $request->email
            );

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Create Parent User Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function mergeParentInformation($oldInfo, $canonicalInfo)
    {
        // Move all child relationships safely
        UserInformation::where('mom_user_information_id', $oldInfo->id)
            ->update(['mom_user_information_id' => $canonicalInfo->id]);

        UserInformation::where('dad_user_information_id', $oldInfo->id)
            ->update(['dad_user_information_id' => $canonicalInfo->id]);

        // Mark instead of delete (safe history tracking)
        $oldInfo->update([
            'merged_to' => $canonicalInfo->id
        ]);
    }




    public function createStudentUser(Request $request, $user_information_id)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6'
        ]);

        try {
            DB::beginTransaction();
            $userInfo = UserInformation::findOrFail($user_information_id);

            if ($userInfo->user_id) {
                return redirect()->back()->with('error', 'គណនីបានប្រើពីមុនមកហើយ');
            }

            $user = \App\Models\User::where('email', $request->email)->first();

            if ($user) {
                // Verify password
                if (!Hash::check($request->password, $user->password)) {
                    throw ValidationException::withMessages([
                        'email' => 'Email ឬ password មិនត្រឹមត្រូវ'
                    ]);
                }

                // MERGE LOGIC: Link student record to the existing profile if necessary
                $existingInfo = $user->userInformation;
                if ($existingInfo && $existingInfo->id !== $userInfo->id) {
                    Student::where('user_information_id', $userInfo->id)
                        ->update(['user_information_id' => $existingInfo->id]);

                    $userInfo->delete();
                    $userInfo = $existingInfo;
                } else {
                    $userInfo->update(['user_id' => $user->id]);
                }
            } else {
                $user = \App\Models\User::create([
                    'name' => $userInfo->full_name ?? 'Student User',
                    'email' => $request->email,
                    'password' => \Illuminate\Support\Facades\Hash::make($request->password),
                ]);
                $userInfo->update(['user_id' => $user->id]);
            }

            $user->assignRole('Student');

            DB::commit();

            return redirect()->back()->with('success', 'បានភ្ជាប់គណនីសម្រាប់សិស្សជោគជ័យ។ Email: ' . $request->email);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Create Student User Error', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'មានបញ្ហាក្នុងការបង្កើតគណនី: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:255|unique:students,code',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:30',
            'avatar' => 'nullable|image|max:2048',
            'cover' => 'nullable|image|max:4096',

            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',
            'birth_province' => 'nullable|string',
            'birth_district' => 'nullable|string',
            'birth_commune' => 'nullable|string',
            'birth_village' => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune' => 'nullable|string',
            'current_village' => 'nullable|string',

            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name' => 'nullable|string|max:255',
            'parents.mom.phone' => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name' => 'nullable|string|max:255',
            'parents.dad.phone' => 'nullable|string|max:30',
        ]);

        try {
            DB::beginTransaction();

            $userInfo = UserInformation::createForUser(null, $request->all());

            $latestAcademicYearId = AcademicYear::latest('id')->value('id');

            $student = Student::create([
                'code' => $validated['code'] ?? ('STU-' . strtoupper(substr(uniqid(), -6))),
                'user_information_id' => $userInfo->id,
                'academic_year_id' => $latestAcademicYearId ?? null,
                'verification_status' => 'pending',
                'status' => 'active',
            ]);

            // Optional: Create placeholders for Education/Document if needed
            $student->document()->create([]);
            $student->education()->create([]);

            // Parents logic
            $parentsInput = $request->input('parents', []);
            $updateUserInfo = [];

            // Mom
            if (!empty($parentsInput['mom']['first_name'])) {
                $momData = $parentsInput['mom'];
                $query = UserInformation::where('gender', 'female');
                if (!empty($momData['phone'])) {
                    $query->where('phone', $momData['phone']);
                } else {
                    $query->where('first_name', $momData['first_name'])
                        ->where('last_name', $momData['last_name']);
                }
                $mom = $query->first();
                if (!$mom) {
                    $mom = UserInformation::create(array_merge($momData, ['gender' => 'female']));
                }
                $updateUserInfo['mom_user_information_id'] = $mom->id;
            }

            // Dad
            if (!empty($parentsInput['dad']['first_name'])) {
                $dadData = $parentsInput['dad'];
                $query = UserInformation::where('gender', 'male');
                if (!empty($dadData['phone'])) {
                    $query->where('phone', $dadData['phone']);
                } else {
                    $query->where('first_name', $dadData['first_name'])
                        ->where('last_name', $dadData['last_name']);
                }
                $dad = $query->first();
                if (!$dad) {
                    $dad = UserInformation::create(array_merge($dadData, ['gender' => 'male']));
                }
                $updateUserInfo['dad_user_information_id'] = $dad->id;
            }

            if (!empty($updateUserInfo)) {
                $userInfo->update($updateUserInfo);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Student created successfully.'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Student creation failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function showJson($id)
    {
        $student = Student::with([
            'userInformation.birthAddress',
            'userInformation.currentAddress',
            'userInformation.mom',
            'userInformation.dad',
            'education',
            'document',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    public function searchByCode(Request $request)
    {
        $q = $request->query('q');
        if (!$q)
            return response()->json(['success' => false, 'message' => 'No query provided']);

        $student = Student::where('code', $q)
            ->orWhereHas('userInformation', function ($query) use ($q) {
                $query->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%");
            })
            ->first();

        if ($student) {
            return response()->json(['success' => true, 'data' => ['id' => $student->id]]);
        }

        return response()->json(['success' => false, 'message' => 'រកមិនឃើញសិស្សនេះទេ (Student not found)']);
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:255|unique:students,code,' . $student->id,
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:30',

            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',
            'birth_province' => 'nullable|string',
            'birth_district' => 'nullable|string',
            'birth_commune' => 'nullable|string',
            'birth_village' => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune' => 'nullable|string',
            'current_village' => 'nullable|string',

            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name' => 'nullable|string|max:255',
            'parents.mom.phone' => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name' => 'nullable|string|max:255',
            'parents.dad.phone' => 'nullable|string|max:30',
        ]);

        try {
            DB::beginTransaction();

            $student->update(['code' => $validated['code']]);
            $student->userInformation->updateForUser($request->all());

            // Handle Parents
            $info = $student->userInformation;
            $parentsInput = $request->input('parents', []);

            // Mom
            if (!empty($parentsInput['mom']['first_name'])) {
                $momData = $parentsInput['mom'];

                if ($info->mom) {
                    $info->mom->update($momData);
                } else {
                    $query = UserInformation::where('gender', 'female');
                    if (!empty($momData['phone'])) {
                        $query->where('phone', $momData['phone']);
                    } else {
                        $query->where('first_name', $momData['first_name'])
                            ->where('last_name', $momData['last_name']);
                    }
                    $mom = $query->first();
                    if (!$mom) {
                        $mom = UserInformation::create(array_merge($momData, ['gender' => 'female']));
                    }
                    $info->update(['mom_user_information_id' => $mom->id]);
                }
            }

            // Dad
            if (!empty($parentsInput['dad']['first_name'])) {
                $dadData = $parentsInput['dad'];

                if ($info->dad) {
                    $info->dad->update($dadData);
                } else {
                    $query = UserInformation::where('gender', 'male');
                    if (!empty($dadData['phone'])) {
                        $query->where('phone', $dadData['phone']);
                    } else {
                        $query->where('first_name', $dadData['first_name'])
                            ->where('last_name', $dadData['last_name']);
                    }
                    $dad = $query->first();
                    if (!$dad) {
                        $dad = UserInformation::create(array_merge($dadData, ['gender' => 'male']));
                    }
                    $info->update(['dad_user_information_id' => $dad->id]);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Student updated successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Student update failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }










    public function destroy(Student $student)
    {
        $student->deleteWithUserInformation();
        return redirect()->route('students.index')->with('success', 'Student deleted successfully.');
    }

    public function cards_pdf(Request $request)
    {

        $query = $this->filterStudents($request)
            ->with([
                'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id',
            ])->when(
                fn($query) =>
                $query->with([
                    'latestEnrollment' => function ($q) {
                        $q->select([
                            'student_enrollments.id',
                            'student_enrollments.student_id',
                            'student_enrollments.curriculum_id',
                        ])->with([
                                    'curriculum.majorDegreeLevel.major:id,name',
                                    'curriculum.generation:id,name',
                                    'curriculum.studyShift:id,name'
                                ]);
                    }
                ])
            );

        // 2️⃣ Determine if single student export or all
        if ($request->filled('student_id')) {
            $students = $query->where('id', $request->student_id)->get();
            $viewFile = 'Educational.Idcard.id-card-pdf';
            $chunkSize = 1;
        } else {
            $students = $query->get();
            $viewFile = 'Educational.Idcard.id-card-pdf-all';
            $chunkSize = 2;
        }
        $chunks = $students->chunk($chunkSize);


        $html = view($viewFile, [
            'chunks' => $chunks,
            'students' => $students,
        ])->render();



        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => [60, 70],
            'margin_top' => 1,
            'margin_bottom' => 1,
            'margin_left' => 1,
            'margin_right' => 1,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'tacteng' => ['R' => 'TACTENG.TTF'],
            ]
        ]);

        $mpdf->SetWatermarkText('NMU', 0.06);
        $mpdf->showWatermarkText = true;

        $mpdf->WriteHTML($html);
        return $mpdf->Output('id-card.pdf', 'I');
    }




    public function studentProfilePdf($studentId)
    {
        $student = Student::with([
            'userInformation.user',
            'userInformation.birthAddress',
            'userInformation.currentAddress',
            'userInformation.mom',
            'userInformation.dad',
            'enrollments.curriculum.majorDegreeLevel.major',
            'enrollments.curriculum.academicYear'
        ])->findOrFail($studentId);

        $html = view('Educational.student.profile-pdf', compact('student'))->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'tacteng' => ['R' => 'TACTENG.TTF'],
            ],
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output("student-{$studentId}-profile.pdf", 'I');
    }

    public function idCard(Request $request)
    {
        if ($request->filled('student_enrollment_id')) {
            $enrollment = StudentEnrollment::with([
                'student.userInformation',
                'curriculum.majorDegreeLevel.major.department.faculty',
                'curriculum.academicYear',
            ])->findOrFail($request->student_enrollment_id);

            $student = $enrollment->student;
            return view('id-card', compact('student', 'enrollment'));
        }

        abort(400, 'Please provide a student_enrollment_id.');
    }
    public function studentHome()
    {
        $user = Auth::user();
        if (!$user || !$user->student) {
            abort(403, 'Student access required.');
        }

        $student = $user->student;

        // Financial Stats
        $registrations = \App\Models\Educational\Student\StudentRegistration::where('student_id', $student->id)->get();
        $totalPaid = \App\Models\Educational\Student\StudentPayment::where('student_id', $student->id)
            ->where('verify_status', 'verified')
            ->sum('amount_paid');

        $totalFinalFee = $registrations->sum('final_fee');
        $totalDebt = max(0, $totalFinalFee - $totalPaid);

        // Wallet
        $wallet = \App\Models\UserInformation\Wallet::where('user_id', $user->id)->first();

        return Inertia::render('Educational/Student/forstudnet/studentsee', [
            'financials' => [
                'wallet_balance' => (float) ($wallet->balance ?? 0),
                'total_paid' => (float) $totalPaid,
                'total_debt' => (float) $totalDebt,
                'total_fee' => (float) $totalFinalFee,
                'paid_percentage' => $totalFinalFee > 0 ? round(($totalPaid / $totalFinalFee) * 100, 2) : 0
            ],
            'student' => $student->load('userInformation')
        ]);
    }
}
