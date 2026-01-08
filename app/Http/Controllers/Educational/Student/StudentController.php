<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\{MajorPricing,
    StudentRegister,
    StudentPayment,
    Student,
    StudentEnrollment, DegreeLevel, Major, Generation, AcademicYear,
    StudyShift,
    Semester,
};
use Illuminate\Http\Request;
use App\Models\UserInformation;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Facades\Log; // ✅ Add this line
use Illuminate\Support\Facades\DB; // ✅ បន្ថែមនេះ!!
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;


use Mpdf\Mpdf;



use Barryvdh\Snappy\Facades\SnappyPdf;

use Intervention\Image\Encoders\WebpEncoder;

class StudentController extends Controller 
{


    public function avatar(Request $request, $filename)
    {
        $sizeParam = $request->query('size', 'auto');
        $hasWatermark = $request->has('watermark');

        // ១. បង្កើតឈ្មោះ File សម្រាប់ Cache (ឧទាហរណ៍៖ avatar_100x100_w_vong.webp)
        $cacheFilename = "cache/avatars/{$sizeParam}_" . ($hasWatermark ? 'w_' : '') . $filename . '.webp';

        // ២. បើមានរូបភាពដែលធ្លាប់ Process រួចហើយក្នុង Storage ឱ្យទាញយកមកប្រើភ្លាម (លឿនខ្លាំង)
        if (Storage::disk('public')->exists($cacheFilename)) {
            $data = Storage::disk('public')->get($cacheFilename);
            return $this->imageResponse($data);
        }

        // ៣. រកមើល File ដើម
        $originalPath = storage_path('app/public/avatars/' . $filename);
        if (!file_exists($originalPath)) {
            $originalPath = public_path('images/default-avatar.png');
            if (!file_exists($originalPath)) abort(404);
        }

        // ៤. ចាប់ផ្ដើម Process រូបភាព (ប្រើតែពេលគ្មាន Cache ប៉ុណ្ណោះ)
        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        $image = $manager->read($originalPath);


        // Dynamic Resize
        if (preg_match('/^(\d+)x(\d+)$/', $sizeParam, $m)) {
            $image->resize(intval($m[1]), intval($m[2]));
        } elseif (is_numeric($sizeParam)) {
            $s = intval($sizeParam);
            if ($s > 0) $image->cover($s, $s);
        }


        // Watermark
        if ($hasWatermark) {
            $watermarkPath = public_path('img/watermark/logo_small.png');
            if (file_exists($watermarkPath)) {
                $watermark = $manager->read($watermarkPath);
                $watermark->scaleDown(intval($image->width() * 0.2));
                $image->place($watermark, 'bottom-right', 10, 10);
            }
        }

        // ៥. Encode ជា WebP និងរក្សាទុកក្នុង Cache Folder សម្រាប់ប្រើលើកក្រោយ
        $encoded = $image->encode(new \Intervention\Image\Encoders\WebpEncoder(80));
        Storage::disk('public')->put($cacheFilename, $encoded->toString());
        return $this->imageResponse($encoded->toString());
    }

    /**
     * ជំនួយដល់ការបង្កើត Response ជាមួយ Cache Header (Browser Cache)
     */
    private function imageResponse($data)
    {
        return response($data, 200)
            ->header('Content-Type', 'image/webp')
            ->header('Cache-Control', 'public, max-age=31536000, immutable') // Cache ១ឆ្នាំ
            ->header('Expires', now()->addYear()->toRfc2822String());
    }





    private function filterStudents(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;


        $query = Student::query();
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

     
        if ($request->filled('gender')) {
            $query->whereHas('userInformation', function ($q) use ($request) {
                $q->where('gender', $request->gender);
            });
        }
    
        if ($request->filled('search')) {
            $raw = $request->search;
            $searchTerm = mb_strtolower(preg_replace('/\s+/', '', $raw));

            $query->where(function ($q) use ($searchTerm) {

                // student.code (case-insensitive)
                $q->whereRaw('LOWER(code) LIKE ?', ["%{$searchTerm}%"])

                    ->orWhereHas('userInformation', function ($q2) use ($searchTerm) {
                        // normal name / latin name / phone searches (case-insensitive)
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

                            // email via related user
                            ->orWhereHas('user', function ($q3) use ($searchTerm) {
                                $q3->whereRaw('LOWER(email) LIKE ?', ["%{$searchTerm}%"]);
                            });
                    });
            });
        }


        // 🔹 Filter តាមស្ថានភាពផ្ទៀងផ្ទាត់
        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }



       
        // 🔹 Filter តែសិស្សដែលបានចុះវគ្គសិក្សា (Student Register)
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


