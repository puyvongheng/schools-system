<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\UserInformation\UserInformation;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class StudentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.students.view', only: ['index', 'show', 'showJson', 'searchByCode', 'pdf', 'xls', 'cards_pdf']),
            new Middleware('permission:academic.students.create', only: ['create', 'store', 'importExcel', 'exportTemplate', 'importPreview', 'importCheck', 'importFinal']),
            new Middleware('permission:academic.students.edit', only: ['edit', 'update', 'updateVerificationStatus', 'bulkUpgrade']),
            new Middleware('permission:academic.students.delete', only: ['destroy']),
        ];
    }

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
        return \Illuminate\Support\Facades\Cache::remember('student_summary_stats', 60, function () {
            return Student::toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw("count(case when verification_status = 'verified' then 1 end) as verified")
                ->selectRaw("count(case when verification_status = 'pending' then 1 end) as pending")
                ->selectRaw("count(case when verification_status = 'rejected' then 1 end) as rejected")
                ->selectRaw("count(case when verification_status = 'unverified' then 1 end) as unverified")
                ->selectRaw('count(case when created_at >= ? then 1 end) as new_this_week', [now()->subDays(7)])
                ->first();
        });
    }

    public function index(Request $request)
    {
        $stats = $this->getSummaryStats();

        $studentsQuery = $this->filterStudents($request)
            ->with([
                'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id',
                'userInformation.user:id,email',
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
                            'curriculum.majorDegreeLevel.major:id,name',
                        ]);
                    },
                ]);
            });

        // Use pagination for best performance
        $perPage = $request->input('per_page', 10);
        $paginatedStudents = $studentsQuery->paginate($perPage)->withQueryString();

        $user = \Illuminate\Support\Facades\Auth::user();
        if ($user && $user->hasRole(['admin', 'Admin', 'Super-Admin'])) {
            $majorDegreeLevels = \App\Models\Educational\Structure\MajorDegreeLevel::with(['major', 'degreeLevel'])->get();
        } else {
            $teacherId = $user->teacher->id ?? null;
            if ($teacherId) {
                $majorIds = Major::getMyMajor($teacherId)->pluck('id');
                $majorDegreeLevels = \App\Models\Educational\Structure\MajorDegreeLevel::whereIn('major_id', $majorIds)->with(['major', 'degreeLevel'])->get();
            } else {
                $majorDegreeLevels = collect();
            }
        }

        // Get facilities and departments (filtered by faculty if needed)
        $faculties = Faculty::getCachedList();
        $departments = Department::getCachedList();

        // If faculty is selected, filter departments accordingly
        if ($request->filled('faculty_id')) {
            $departments = $departments->where('faculty_id', $request->input('faculty_id'));
        }

        // If department is selected, filter major_degree_levels accordingly
        if ($request->filled('department_id')) {
            $majorDegreeLevels = $majorDegreeLevels->filter(function ($mdl) use ($request) {
                return $mdl->major && $mdl->major->department_id == $request->input('department_id');
            })->values();
        }

        $dropdowns = [
            'genders' => ['male', 'female'],
            'verification_statuses' => ['unverified', 'pending', 'verified', 'rejected'],
            'faculties' => $faculties,
            'departments' => $departments,
            'major_degree_levels' => $majorDegreeLevels,
            'generations' => AcademicYear::getCachedList()->whereNotNull('generations')->values(),
            'academic_years' => AcademicYear::getCachedList(),
            'shifts' => StudyShift::getCachedList(),
        ];

        $dropdowns['semesters'] = Semester::getCachedList();

        // $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'student')
        //     ->when(! auth()->user()->can('system.activitylogs.view'), function ($query) {
        //         return $query->where('id', 0); // Hide if no permission
        //     })
        //     ->with('causer')
        //     ->latest()->take(10)->get()
        //     ->map(fn ($a) => [
        //         'id' => $a->id,
        //         'description' => $a->description,
        //         'event' => $a->event,
        //         // 👇 user info (causer)
        //         'causer_id' => $a->causer_id,
        //         'causer_type' => class_basename($a->causer_type),
        //         'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
        //         'causer_avatar' => $a->causer?->userInformation?->avatar,

        //         'properties' => $a->properties,
        //         'created_at' => $a->created_at?->format('d/m/Y H:i'),
        //     ]);

        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'student')
            ->when(! auth()->user()->can('system.activitylogs.view'), function ($query) {
                return $query->where('id', 0); // Hide if no permission
            })
            ->with('causer', 'subject') // Load both causer and subject to avoid N+1
            ->latest()
            ->take(20) // បង្កើនចំនួនបន្តិច ព្រោះពេលយើងកែវាអាចនឹងរួមចូលគ្នាខ្លះ
            ->get()
            // ងាកមក Group វាបញ្ចូលគ្នាតាម រយៈពេល (នាទី) និង អ្នកធ្វើ (causer_id)
            ->groupBy(function ($a) {
                return $a->created_at?->format('d/m/Y H:i').'-'.$a->causer_id;
            })
            ->map(function ($group) {
                // យក Record ដំបូងគេក្នុង Group ធ្វើជាគោល
                $first = $group->first();

                // ធ្វើការ Merge រាល់ properties ទាំងអស់នៅក្នុង Group នេះបញ្ចូលគ្នា
                $mergedProperties = [];
                $descriptions = [];

                foreach ($group as $item) {
                    if ($item->properties) {
                        // ប្រមូលផ្ដុំ properties ចូលគ្នា
                        $mergedProperties = array_merge_recursive($mergedProperties, $item->properties->toArray());
                    }
                    // ប្រមូលផ្ដុំ description បើវាខុសគ្នា
                    $descriptions[] = $item->description;
                }

                // សម្អាត description កុំឱ្យជាន់គ្នា (បើសិនជាវាដូចគ្នា)
                $uniqueDescriptions = array_unique($descriptions);
                $finalDescription = implode(' & ', $uniqueDescriptions);

                return [
                    'id' => $first->id,
                    'description' => $finalDescription, // នឹងបង្ហាញឧទាហរណ៍៖ "student_updated & user_info_updated"
                    'event' => $first->event,

                    'subject_id' => $first->subject?->id ?? null,

                    'subject_avatar' => $first->subject?->userInformation?->avatar ?? null,

                    // 👇 user info (causer)
                    'causer_id' => $first->causer_id,
                    'causer_type' => class_basename($first->causer_type),
                    'causer_name' => $first->causer ? ($first->causer->userInformation?->full_name ?? $first->causer->name) : 'System',
                    'causer_avatar' => $first->causer?->userInformation?->avatar,

                    'properties' => $mergedProperties, // ទិន្នន័យបាន Merge ចូលគ្នារួចរាល់ (មានទាំង address និង ឈ្មោះ)
                    'created_at' => $first->created_at?->format('d/m/Y H:i'),
                ];
            })
            ->values() // ដក Key របស់ Group ចេញ ឱ្យទៅជា Array ធម្មតាវិញ
            ->take(10); // ចាប់យកតែ ១០ Records ចុងក្រោយដែលបានរួមបញ្ចូលរួច

        return Inertia::render('Educational/Student/Index', [
            'students' => collect($paginatedStudents->items())->map(function ($student) {
                $userId = $student->userInformation?->user_id;

                return array_merge($student->toArray(), [
                    'last_seen_at' => $userId ? \Illuminate\Support\Facades\Cache::get('user-last-seen-'.$userId) : null,
                ]);
            }),
            'pagination' => [
                'current_page' => $paginatedStudents->currentPage(),
                'total' => $paginatedStudents->total(),
                'per_page' => $paginatedStudents->perPage(),
            ],
            'dropdowns' => $dropdowns,
            'stats' => $stats,
            'filters' => $request->all(),
            'activities' => $activities,
        ]);
    }

    public function xls(Request $request)
    {
        $students = $this->filterStudents($request)
            ->with([
                'academicYear',
                'userInformation',
                'userInformation.user',
                'latestEnrollment.curriculum.majorDegreeLevel.major',
                'latestEnrollment.curriculum.majorDegreeLevel.degreeLevel',
                'latestEnrollment.curriculum.semester',
                'latestEnrollment.curriculum.generation',
                'latestEnrollment.curriculum.studyShift',
            ])
            ->get();

        $filename = 'students_'.now()->format('Ymd_His').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentsExport($students),
            $filename
        );
    }

    public function pdf(Request $request)
    {
        $students = $this->filterStudents($request)
            ->with([
                'userInformation',
                'userInformation.user',
            ])->get();

        $html = view('Educational.pdf.student.students', [
            'students' => $students,
            'exportedBy' => auth()->user()->email,
            'date' => now()->format('d/m/Y'),
            'typefile' => 'pdf',
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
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
                        បង្កើតនៅថ្ងៃទី '.now()->format('d/m/Y').'
                    </div>
                </div>
                ';

        $mpdf->WriteHTML($welcome);
        $mpdf->AddPage();

        $header = '
                <table width="100%" style="border-collapse: collapse; margin-top:5px;">
                    <tr>
                        <td style="width:50%; text-align:left; border:0;">
                            <img src="'.public_path('logo.jpg').'" width="30">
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
                'data' => $student,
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
                'userInformation.user',
                'userInformation.birthAddress',
                'userInformation.currentAddress',
                'userInformation.mom.user',
                'userInformation.dad.user',
            ]);

            $userInfo = $student->userInformation;

            if ($userInfo) {
                $userId = $userInfo->user_id;
                $userInfo->setAttribute(
                    'last_seen_at',
                    $userId ? \Illuminate\Support\Facades\Cache::get('user-last-seen-'.$userId) : null
                );
            }

            if (! $userInfo) {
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
            if (! $userInfo->mom) {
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
            if (! $userInfo->dad) {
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

                ],

                'profile' => $student->userInformation,
                'birth_address' => $student->userInformation?->birthAddress,
                'current_address' => $student->userInformation?->currentAddress,
                'mom' => $userInfo?->mom,
                'dad' => $userInfo?->dad,

                'majorDegreeLevels' => Inertia::defer(fn () => \App\Models\Educational\Structure\MajorDegreeLevel::with('major', 'degreeLevel')->get()),
                'academic_years' => AcademicYear::getCachedList(),

                'can_edit_parents' => auth()->user()->role === 'admin', // ✅ Only admin

                // 'parents' => $parents,

                'activities' => \Spatie\Activitylog\Models\Activity::where('subject_type', Student::class)
                    ->where('subject_id', $student->id)
                    ->when(! auth()->user()->can('system.activitylogs.view'), function ($query) {
                        return $query->where('id', 0); // Hide if no permission
                    })
                    ->with('causer', 'subject')
                    ->latest()
                    ->get()
                    ->map(fn ($a) => [
                        'id' => $a->id,
                        'description' => $a->description,
                        'event' => $a->event,
                        'causer_name' => $a->causer?->userInformation?->full_name ?? $a->causer?->name ?? 'System',
                        'causer_avatar' => $a->causer?->userInformation?->avatar ?? null,
                        'causer_id' => $a->causer_id,

                        'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                        'properties' => $a->properties,
                        'created_at' => $a->created_at?->format('d/m/Y H:i'),
                    ]),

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
        $rules = [
            'code' => 'nullable|string|max:255|unique:students,code',
            'academic_year_id' => 'required|exists:academic_years,id',
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\x{1780}-\x{17FF}\s]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\x{1780}-\x{17FF}\s]+$/u'],
            'latin_first_name' => 'required|string|max:255',
            'latin_last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'phone' => 'required|string|max:30',
        ];

        // 🎯 Flexible validation for authorized users
        if ($request->user()->can('academic.students.bypass_validation')) {
            $rules['gender'] = 'nullable|in:male,female,other';
            $rules['dob'] = 'nullable|date';
            $rules['phone'] = 'nullable|string|max:30';
        }

        $validated = $request->validate(array_merge($rules, [
            'avatar' => 'nullable|image|max:2048',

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
        ]));

        try {
            DB::beginTransaction();

            $userInfo = UserInformation::createForUser(null, $request->all());

            $latestAcademicYearId = AcademicYear::latest('id')->value('id');

            $student = Student::create([
                'code' => $validated['code'] ?? ('STU-'.strtoupper(substr(uniqid(), -6))),
                'user_information_id' => $userInfo->id,
                'academic_year_id' => $validated['academic_year_id'],
                'verification_status' => 'pending',
                'status' => 'active',
            ]);

            // Parents logic
            $parentsInput = $request->input('parents', []);
            $updateUserInfo = [];

            // Mom
            if (! empty($parentsInput['mom']['first_name'])) {
                $momData = $parentsInput['mom'];
                $query = UserInformation::where('gender', 'female');
                if (! empty($momData['phone'])) {
                    $query->where('phone', $momData['phone']);
                } else {
                    $query->where('first_name', $momData['first_name'])
                        ->where('last_name', $momData['last_name']);
                }
                $mom = $query->first();
                if (! $mom) {
                    $mom = UserInformation::create(array_merge($momData, ['gender' => 'female']));
                }
                $updateUserInfo['mom_user_information_id'] = $mom->id;
            }

            // Dad
            if (! empty($parentsInput['dad']['first_name'])) {
                $dadData = $parentsInput['dad'];
                $query = UserInformation::where('gender', 'male');
                if (! empty($dadData['phone'])) {
                    $query->where('phone', $dadData['phone']);
                } else {
                    $query->where('first_name', $dadData['first_name'])
                        ->where('last_name', $dadData['last_name']);
                }
                $dad = $query->first();
                if (! $dad) {
                    $dad = UserInformation::create(array_merge($dadData, ['gender' => 'male']));
                }
                $updateUserInfo['dad_user_information_id'] = $dad->id;
            }

            if (! empty($updateUserInfo)) {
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
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    public function searchByCode(Request $request)
    {
        $q = $request->query('q');
        if (! $q) {
            return response()->json(['success' => false, 'message' => 'No query provided']);
        }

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
        $rules = [
            'code' => 'required|string|max:255|unique:students,code,'.$student->id,
            'academic_year_id' => 'required|exists:academic_years,id',
            'first_name' => ['required', 'string', 'max:255', 'regex:/^[\x{1780}-\x{17FF}\s]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\x{1780}-\x{17FF}\s]+$/u'],
            'latin_first_name' => 'required|string|max:255',
            'latin_last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'phone' => 'required|string|max:30',
        ];

        if ($request->user()->can('academic.students.bypass_validation')) {
            $rules['gender'] = 'nullable|in:male,female,other';
            $rules['dob'] = 'nullable|date';
            $rules['phone'] = 'nullable|string|max:30';
        }

        $validated = $request->validate(array_merge($rules, [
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
        ]));

        try {
            DB::beginTransaction();

            $studentUpdateData = [
                'code' => $validated['code'],
                'academic_year_id' => $validated['academic_year_id'],
            ];

            if ($request->has('status')) {
                $studentUpdateData['status'] = $request->input('status');
            }
            if ($request->has('verification_status')) {
                $studentUpdateData['verification_status'] = $request->input('verification_status');
            }

            $student->update($studentUpdateData);
            $student->userInformation->updateForUser($request->all());

            // Handle Parents
            $info = $student->userInformation;
            $parentsInput = $request->input('parents', []);

            // Mom
            if (! empty($parentsInput['mom']['first_name'])) {
                $momData = $parentsInput['mom'];

                if ($info->mom) {
                    $info->mom->update($momData);
                } else {
                    $query = UserInformation::where('gender', 'female');
                    if (! empty($momData['phone'])) {
                        $query->where('phone', $momData['phone']);
                    } else {
                        $query->where('first_name', $momData['first_name'])
                            ->where('last_name', $momData['last_name']);
                    }
                    $mom = $query->first();
                    if (! $mom) {
                        $mom = UserInformation::create(array_merge($momData, ['gender' => 'female']));
                    }
                    $info->update(['mom_user_information_id' => $mom->id]);
                }
            }

            // Dad
            if (! empty($parentsInput['dad']['first_name'])) {
                $dadData = $parentsInput['dad'];

                if ($info->dad) {
                    $info->dad->update($dadData);
                } else {
                    $query = UserInformation::where('gender', 'male');
                    if (! empty($dadData['phone'])) {
                        $query->where('phone', $dadData['phone']);
                    } else {
                        $query->where('first_name', $dadData['first_name'])
                            ->where('last_name', $dadData['last_name']);
                    }
                    $dad = $query->first();
                    if (! $dad) {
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
                fn ($query) => $query->with([
                    'latestEnrollment' => function ($q) {
                        $q->select([
                            'student_enrollments.id',
                            'student_enrollments.student_id',
                            'student_enrollments.curriculum_id',
                        ])->with([
                            'curriculum.majorDegreeLevel.major:id,name',
                            'curriculum.generation:id,name',
                            'curriculum.studyShift:id,name',
                        ]);
                    },
                ])
            );

        // 2️⃣ Determine if single student export or all
        if ($request->filled('student_id')) {
            $students = $query->where('id', $request->student_id)->get();
            $viewFile = 'Educational.pdf.Idcard.id-card-pdf';
            $chunkSize = 1;
        } else {
            $students = $query->get();
            $viewFile = 'Educational.pdf.Idcard.id-card-pdf-all';
            $chunkSize = 2;
        }
        $chunks = $students->chunk($chunkSize);

        $html = view($viewFile, [
            'chunks' => $chunks,
            'students' => $students,
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => [60, 70],
            'margin_top' => 1,
            'margin_bottom' => 1,
            'margin_left' => 1,
            'margin_right' => 1,
        ]);

        $mpdf->SetWatermarkText('NMU', 0.06);
        $mpdf->showWatermarkText = true;

        $mpdf->WriteHTML($html);

        return $mpdf->Output('id-card.pdf', 'I');
    }

    public function bulkUpgrade(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
            'year_level' => 'required|integer',
        ]);

        try {
            DB::beginTransaction();
            $count = 0;

            foreach ($request->student_ids as $studentId) {
                $student = Student::findOrFail($studentId);
                // In Laravel, getting latest enrollment might need careful querying
                $latestEnrollment = \App\Models\Educational\Student\StudentEnrollment::where('student_id', $studentId)->latest('id')->first();

                if ($latestEnrollment && $latestEnrollment->curriculum) {
                    $oldCurr = $latestEnrollment->curriculum;

                    $newCurr = \App\Models\Educational\Curriculum\Curriculum::firstOrCreate([
                        'major_degree_level_id' => $oldCurr->major_degree_level_id,
                        'academic_year_id' => $request->academic_year_id,
                        'semester_id' => $request->semester_id,
                        'generation_id' => $oldCurr->generation_id,
                        'shift_id' => $oldCurr->shift_id,
                        'year_level' => $request->year_level,
                    ], [
                        'status' => 'active',
                    ]);

                    $exists = \App\Models\Educational\Student\StudentEnrollment::where('student_id', $studentId)
                        ->where('curriculum_id', $newCurr->id)
                        ->exists();

                    if (! $exists) {
                        \App\Models\Educational\Student\StudentEnrollment::create([
                            'student_id' => $studentId,
                            'curriculum_id' => $newCurr->id,
                            'status' => 'active',
                        ]);
                        $count++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "$count students upgraded successfully.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk Upgrade failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to upgrade students.',
            ], 500);
        }
    }

    public function exportTemplate()
    {
        $filename = 'student_import_template.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentsTemplateExport,
            $filename
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\StudentsImport, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Students imported successfully!',
            ]);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = 'Row '.$failure->row().': '.implode(', ', $failure->errors());
            }

            return response()->json([
                'success' => false,
                'message' => 'Validation error: '.implode(' | ', $errors),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Import failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to import students. '.$e->getMessage(),
            ], 500);
        }
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $array = \Maatwebsite\Excel\Facades\Excel::toArray(
                new class implements \Maatwebsite\Excel\Concerns\WithHeadingRow
                {
                    // Empty inline import
                },
                $request->file('file')
            );

            $rows = $array[0] ?? [];

            $formattedRows = array_map(function ($row) {
                $dob = trim($row['date_of_birth_yyyy_mm_dd'] ?? $row['dob'] ?? '');
                if (! empty($dob)) {
                    try {
                        if (is_numeric($dob)) {
                            $dob = \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($dob))->format('Y-m-d');
                        } else {
                            $dob = \Carbon\Carbon::parse($dob)->format('Y-m-d');
                        }
                    } catch (\Exception $e) {
                        $dob = null;
                    }
                } else {
                    $dob = null;
                }

                return [
                    'code' => trim($row['code_optional'] ?? $row['code'] ?? ''),
                    'email' => trim($row['email'] ?? ''),
                    'first_name_khmer' => trim($row['first_name_khmer'] ?? ''),
                    'last_name_khmer' => trim($row['last_name_khmer'] ?? ''),
                    'first_name_latin' => trim($row['first_name_latin'] ?? ''),
                    'last_name_latin' => trim($row['last_name_latin'] ?? ''),
                    'gender' => trim($row['gender_malefemale'] ?? $row['gender'] ?? 'male'),
                    'dob' => $dob,
                    'phone' => trim($row['phone'] ?? ''),
                    'major' => trim($row['major_name'] ?? $row['major'] ?? ''),
                    'degree_level' => trim($row['degree_level'] ?? ''),
                    'academic_year' => trim($row['academic_year_name'] ?? $row['academic_year'] ?? $row['academic_year_join'] ?? ''),
                    'study_academic_year' => trim($row['study_academic_year'] ?? ''),
                    'semester' => trim($row['semester'] ?? ''),
                    'generation' => trim($row['generation'] ?? ''),
                    'shift' => trim($row['shift'] ?? ''),
                    'year_level' => trim($row['year_level_1_5'] ?? $row['year_level'] ?? '1'),
                ];
            }, $rows);

            // Filter out completely empty rows
            $formattedRows = array_values(array_filter($formattedRows, function ($row) {
                return ! empty($row['first_name_khmer']) || ! empty($row['last_name_khmer']) || ! empty($row['first_name_latin']) || ! empty($row['last_name_latin']);
            }));

            // Perform check data logic before returning
            $checkedData = $this->checkImportData($formattedRows);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Import preview failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to parse Excel file: '.$e->getMessage(),
            ], 500);
        }
    }

    public function importCheck(Request $request)
    {
        $request->validate([
            'students' => 'required|array',
        ]);

        try {
            $checkedData = $this->checkImportData($request->students);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Import check failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to validate students: '.$e->getMessage(),
            ], 500);
        }
    }

    private function checkImportData(array $rows): array
    {
        $checkedStudents = [];

        $academicYears = AcademicYear::all();
        $majors = Major::all();
        $studyShifts = StudyShift::all();
        $semesters = Semester::all();

        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            $code = trim($row['code'] ?? '');

            // ── Check existence ──────────────────────────────────────────────
            $student = null;
            if ($code) {
                $student = Student::where('code', $code)->first();
            }
            if (! $student && $email) {
                $user = \App\Models\User::where('email', $email)->first();
                if ($user) {
                    if ($user->userInformation) {
                        $student = Student::where('user_information_id', $user->userInformation->id)->first();
                    }
                    if (! $student) {
                        $student = Student::whereHas('userInformation', fn ($u) => $u->where('user_id', $user->id))->first();
                    }
                }
            }

            // Clean string helper
            $clean = function (?string $str) {
                if ($str === null) {
                    return '';
                }
                $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);

                return mb_strtolower($normalized, 'UTF-8');
            };

            // Resolve entry academic year id
            $academicYearId = $row['academic_year_id'] ?? null;
            $academicYear = null;
            if ($academicYearId) {
                $academicYear = $academicYears->firstWhere('id', $academicYearId);
            }
            if (! $academicYear && ! empty($row['academic_year'])) {
                $ayName = $clean($row['academic_year']);
                $academicYear = $academicYears->first(fn ($ay) => $clean($ay->name) === $ayName);
            }
            if (! $academicYear) {
                $academicYear = $academicYears->sortByDesc('id')->first();
            }
            $row['academic_year_id'] = $academicYear ? $academicYear->id : null;
            $row['academic_year'] = $academicYear ? $academicYear->name : '';

            // Resolve class/study academic year id
            $classAcademicYearId = $row['class_academic_year_id'] ?? null;
            $classAcademicYear = null;
            if ($classAcademicYearId) {
                $classAcademicYear = $academicYears->firstWhere('id', $classAcademicYearId);
            }
            if (! $classAcademicYear && ! empty($row['study_academic_year'])) {
                $sayName = $clean($row['study_academic_year']);
                $classAcademicYear = $academicYears->first(fn ($ay) => $clean($ay->name) === $sayName);
            }
            // Fallback calculation if class academic year is not resolved yet
            if (! $classAcademicYear && $academicYear) {
                $numericYearLevel = (int) ($row['year_level'] ?? 1);
                if ($numericYearLevel > 1) {
                    if (preg_match('/^(\d{4})/', $academicYear->name, $matches)) {
                        $startYear = (int) $matches[1];
                        $classStartYear = $startYear + ($numericYearLevel - 1);
                        $classEndYear = $classStartYear + 1;
                        $classAcademicYearName = "{$classStartYear}-{$classEndYear}";

                        $classAcademicYear = $academicYears->first(fn ($ay) => $clean($ay->name) === $clean($classAcademicYearName));
                    }
                }
            }
            if (! $classAcademicYear) {
                $classAcademicYear = $academicYear; // default to entry year
            }
            $row['class_academic_year_id'] = $classAcademicYear ? $classAcademicYear->id : null;
            $row['study_academic_year'] = $classAcademicYear ? $classAcademicYear->name : '';

            // Resolve semester
            $semesterId = $row['semester_id'] ?? null;
            $semester = null;
            if ($semesterId) {
                $semester = $semesters->firstWhere('id', $semesterId);
            }
            if (! $semester && ! empty($row['semester']) && $classAcademicYear) {
                $semName = $clean($row['semester']);
                $semester = $semesters->where('academic_year_id', $classAcademicYear->id)
                    ->first(fn ($s) => $clean($s->name) === $semName);
            }
            if (! $semester && $classAcademicYear) {
                $semester = $semesters->where('academic_year_id', $classAcademicYear->id)->first();
            }
            $row['semester_id'] = $semester ? $semester->id : null;

            // Resolve Shift
            $shiftId = $row['shift_id'] ?? null;
            $shift = null;
            if ($shiftId) {
                $shift = $studyShifts->firstWhere('id', $shiftId);
            }
            if (! $shift && ! empty($row['shift'])) {
                $shName = $clean($row['shift']);
                $shift = $studyShifts->first(fn ($s) => $clean($s->name) === $shName);
            }
            if (! $shift) {
                $shift = $studyShifts->first();
            }
            $row['shift_id'] = $shift ? $shift->id : null;

            // Resolve Major
            $majorId = $row['major_id'] ?? null;
            $major = null;
            if ($majorId) {
                $major = $majors->firstWhere('id', $majorId);
            }
            if (! $major && ! empty($row['major'])) {
                $mName = $clean($row['major']);
                $major = $majors->first(fn ($m) => $clean($m->name) === $mName);
            }
            $row['major_id'] = $major ? $major->id : null;

            // Resolve Degree Level
            $degreeLevelId = $row['degree_level_id'] ?? null;
            $row['degree_level_id'] = $degreeLevelId ? (int) $degreeLevelId : null;
            if (! $row['degree_level_id'] && $major) {
                $majorDegreeLevel = \App\Models\Educational\Structure\MajorDegreeLevel::where('major_id', $major->id)->first();
                if ($majorDegreeLevel) {
                    $row['degree_level_id'] = $majorDegreeLevel->degree_level_id;
                }
            }

            // Determine status
            $majorDegreeLevel = null;
            if ($row['major_id'] && $row['degree_level_id']) {
                $majorDegreeLevel = \App\Models\Educational\Structure\MajorDegreeLevel::where('major_id', $row['major_id'])
                    ->where('degree_level_id', $row['degree_level_id'])
                    ->first();
            }

            $curriculum = null;
            if ($majorDegreeLevel && $classAcademicYear) {
                $generation = null;
                if (! empty($row['generation'])) {
                    $genName = $clean($row['generation']);
                    $generation = $academicYears->whereNotNull('generations')
                        ->first(fn ($ay) => $clean($ay->generations) === $genName);
                }
                if (! $generation) {
                    $generation = $academicYears->whereNotNull('generations')->sortByDesc('id')->first();
                }

                $curriculum = \App\Models\Educational\Curriculum\Curriculum::where('major_degree_level_id', $majorDegreeLevel->id)
                    ->where('academic_year_id', $classAcademicYear->id)
                    ->where('semester_id', $row['semester_id'])
                    ->where('generation_id', $generation ? $generation->id : null)
                    ->where('year_level', $row['year_level'] ?: 1)
                    ->where('shift_id', $row['shift_id'])
                    ->first();
            }

            if (! $student) {
                if ($curriculum) {
                    $row['status'] = 'សិស្សថ្មី (នឹងត្រូវបង្កើត)';
                    $row['status_color'] = 'success';
                    $row['status_code'] = 'new';
                } else {
                    $row['status'] = 'សិស្សថ្មី តែថ្នាក់សិក្សាមិនទាន់បង្កើត';
                    $row['status_color'] = 'warning';
                    $row['status_code'] = 'class_not_found';
                }
            } else {
                if ($curriculum) {
                    $enrollment = \App\Models\Educational\Student\StudentEnrollment::where('student_id', $student->id)
                        ->where('curriculum_id', $curriculum->id)
                        ->first();

                    if ($enrollment) {
                        $row['status'] = 'និស្សិតមានហើយ និងមានថ្នាក់នេះ';
                        $row['status_color'] = 'blue';
                        $row['status_code'] = 'enrolled';
                    } else {
                        $row['status'] = 'និស្សិតមានហើយ តែគ្មានថ្នាក់នេះទេ';
                        $row['status_color'] = 'orange';
                        $row['status_code'] = 'not_enrolled';
                    }
                } else {
                    $row['status'] = 'និស្សិតមានហើយ តែថ្នាក់សិក្សាមិនទាន់បង្កើត';
                    $row['status_color'] = 'warning';
                    $row['status_code'] = 'class_not_found';
                }
            }
            $checkedStudents[] = $row;
        }

        return $checkedStudents;
    }

    public function importFinal(Request $request)
    {
        $request->validate([
            'students' => 'required|array',
        ]);

        $autoCreateClasses = filter_var($request->input('auto_create_classes', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $results = [];
            $importedCount = 0;
            $failedCount = 0;
            $skippedCount = 0;

            $academicYears = AcademicYear::all();
            $majors = Major::all();
            $studyShifts = StudyShift::all();
            $semesters = Semester::all();

            foreach ($request->students as $row) {
                $email = trim($row['email'] ?? '');
                $code = trim($row['code'] ?? '');
                if (empty($row['first_name_khmer']) && empty($row['last_name_khmer']) && empty($row['first_name_latin']) && empty($row['last_name_latin'])) {
                    $row['import_status'] = 'Skipped (រំលង): No name provided';
                    $row['import_status_code'] = 'skipped';
                    $results[] = $row;
                    $skippedCount++;

                    continue;
                }

                try {
                    DB::beginTransaction();

                    // Resolve Entry Academic Year
                    $academicYearId = $row['academic_year_id'] ?? null;
                    $academicYear = null;
                    if ($academicYearId) {
                        $academicYear = $academicYears->firstWhere('id', $academicYearId);
                    }
                    if (! $academicYear) {
                        throw new \Exception('មិនអាចកំណត់ឆ្នាំចូលរៀនបានទេ (Could not resolve entry academic year)');
                    }

                    // Resolve Class Academic Year
                    $classAcademicYearId = $row['class_academic_year_id'] ?? null;
                    $classAcademicYear = null;
                    if ($classAcademicYearId) {
                        $classAcademicYear = $academicYears->firstWhere('id', $classAcademicYearId);
                    }
                    if (! $classAcademicYear) {
                        $classAcademicYear = $academicYear; // default fallback
                    }

                    // Find or Create User/UserInfo/Student
                    $student = null;
                    if ($code) {
                        $student = Student::where('code', $code)->first();
                    }
                    if (! $student && $email) {
                        $user = \App\Models\User::where('email', $email)->first();
                        if ($user) {
                            if ($user->userInformation) {
                                $student = Student::where('user_information_id', $user->userInformation->id)->first();
                            }
                            if (! $student) {
                                $student = Student::whereHas('userInformation', fn ($u) => $u->where('user_id', $user->id))->first();
                            }
                        }
                    }

                    $user = null;
                    if ($student && $student->userInformation && $student->userInformation->user) {
                        $user = $student->userInformation->user;
                    }

                    if ($email) {
                        if (! $user) {
                            $user = \App\Models\User::where('email', $email)->first();
                        }
                        if (! $user) {
                            $user = \App\Models\User::create([
                                'name' => trim(($row['first_name_latin'] ?? '').' '.($row['last_name_latin'] ?? '')) ?: 'Student',
                                'email' => $email,
                                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                            ]);
                            $user->assignRole('Student');
                        }
                    }

                    $userInfo = null;
                    if ($student) {
                        $userInfo = $student->userInformation;
                    }
                    $dob = null;
                    if (! empty($row['dob']) && trim($row['dob']) !== 'Invalid Date') {
                        try {
                            $dob = \Carbon\Carbon::parse($row['dob'])->format('Y-m-d');
                        } catch (\Exception $e) {
                            $dob = null;
                        }
                    }

                    $userInfoData = [
                        'first_name' => trim($row['first_name_khmer'] ?? ''),
                        'last_name' => trim($row['last_name_khmer'] ?? ''),
                        'latin_first_name' => trim($row['first_name_latin'] ?? ''),
                        'latin_last_name' => trim($row['last_name_latin'] ?? ''),
                        'gender' => strtolower(trim($row['gender'] ?? 'male')),
                        'dob' => $dob,
                        'phone' => trim($row['phone'] ?? ''),
                    ];
                    if ($user) {
                        $userInfoData['user_id'] = $user->id;
                    }

                    if ($userInfo) {
                        $userInfo->update(array_filter($userInfoData, fn ($val) => $val !== '' && $val !== null));
                    } else {
                        $userInfo = UserInformation::create($userInfoData);
                    }

                    if ($student) {
                        $student->update([
                            'user_information_id' => $userInfo->id,
                            'academic_year_id' => $academicYear->id,
                        ]);
                        if ($code && $student->code !== $code) {
                            $codeExists = Student::where('code', $code)->where('id', '!=', $student->id)->exists();
                            if (! $codeExists) {
                                $student->update(['code' => $code]);
                            }
                        }
                    } else {
                        $student = Student::create([
                            'code' => $code ?: 'STU-'.strtoupper(substr(uniqid(), -6)),
                            'user_information_id' => $userInfo->id,
                            'academic_year_id' => $academicYear->id,
                            'verification_status' => 'pending',
                            'status' => 'active',
                        ]);
                    }

                    // Resolve Major Degree Level Curriculum
                    if ($row['major_id'] && $row['degree_level_id']) {
                        $majorDegreeLevel = \App\Models\Educational\Structure\MajorDegreeLevel::where('major_id', $row['major_id'])
                            ->where('degree_level_id', $row['degree_level_id'])
                            ->first();

                        if ($majorDegreeLevel) {
                            $semester = null;
                            if ($row['semester_id']) {
                                $semester = $semesters->firstWhere('id', $row['semester_id']);
                            }

                            $shift = null;
                            if ($row['shift_id']) {
                                $shift = $studyShifts->firstWhere('id', $row['shift_id']);
                            }

                            $generation = null;
                            if (! empty($row['generation'])) {
                                $cleanGen = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $row['generation']);
                                $generation = $academicYears->whereNotNull('generations')
                                    ->first(fn ($ay) => mb_strtolower(preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $ay->generations), 'UTF-8') === mb_strtolower($cleanGen, 'UTF-8'));
                            }
                            if (! $generation) {
                                $generation = $academicYears->whereNotNull('generations')->sortByDesc('id')->first();
                            }

                            $curriculum = \App\Models\Educational\Curriculum\Curriculum::where('major_degree_level_id', $majorDegreeLevel->id)
                                ->where('academic_year_id', $classAcademicYear->id)
                                ->where('semester_id', $semester ? $semester->id : null)
                                ->where('generation_id', $generation ? $generation->id : null)
                                ->where('year_level', $row['year_level'] ?: 1)
                                ->where('shift_id', $shift ? $shift->id : null)
                                ->first();

                            if (! $curriculum) {
                                if (! $autoCreateClasses) {
                                    throw new \Exception('ថ្នាក់សិក្សាមិនទាន់បង្កើត (Class curriculum not created)');
                                }

                                $curriculumName = 'Year '.($row['year_level'] ?: 1).' - '.($semester ? $semester->name : '1');
                                $major = $majors->firstWhere('id', $row['major_id']);
                                if ($major) {
                                    $curriculumName .= ' - '.$major->name;
                                }
                                if ($shift) {
                                    $curriculumName .= ' ('.$shift->name.')';
                                }

                                $curriculum = \App\Models\Educational\Curriculum\Curriculum::create([
                                    'name' => $curriculumName,
                                    'major_degree_level_id' => $majorDegreeLevel->id,
                                    'academic_year_id' => $classAcademicYear->id,
                                    'semester_id' => $semester ? $semester->id : null,
                                    'generation_id' => $generation ? $generation->id : null,
                                    'shift_id' => $shift ? $shift->id : null,
                                    'year_level' => $row['year_level'] ?: 1,
                                    'is_active' => true,
                                ]);
                            }

                            if ($curriculum) {
                                $enrollment = \App\Models\Educational\Student\StudentEnrollment::where('student_id', $student->id)
                                    ->where('curriculum_id', $curriculum->id)->first();
                                if ($enrollment) {
                                    $enrollment->update([
                                        'curriculum_id' => $curriculum->id,
                                        'semester_id' => $curriculum->semester_id,
                                        'status' => 'active',
                                    ]);
                                } else {
                                    \App\Models\Educational\Student\StudentEnrollment::create([
                                        'student_id' => $student->id,
                                        'curriculum_id' => $curriculum->id,
                                        'academic_year_id' => $classAcademicYear->id,
                                        'semester_id' => $curriculum->semester_id,
                                        'status' => 'active',
                                    ]);
                                }
                            }
                        }
                    }
                    DB::commit();
                    $row['import_status'] = 'Success (ជោគជ័យ)';
                    $row['import_status_code'] = 'success';
                    $importedCount++;
                } catch (\Exception $e) {
                    DB::rollBack();
                    $row['import_status'] = 'Failed (បរាជ័យ): '.$e->getMessage();
                    $row['import_status_code'] = 'failed';
                    $failedCount++;
                }
                $results[] = $row;
            }

            return response()->json([
                'success' => true,
                'message' => "Import complete. Success: $importedCount, Failed: $failedCount, Skipped: $skippedCount",
                'results' => $results,
                'imported_count' => $importedCount,
                'failed_count' => $failedCount,
            ]);
        } catch (\Exception $e) {
            Log::error('Import final failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to save imported students: '.$e->getMessage(),
            ], 500);
        }
    }
}
