<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\{

    Student,
    DegreeLevel,
    Major,
    AcademicYear,
    StudyShift,
    Semester,
    StudentDocument,
    StudentEducation,
    StudentRegister,
};
use Illuminate\Http\Request;
use App\Models\{UserInformation,};
use Inertia\Inertia;
use Illuminate\Support\Facades\{Log, DB, Auth, Storage};


use Mpdf\Mpdf;



use Barryvdh\Snappy\Facades\SnappyPdf;

use Intervention\Image\Encoders\WebpEncoder;

class StudentController extends Controller
{
    public function create()
    {
        return Inertia::render('Educational/Student/Page/Create', [
            'mode'          => 'create',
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
            'mode'          => 'edit',
            'student'       => $student,
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
        ]);
    }

    // public function avatar(Request $request, $filename)
    // {
    //     $sizeParam    = $request->query('size', 'auto');
    //     $hasWatermark = $request->boolean('watermark');

    //     // ១. រករូបដើម
    //     $originalPath = storage_path('app/public/avatars/' . $filename);
    //     if (!file_exists($originalPath)) {
    //         $originalPath = public_path('images/default-avatar.png');
    //         if (!file_exists($originalPath)) abort(404);
    //     }

    //     // ២. យកពេលកែចុងក្រោយ (cache busting)
    //     $lastModified = filemtime($originalPath);

    //     // ៣. បង្កើត cache filename (ប្តូរពេលរូបប្តូរ)
    //     $cacheFilename = sprintf(
    //         'cache/avatars/%s_%s%s_%s.webp',
    //         $sizeParam,
    //         $hasWatermark ? 'w_' : '',
    //         pathinfo($filename, PATHINFO_FILENAME),
    //         $lastModified
    //     );

    //     // ៤. ប្រើ cache បើមាន
    //     if (Storage::disk('public')->exists($cacheFilename)) {
    //         return $this->imageResponse(
    //             Storage::disk('public')->get($cacheFilename)
    //         );
    //     }

    //     // ៥. Process រូប (ពេលចាំបាច់)
    //     $manager = new \Intervention\Image\ImageManager(
    //         new \Intervention\Image\Drivers\Gd\Driver()
    //     );

    //     $image = $manager->read($originalPath);

    //     // Resize
    //     if (preg_match('/^(\d+)x(\d+)$/', $sizeParam, $m)) {
    //         $image->resize(
    //             (int) $m[1],
    //             (int) $m[2],
    //             fn($c) => $c->aspectRatio()->upsize()
    //         );
    //     } elseif (is_numeric($sizeParam)) {
    //         $s = (int) $sizeParam;
    //         if ($s > 0) $image->cover($s, $s);
    //     }

    //     // Watermark
    //     if ($hasWatermark) {
    //         $watermarkPath = public_path('img/watermark/logo_small.png');
    //         if (file_exists($watermarkPath)) {
    //             $watermark = $manager->read($watermarkPath);
    //             $watermark->scaleDown((int) ($image->width() * 0.2));
    //             $image->place($watermark, 'bottom-right', 10, 10);
    //         }
    //     }

    //     // ៦. Encode + Save cache
    //     $encoded = $image->encode(
    //         new \Intervention\Image\Encoders\WebpEncoder(80)
    //     );

    //     Storage::disk('public')->put(
    //         $cacheFilename,
    //         $encoded->toString()
    //     );

    //     return $this->imageResponse($encoded->toString());
    // }

    // private function imageResponse($data)
    // {
    //     return response($data, 200)
    //         ->header('Content-Type', 'image/webp')
    //         ->header('Cache-Control', 'public, max-age=31536000, immutable') // Cache ១ឆ្នាំ
    //         ->header('Expires', now()->addYear()->toRfc2822String());
    // }


    