        // 🔹 Filter by start date
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        // 🔹 Filter by end date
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
                // 🔹 student_enrollments columns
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

                // 🔹 degree_level_id is on majorDegreeLevel, not majors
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


        // ⭐ If frontend did NOT request any custom sorting → default = newest first
        if (!$request->filled('sort_field')) {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }




    private function getSummaryStats()
    {
        // ប្រើ selectRaw ដើម្បី Query តែ 1 ដង (លឿនបំផុត)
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

        // ហៅ Function ស្ថិតិមកប្រើនៅទីនេះ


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
        )->when(

            $request->boolean('school_id'),
            fn($query)=> $query->with(
                'school'

            )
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
                        'generation:id,name',
                        'shift:id,name_kh'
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
            'generations'    => Generation::select('id', 'name')->get(),
            'academic_years' => AcademicYear::select('id', 'name')->get(),
            'shifts'         => StudyShift::select('id', 'name_kh')->get(), // ប្រើ name_kh ជា name
        ];

        $semestersQuery = Semester::query()->orderBy('id', 'desc'); // latest first
        if ($request->filled('academic_year_id')) {
            $academicYearId = $request->academic_year_id;
            // Filter semesters for that academic year only
            $semestersQuery->where('academic_year_id', $academicYearId);
        } else {
            // Limit to last 2 if no academic year selected
            $semestersQuery->limit(2);
        }
        $dropdowns['semesters'] = $semestersQuery->get();

        return Inertia::render('Educational/Student/Index', [
            'students' => $students,
            'dropdowns' => $dropdowns,
            'stats' => $stats,                // ✅ បញ្ជូនស្ថិតិទៅ Vue

            'filters' => [
                // table dympay
                'address_show_details'=>$request->input('address_show_details',''),
                'school_id' => $request->input('school_id', ''),

                // 🔹 Dropdown / selects
                'degree_level_id'      => $request->input('degree_level_id', ''),
                'major_id'             => $request->input('major_id', ''),
                'generation_id'        => $request->input('generation_id', ''),
                'year_level'           => $request->input('year_level', ''),
                'semesters_id'            => $request->input('semesters', ''),
                'shifts_id'               => $request->input('shifts', ''),
                'academic_year_id'     => $request->input('academic_year_id', ''),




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
            ->with(['userInformation', 'userInformation.user'])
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

        // Add BOM for Khmer font support
        $bom = "\xEF\xBB\xBF";

        return response($bom . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }


    public function pdf(Request $request)
    {
        $students = $this->filterStudents($request)
            ->with(['userInformation', 'userInformation.user'])
            ->get();

        $html = view('Educational.pdf.students', [
            'students' => $students,
            'schoolName' => 'សាលារៀនខ្មែរ',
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
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
                'siemreap' => [
                    'R' => 'KhmerOSsiemreap.ttf',
                    'useOTL' => 0xFF,          // OpenType Layout → ជៀសវាង ដាច់ជើង


                ],
                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],


            ],
        ]);

        $mpdf->dpi = 300;

        $mpdf->SetFontSize(12);              // ទំហំអក្សរ 6pt


        $mpdf->SetProtection(['print'], '', 'admin123');




        // 🔥 Add custom metadata here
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
        $mpdf->AddPage(); // TOC will be next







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







        // FOOTER
        $footerPAGENO = '
                        <hr/>
                    <div style="text-align:center; font-size: 12px;">
                        ទំព័រ {PAGENO} នៃ {nbpg}
                    </div>
                ';


        $footer = '
                    <div style="width:100%;">

                        <!-- Blue line -->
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





    public function show100(Student $student)
    {
      
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        // បញ្ជាក់ថា user មានសិទ្ធិចូលមើលសិស្សនោះ
        if ($schoolId && $student->school_id !== $schoolId) {
            return response()->json([
                'success' => false,
                'message' => 'អ្នកមិនមានសិទ្ធិមើលសិស្សនេះទេ ❌',
            ], 403);
        }
        try {

            $student->load([

                'userInformation',
                'userInformation.user',

                'scholarships',

                'parents' => function ($q) {
                    $q->with([
                        'userInformation' => function ($u) {
                            $u->with(['birthAddress', 'currentAddress']);
                        }
                    ]);
                },

            ]);


          
            // 2) Enrollment + Registers + Payments
            foreach ($student->enrollments as $en) {

                $timeline[] = [
                    'title' => 'ចុះឈ្មោះសិក្សា',
                    'date'  => optional($en->created_at)->format('Y-m-d'),
                    'type'  => 'enrollment',
                    'data'  => [
                        'academic_year' => $en->academicYear->name ?? null,
                        'major' => $en->major->name_kh ?? null,
                        'shift' => $en->shift->name_kh ?? null,
                    ]
                ];

                foreach ($en->registers as $reg) {
                    $timeline[] = [
                        'title' => 'ចុះវគ្គសិក្សា',
                        'date'  => optional($reg->created_at)->format('Y-m-d'),
                        'type'  => 'register',
                        'data'  => [
                            'tuition_fee' => $reg->tuition_fee,
                            'subject' => $reg->subject->name_kh ?? null,
                        ]
                    ];

                    foreach ($reg->payments as $pay) {
                        $timeline[] = [
                            'title' => 'ការបង់ប្រាក់',
                            'date'  => optional($pay->created_at)->format('Y-m-d'),
                            'type'  => 'payment',
                            'data'  => [
                                'amount_paid' => $pay->amount_paid,
                                'status' => $pay->payment_status,
                            ]
                        ];
                    }
                }
            }


            // 4) Scholarships
            foreach ($student->scholarships as $sch) {
                $timeline[] = [
                    'title' => 'អាហារូបករណ៍',
                    'date'  => $sch->created_at->format('Y-m-d'),
                    'type'  => 'scholarship',
                    'data'  => [
                        'type' => $sch->type,
                        'academic_year' => $sch->academic_year,
                        'duration_years' => $sch->duration_years,
                    ]
                ];
            }

            // Sort ascending
            $timeline = collect($timeline)->sortBy('date')->values();

            // --------------------------
            // 🟦 BUILD TIMELINE (simple)
            // --------------------------

            $response = [

                'id' => $student->id,
                'code' => $student->code,
                'student_type' => $student->student_type,
                'status' => $student->status,
                'created_at' => optional($student->created_at)->format('Y-m-d H:i'),
                'school_id' => $student->school_id,
                'user_information' => $student->userInformation ?? null,
                'birth_address' => $student->userInformation->birthAddress ?? null,
                'current_address' => $student->userInformation->currentAddress ?? null,
                'scholarships' => $student->scholarships ?? [],
                'parents' => $student->parents ?? [],
                'transfers' => $student->transfers ?? [],
            ];


          

            return response()->json([
                'success' => true,
                'message' => 'ទាញយកព័ត៌មានសិស្សដោយជោគជ័យ ✅',
                'data' => $response,
            ], 200);
        } catch (\Exception $e) {
        
            return response()->json([    // 🧾 Log the full error details into storage/logs/laravel.log
       
                'success' => false,
                'message' => 'បរាជ័យក្នុងការទាញយកព័ត៌មានសិស្ស ❌',
                'error' => 'Please check log file for details.',
            ], 500);
        }
    }







    public function show(Student $student)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        if ($schoolId && $student->school_id !== $schoolId) {
            abort(403, 'អ្នកមិនមានសិទ្ធិមើលសិស្សនេះទេ ❌');
        }

        try {

            $student->load([
                'academicYear',
                'userInformation.birthAddress',
                'userInformation.currentAddress',


                'parents.userInformation',
                'parents.userInformation',


            ]);
            $parents = $student->parents
                ->whereIn('type', ['mom', 'dad'])
                ->values();


            return Inertia::render('Educational/Student/Show', [
                'student' => [
                    'id' => $student->id,
                    'code' => $student->code,
                    'status' => $student->status,
                    'student_type' => $student->student_type,
                    'created_at' => $student->created_at?->format('Y-m-d H:i'),
                    'academic_year' => $student->academicYear?? null,

                ],

                'profile' => $student->userInformation,
                'birth_address' => $student->userInformation?->birthAddress,
                'current_address' => $student->userInformation?->currentAddress,

                'parents' => $parents,
                'scholarships' => $student->scholarships,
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



    public function store(Request $request)
    {
        $authUser = Auth::user();
        $schoolId = $authUser->teacher?->school_id;

        // 🔍 Validation
        $validated = $request->validate([
            'code' => 'nullable|string|max:255|unique:students,code',
            // User Info
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',

            // Files
            'avatar' => 'nullable|image|max:2048',
            'cover' => 'nullable|image|max:4096',

            // Address
            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',
            // Parents
    

            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name' => 'nullable|string|max:255',
            'parents.mom.gender' => 'nullable|string|max:10',
            'parents.mom.phone' => 'nullable|string|max:30',

            
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name' => 'nullable|string|max:255',
            'parents.dad.gender' => 'nullable|string|max:10',
            'parents.dad.phone' => 'nullable|string|max:30',



            // Scholarship
            'scholarship.type' => 'nullable|in:none,partial,full',
            'scholarship.duration_years' => 'nullable|integer',
            'scholarship.academic_year' => 'nullable|string',
            // Transfer
            'transfer.old_school' => 'nullable|string|max:255',
            'transfer.new_school' => 'nullable|string|max:255',



        ]);

        try {
            DB::beginTransaction();

    
            $userInfo = UserInformation::createForUser(
                null,    // OR null → allowed now
                [
                'first_name'       => $validated['first_name'],
                'last_name'        => $validated['last_name'],
                'latin_first_name' => $validated['latin_first_name'] ?? null,
                'latin_last_name'  => $validated['latin_last_name'] ?? null,
                'gender'           => $validated['gender'],
                'dob'              => $validated['dob'] ?? null,
                'phone'            => $validated['phone'] ?? null,
                'avatar'           => $request->file('avatar'),
                'cover'            => $request->file('cover'),
                'birth_address'    => $request->birth_address,
                'current_address'  => $request->current_address,
            ]);


            $latestAcademicYear = AcademicYear::where('school_id', $schoolId)
                ->orderBy('id', 'DESC')
                ->first();


            $student = Student::create([
                'code' => 'STU-' . strtoupper(substr(uniqid(), -6)),
                'user_information_id' => $userInfo->id,
                'school_id' => $schoolId,
                'academic_year_id'    => $latestAcademicYear?->id,  // ⭐ AUTO SET HERE
                'verification_status' => $validated['verification_status'] ?? 'pending',
                'student_type' => $validated['student_type'] ?? 'normal',
                'status' => $validated['status'] ?? 'active',
            ]);

          

            /**
             * STEP 3 — Add Parent(s)
             */
            if (!empty($validated['parents'])) {

                // MOM
                if (!empty($validated['parents']['mom']['first_name'])) {

                    $mom = $validated['parents']['mom'];

                    $momInfo = UserInformation::create([
                        'first_name' => $mom['first_name'],
                        'last_name' => $mom['last_name'],
                        'gender' => $mom['gender'] ?? null,
                        'phone' => $mom['phone'] ?? null,
                    ]);

                    $student->parents()->create([
                        'code' => 'MOM-' . strtoupper(substr(uniqid(), -5)),
                        'type' => 'mom',                      // ⭐ REQUIRED
                        'user_information_id' => $momInfo->id,
                        'user_id' => Auth::id(),
                    ]);
                }



                // DAD
                if (!empty($validated['parents']['dad']['first_name'])) {
                    $dad = $validated['parents']['dad'];
                    $dadInfo = UserInformation::create([
                        'first_name' => $dad['first_name'],
                        'last_name' => $dad['last_name'],
                        'gender' => $dad['gender'] ?? null,
                        'phone' => $dad['phone'] ?? null,
                    ]);

                    $student->parents()->create([
                        'code' => 'DAD-' . strtoupper(substr(uniqid(), -5)),
                        'type' => 'dad',                      // ⭐ REQUIRED
                        'user_information_id' => $dadInfo->id,
                        'user_id' => Auth::id(),
                    ]);
                }









          

            }


            /**
             * STEP 4 — Scholarship
             */
            if (!empty($validated['scholarship']['type']) && $validated['scholarship']['type'] !== 'none') {
                $student->scholarship()->create([
                    'school_id' => $schoolId,
                    'type' => $validated['scholarship']['type'],
                    'duration_years' => $validated['scholarship']['duration_years'] ?? 4,
                    'academic_year' => $validated['scholarship']['academic_year'] ?? null,
                    'is_active' => true,
                ]);
            }

            /**
             * STEP 5 — Transfer
             */
            if (
                !empty($validated['transfer']['old_school']) ||
                !empty($validated['transfer']['new_school'])
            ) {
                $student->transfer()->create([
                    'old_school_name_kh' => $validated['transfer']['old_school'] ?? null,
                    'new_school_name_kh' => $validated['transfer']['new_school'] ?? null,
                    'status' => 'transferred',
                    'transferred_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Student created successfully.722',
              
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('❌ Student creation failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create student!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function showJson($id)
    {
        $student = Student::with([
            'userInformation.birthAddress',
            'userInformation.currentAddress',
                // 'parents.userInformation',
            'mom',
            'dad'

            // 'scholarship',
            // 'transfer'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $student
        ]);
    }



    public function update(Request $request, Student $student)
    {
        $authUser = Auth::user();
        $schoolId = $authUser->teacher?->school_id;

        // 🔐 Permission check
        if ($student->school_id !== $schoolId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.',
            ], 403);
        }

        // 🔍 Validation
        $validated = $request->validate([
            
            'code' => 'required|string|max:255|unique:students,code,' . $student->id,

            // User info
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',
            'phone'  => 'nullable|string|max:30',

            // Files
            'avatar' => 'nullable|image|max:2048',
            'cover' => 'nullable|image|max:4096',

            // Address
            'birth_address' => 'nullable|string|max:255',
            'current_address' => 'nullable|string|max:255',

            // Parents

            // Parents (mom & dad)
            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name'  => 'nullable|string|max:255',
            'parents.mom.phone'      => 'nullable|string|max:30',
            'parents.mom.gender'     => 'nullable|in:female',

            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name'  => 'nullable|string|max:255',
            'parents.dad.phone'      => 'nullable|string|max:30',
            'parents.dad.gender'     => 'nullable|in:male',



            // Scholarship
            // 'scholarship.type' => 'nullable|in:none,partial,full',
            // 'scholarship.duration_years' => 'nullable|integer',
            // 'scholarship.academic_year' => 'nullable|string',

            // Transfer
            'transfer.old_school' => 'nullable|string|max:255',
            'transfer.new_school' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            /*
        |--------------------------------------------------------------------------
        | STEP 1 — Update Student
        |--------------------------------------------------------------------------
        */
            $student->update([
                'code' => $validated['code'],
            ]);

            /*
        |--------------------------------------------------------------------------
        | STEP 2 — Update UserInformation
        |--------------------------------------------------------------------------
        */

            $info = $student->userInformation;
            // Prepare data for updateForUser()
            $userInfoData = [
                'first_name'       => $validated['first_name'],
                'last_name'        => $validated['last_name'],
                'latin_first_name' => $validated['latin_first_name'] ?? null,
                'latin_last_name'  => $validated['latin_last_name'] ?? null,
                'gender'           => $validated['gender'],
                'dob'              => $validated['dob'] ?? null,
                'phone'            => $validated['phone'] ?? null,
            ];
            if ($request->hasFile('avatar')) {
                $userInfoData['avatar'] = $request->file('avatar');
            }
            if ($request->hasFile('cover')) {
                $userInfoData['cover'] = $request->file('cover');
            }
            if ($request->birth_address !== null) {
                $userInfoData['birth_address'] = $request->birth_address;
            }
            if ($request->current_address !== null) {
                $userInfoData['current_address'] = $request->current_address;
            }

            // Now update using your custom function ✔
            $info->updateForUser($userInfoData);





            // Upload avatar
            if ($request->hasFile('avatar')) {
                $info->update([
                    'avatar' => $request->file('avatar')->store('avatars', 'public')
                ]);
            }

            // Upload cover
            if ($request->hasFile('cover')) {
                $info->update([
                    'cover' => $request->file('cover')->store('covers', 'public')
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | STEP 3 — Update Address
        |--------------------------------------------------------------------------
        */
            if ($request->birth_address) {
                $info->birthAddress()->updateOrCreate([], [
                    'address_line1' => $request->birth_address
                ]);
            }

            if ($request->current_address) {
                $info->currentAddress()->updateOrCreate([], [
                    'address_line1' => $request->current_address
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | STEP 4 — Update Parents
        |--------------------------------------------------------------------------
        */
            $parents = $request->input('parents', []);

            /* ------------------ MOM ------------------ */
            if (!empty($parents['mom'])) {
                $momData = $parents['mom'];

                // Get existing mom or create new relationship container
                $mom = $student->mom()->first();

                if ($mom) {
                    // update user_information for mom
                    $mom->userInformation->update([
                        'first_name' => $momData['first_name'] ?? null,
                        'last_name'  => $momData['last_name'] ?? null,
                        'gender'     => 'female',
                        'phone'      => $momData['phone'] ?? null,
                    ]);
                } else {
                    // create new user_information for mom
                    $momInfo = \App\Models\UserInformation::create([
                        'first_name' => $momData['first_name'] ?? null,
                        'last_name'  => $momData['last_name'] ?? null,
                        'gender'     => 'female',
                        'phone'      => $momData['phone'] ?? null,
                    ]);

                    // attach as mom
                    $student->parents()->create([
                        'type' => 'mom',
                        'user_information_id' => $momInfo->id,
                    ]);
                }
            }

            /* ------------------ DAD ------------------ */
            if (!empty($parents['dad'])) {
                $dadData = $parents['dad'];

                // Get existing dad or create new
                $dad = $student->dad()->first();

                if ($dad) {
                    $dad->userInformation->update([
                        'first_name' => $dadData['first_name'] ?? null,
                        'last_name'  => $dadData['last_name'] ?? null,
                        'gender'     => 'male',
                        'phone'      => $dadData['phone'] ?? null,
                    ]);
                } else {
                    $dadInfo = \App\Models\UserInformation::create([
                        'first_name' => $dadData['first_name'] ?? null,
                        'last_name'  => $dadData['last_name'] ?? null,
                        'gender'     => 'male',
                        'phone'      => $dadData['phone'] ?? null,
                    ]);

                    $student->parents()->create([
                        'type' => 'dad',
                        'user_information_id' => $dadInfo->id,
                    ]);
                }
            }


            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Student updated successfully.',
              
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            // Log full error to laravel.log
            Log::error('STUDENT UPDATE ERROR StudentController.php 900', [
                'student_id' => $student->id,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update student.',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }}



    public function destroy(Student $student)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        if ($student->school_id !== $schoolId) {
            abort(403, 'Unauthorized access.');
        }
        $student->deleteWithUserInformation();
        return redirect()->route('students.index')->with('success', 'Student deleted successfully.');
    }






    public function cards_pdf(Request $request)
    {





      


        // 1️⃣ Base query: use existing filterStudents for consistent filtering
        $query = $this->filterStudents($request)
            ->with([
                'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id',


     


                'school:id,name',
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
            $chunkSize = 1; // single student per page
        } else {
            $students = $query->get();
            $viewFile = 'Educational.Idcard.id-card-pdf-all';
            $chunkSize = 2; // multiple students per page
        }

        // 3️⃣ Chunk for layout
        $chunks = $students->chunk($chunkSize);

        // 4️⃣ Render HTML
        $html = view($viewFile, [
            'chunks' => $chunks,
            'students' => $students,
        ])->render();

        // 5️⃣ Generate PDF using mPDF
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
            'userInformation.birthAddress',
            'userInformation.currentAddress',
            'dad.userInformation',
            'mom.userInformation',
            'enrollments.major',
            'enrollments.academicYear'
        ])->findOrFail($studentId);

        $html = view('Educational.Student.profile-pdf', compact('student'))->render();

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
}