    private function filterStudents(Request $request)
    {

        $query = Student::query();
        if ($request->filled('gender')) {
            $query->whereHas('userInformation', function ($q) use ($request) {
                $q->where('gender', $request->gender);
            });
        }
    
        if ($request->filled('search')) {
            $raw = $request->search;
            $searchTerm = mb_strtolower(preg_replace('/\s+/', '', $raw));
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(code) LIKE ?', ["%{$searchTerm}%"])
                    ->orWhereHas('userInformation', function ($q2) use ($searchTerm) {
                        $q2->whereRaw('LOWER(first_name) LIKE ?', ["%{$searchTerm}%"])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', ["%{$searchTerm}%"])
                            ->orWhereRaw('LOWER(latin_first_name) LIKE ?', ["%{$searchTerm}%"])
                            ->orWhereRaw('LOWER(latin_last_name) LIKE ?', ["%{$searchTerm}%"])
                            ->orWhereRaw('phone LIKE ?', ["%{$searchTerm}%"])
                            ->orWhereRaw(
                                "LOWER(REPLACE(CONCAT_WS('', COALESCE(first_name, ''), COALESCE(last_name, '')), ' ', '')) LIKE ?",
                                ["%{$searchTerm}%"]
                            )
                            ->orWhereRaw(
                                "LOWER(REPLACE(CONCAT_WS('', COALESCE(latin_first_name, ''), COALESCE(latin_last_name, '')), ' ', '')) LIKE ?",
                                ["%{$searchTerm}%"]
                    )
                            ->orWhereHas('user', function ($q3) use ($searchTerm) {
                                $q3->whereRaw('LOWER(email) LIKE ?', ["%{$searchTerm}%"]);
                            });
                    });
            });
        }

        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }

        if ($request->boolean('has_register')) {
            $query->whereHas('registers');
        }

        if ($request->boolean('no_has_register')) {
            $query->whereDoesntHave('registers');
        }
  
        if ($request->filled('is_new_days') && (int)$request->is_new_days > 0) {
            $days = (int)$request->is_new_days;
            $query->where('created_at', '>=', now()->subDays($days));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $query->when(
            $request->filled('degree_level_id') ||
                $request->filled('major_id') ||
                $request->filled('generation_id') ||
                $request->filled('year_level') ||
                $request->filled('academic_year_id') ||
                $request->filled('shifts'),
            fn($q) => $q->whereHas('latestEnrollment', function ($q2) use ($request) {
                $q2->when(
                    $request->filled('year_level'),
                    fn($q3) =>
                    $q3->where('year_level', $request->year_level)
                );
                $q2->when(
                    $request->filled('major_id'),
                    fn($q3) =>
                    $q3->where('major_id', $request->major_id)
                );
                $q2->when(
                    $request->filled('academic_year_id'),
                    fn($q3) =>
                    $q3->where('academic_year_id', $request->academic_year_id)
                );
                $q2->when(
                    $request->filled('shifts'),
                    fn($q3) =>
                    $q3->where('shift_id', $request->shifts)
                );

                $q2->when(
                    $request->filled('degree_level_id'),
                    fn($q3) =>
                    $q3->whereHas(
                        'major.majorDegreeLevel',
                        fn($q4) =>
                        $q4->where('degree_level_id', $request->degree_level_id)
                    )
                );

            })
        );


        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $field = $request->sort_field;
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            // special case for name sorting
            if ($field === 'name') {
                $query->leftJoin('user_information', 'user_information.id', '=', 'students.user_information_id')
                    ->select('students.*') // IMPORTANT: keep base table!
                    ->orderBy('user_information.first_name', $order)
                    ->orderBy('user_information.last_name', $order);
            } else {
                $query->orderBy($field, $order);
            }
        }


        if (!$request->filled('sort_field')) {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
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
        $students = $this->filterStudents($request)
            ->with([
            'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id'
        ])->when(
            $request->boolean('address_show_details'),
            fn($query) => $query->with([
                'userInformation.birthAddress:id,address_line1',
                'userInformation.currentAddress:id,address_line1',
            ])
        )

            ->when(
                $request->filled('academic_year_id'),
                fn($query) =>
                $query->with(['latestEnrollment' => function ($q) {

                $q->select([
                    'student_enrollments.id',
                    'student_enrollments.student_id',
                    'student_enrollments.academic_year_id',
                    'student_enrollments.generation_id',
                    'student_enrollments.major_id',
                    'student_enrollments.shift_id',
                    'student_enrollments.year_level',
                ])->with([
                        'major:id,name',
                    'generation:id,generations',
                        'shift:id,name'
                    ]);
                }])
            )



            ->get()
            ->map(function ($student) {

            $student->is_new = $student->created_at
                ? $student->created_at->gt(now()->subDays(7))
                : false;
                return $student;
            });



        $dropdowns = [
            'genders' => ['male', 'female', 'other'],
            'verification_statuses' => [
                'unverified', 
                'pending',    
                'verified',  
                'rejected',  
            ],
            'degree_levels'  => DegreeLevel::select('id', 'name')->get(),
            'majors'         => Major::select('id', 'name')->get(),
            'generations'    => AcademicYear::select('id', 'generations')->get(),
            'academic_years' => AcademicYear::select('id', 'name')->get(),
            'shifts'         => StudyShift::select('id', 'name')->get(), // ប្រើ name_kh ជា name
        ];

        $semestersQuery = Semester::query()->orderBy('id', 'desc'); // latest first
        if ($request->filled('academic_year_id')) {
            $academicYearId = $request->academic_year_id;
            $semestersQuery->where('academic_year_id', $academicYearId);
        } else {
            $semestersQuery->limit(2);
        }

        $dropdowns['semesters'] = $semestersQuery->get();
        return Inertia::render('Educational/Student/Index', [
            'students' => $students,
            'dropdowns' => $dropdowns,
            'stats' => $stats,
            'filters' => [
                // table dympay
                'address_show_details'=>$request->input('address_show_details',''),

                // 🔹 Dropdown / selects
                'academic_year_id'     => $request->input('academic_year_id', ''),
                'semesters_id'            => $request->input('semesters_id', ''),
                'generation_id'        => $request->input('generation_id', ''),
                'shifts_id'               => $request->input('shifts_id', ''),
                'degree_level_id'      => $request->input('degree_level_id', ''),
                'major_id'             => $request->input('major_id', ''),
                'year_level'           => $request->input('year_level', ''),

                'gender' => $request->input('gender', ''),
                'search' => $request->input('search', ''),
                'verification_status' => $request->input('verification_status', ''),
                'has_register' => (bool) $request->boolean('has_register'),
                'no_has_register' => (bool) $request->boolean('no_has_register'),
                'is_new_days' => $request->input('is_new_days', ''),
                'start_date' => $request->input('start_date', ''),
                'end_date' => $request->input('end_date', ''),

                // 🔹 Sorting
                'sort_field' => $request->sort_field,
                'sort_order' => $request->sort_order,

            ],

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
            'typefile'    => 'xls', // ⬅️ Add this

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
                    'academic_year' => $student->academicYear?? null,

                    'education' => $student->education,
                    'document' => $student->document,


                ],

                'profile' => $student->userInformation,
                'birth_address' => $student->userInformation?->birthAddress,
                'current_address' => $student->userInformation?->currentAddress,
                'mom' => $userInfo?->mom,
                'dad' => $userInfo?->dad,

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
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6'
        ]);

        try {
            DB::beginTransaction();
            $userInfo = UserInformation::findOrFail($user_information_id);

            if ($userInfo->user_id) {
                return redirect()->back()->with('error', 'គណនីនេះមាន User រួចហើយ');
            }

            $user = \App\Models\User::create([
                'name' => $userInfo->full_name ?? 'Parent User',
                'email' => $request->email,
                'password' => \Illuminate\Support\Facades\Hash::make($request->password),
            ]);

            $user->assignRole('Parent');

            $userInfo->update(['user_id' => $user->id]);

            DB::commit();

            return redirect()->back()->with('success', 'បានបង្កើតគណនីជោគជ័យ។ Email: ' . $request->email);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Create Parent User Error', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'មានបញ្ហាក្នុងការបង្កើតគណនី: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'             => 'nullable|string|max:255|unique:students,code',
            'first_name'       => 'required|string|max:255',
            'last_name'        => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name'  => 'nullable|string|max:255',
            'gender'           => 'required|in:male,female,other',
            'dob'              => 'nullable|date',
            'phone'            => 'nullable|string|max:30',
            'avatar'           => 'nullable|image|max:2048',
            'cover'            => 'nullable|image|max:4096',

            'birth_address'    => 'nullable|string|max:255',
            'current_address'  => 'nullable|string|max:255',
            'birth_province'   => 'nullable|string',
            'birth_district'   => 'nullable|string',
            'birth_commune'    => 'nullable|string',
            'birth_village'    => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune'  => 'nullable|string',
            'current_village'  => 'nullable|string',

            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name'  => 'nullable|string|max:255',
            'parents.mom.phone'      => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name'  => 'nullable|string|max:255',
            'parents.dad.phone'      => 'nullable|string|max:30',
        ]);

        try {
            DB::beginTransaction();

            $userInfo = UserInformation::createForUser(null, $request->all());

            $latestAcademicYearId = AcademicYear::latest('id')->value('id');

            $student = Student::create([
                'code'                => $validated['code'] ?? ('STU-' . strtoupper(substr(uniqid(), -6))),
                'user_information_id' => $userInfo->id,
                'academic_year_id'    => $latestAcademicYearId ?? null,
                'verification_status' => 'pending',
                'status'              => 'active',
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
            'data'    => $student,
        ]);
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'code'             => 'required|string|max:255|unique:students,code,' . $student->id,
            'first_name'       => 'required|string|max:255',
            'last_name'        => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name'  => 'nullable|string|max:255',
            'gender'           => 'required|in:male,female,other',
            'dob'              => 'nullable|date',
            'phone'            => 'nullable|string|max:30',

            'birth_address'    => 'nullable|string|max:255',
            'current_address'  => 'nullable|string|max:255',
            'birth_province'   => 'nullable|string',
            'birth_district'   => 'nullable|string',
            'birth_commune'    => 'nullable|string',
            'birth_village'    => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune'  => 'nullable|string',
            'current_village'  => 'nullable|string',

            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name'  => 'nullable|string|max:255',
            'parents.mom.phone'      => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name'  => 'nullable|string|max:255',
            'parents.dad.phone'      => 'nullable|string|max:30',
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
            $query->with(['latestEnrollment' => function ($q) {
                $q->select([
                    'student_enrollments.id',
                    'student_enrollments.student_id',
                    'student_enrollments.academic_year_id',
                    'student_enrollments.generation_id',
                    'student_enrollments.major_id',
                    'student_enrollments.shift_id',
                    'student_enrollments.year_level',
                ])->with([
                    'major:id,name',
                    'generation:id,name',
                    'shift:id,name_kh'
                ]);
            }])
        );

        // 2️⃣ Determine if single student export or all
        if ($request->filled('student_register_id')) {
            $students = $query->where('id', $request->student_register_id)->get();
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
                'muol'       => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'tacteng'    => ['R' => 'TACTENG.TTF'],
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
            'enrollments.major',
            'enrollments.academicYear'
        ])->findOrFail($studentId);

        $html = view('Educational.student.profile-pdf', compact('student'))->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol'       => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'tacteng'    => ['R' => 'TACTENG.TTF'],
            ],
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output("student-{$studentId}-profile.pdf", 'I');
    }

    public function idCard(Request $request)
    {
        if ($request->filled('student_register_id')) {
            $register = StudentRegister::with([
                'student.userInformation',
                'majorPricing.majorDegreeLevel.major.department.faculty',
                'majorPricing.academicYear',
            ])->findOrFail($request->student_register_id);

            $student = $register->student;
            return view('id-card', compact('student', 'register'));
        }

        abort(400, 'Please provide a student_register_id.');
    }
}
