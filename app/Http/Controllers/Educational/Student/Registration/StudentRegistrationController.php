<?php

namespace App\Http\Controllers\Educational\Student\Registration;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class StudentRegistrationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.registrations.view', only: ['index', 'show', 'reportFiltered', 'lookupTuitionFee', 'viewRegistrations', 'getRegistrationsJson']),
            new Middleware('permission:academic.registrations.create', only: ['store', 'createFinancialRegistration', 'createFinancialPayment']),
            new Middleware('permission:academic.registrations.edit', only: ['updateRegistration']),
            new Middleware('permission:academic.registrations.delete', only: ['destroyRegistration']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $query = StudentEnrollment::select([
                'id',
                'student_id',
                'curriculum_id',
                'semester_id',
                'academic_year_id',
                'status',
                'remarks',
            ])
                ->with([
                    'student:id,code,user_information_id',
                    'student.userInformation:id,first_name,last_name,latin_first_name,latin_last_name,avatar',
                    'curriculum.majorDegreeLevel.major:id,name',
                    'semester:id,name',
                    'academicYear:id,name',
                    'curriculum.studyShift:id,name',
                    'curriculum.generation:id,generations as name',
                ]);

            if ($request->filled('academic_year_id')) {
                $query->whereHas('curriculum', function ($q) use ($request) {
                    $q->where('academic_year_id', $request->academic_year_id);
                });
            }

            if ($request->filled('major_degree_level_id')) {
                $query->whereHas('curriculum', function ($q) use ($request) {
                    $q->where('major_degree_level_id', $request->major_degree_level_id);
                });
            }

            if ($request->filled('shift_id')) {
                $query->whereHas('curriculum', function ($q) use ($request) {
                    $q->where('shift_id', $request->shift_id);
                });
            }

            if ($request->filled('generation_id')) {
                $query->whereHas('curriculum', function ($q) use ($request) {
                    $q->where('generation_id', $request->generation_id);
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $data = $query->latest()->get();

            $filters = [
                'academic_years' => AcademicYear::select('id', 'name')->orderBy('id', 'desc')->get(),
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
                'shifts' => StudyShift::select('id', 'name')->get(),
                'statuses' => ['pending', 'registered', 'active', 'graduated', 'dropped', 'transferred', 'suspended'],
            ];

            if ($request->get('group_by') === 'major') {
                $grouped = $data->groupBy(fn ($item) => $item->curriculum->majorDegreeLevel->major->name ?? 'មិនមានជំនាញ');
                $summary = $grouped->map(fn ($group) => [
                    'total_students' => $group->count(),
                    'students' => $group,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'របាយការណ៍តាមជំនាញ ✅',
                    'filters' => $filters,
                    'data' => $summary,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'ទាញយកបញ្ជីការចុះឈ្មោះវគ្គសិក្សាបានជោគជ័យ ✅',
                'filters' => $filters,
                'data' => $data,
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Failed to fetch student registers', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'បរាជ័យក្នុងការទាញយកទិន្នន័យ ❌',
            ], 500);
        }
    }

    /**
     * 🟢 Register New Student
     */
    public function store(Request $request)
    {

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'latin_first_name' => 'required|string',
            'latin_last_name' => 'required|string',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'phone' => 'required|string',

            'avatar' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'birth_address' => 'required|string',
            'current_address' => 'required|string',

            'student_type' => 'required|in:normal,scholarship,exchange,special',
            'status' => 'nullable|in:active,graduated,dropped,transferred,suspended',

            // Parents
            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name' => 'nullable|string|max:255',
            'parents.mom.phone' => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name' => 'nullable|string|max:255',
            'parents.dad.phone' => 'nullable|string|max:30',

            // Transfer
            'transfer.old_school_name_kh' => 'nullable|string',
            'transfer.new_school_name_kh' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();
            $user = User::create([
                'name' => $validated['first_name'].' '.$validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'student',
            ]);

            // 2. Create User Info
            // Assuming createForUser handles file upload logic internally
            $userInfo = UserInformation::createForUser($user->id, [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'latin_first_name' => $validated['latin_first_name'],
                'latin_last_name' => $validated['latin_last_name'],
                'gender' => $validated['gender'],
                'phone' => $validated['phone'],
                'avatar' => $request->file('avatar'),
                'dob' => Carbon::parse($validated['dob'])->format('Y-m-d'),
                'birth_address' => $validated['birth_address'],
                'current_address' => $validated['current_address'],
            ]);

            // 3. Get Academic Year
            $latestAcademicYear = AcademicYear::where('school_id', $validated['school_id'])
                ->orderBy('id', 'DESC')
                ->first();

            // 4. Create Student
            $student = Student::create([
                'code' => 'STU-'.strtoupper(substr(uniqid(), -6)), // Consider using a better generator
                'user_information_id' => $userInfo->id,
                //  'school_id'           => $validated['school_id'],
                'student_type' => $validated['student_type'],
                'academic_year_id' => $latestAcademicYear?->id,
                'verification_status' => $validated['verification_status'] ?? 'pending',
                'status' => $validated['status'] ?? 'active',
            ]);

            // 5. Parents (Refactored Loop)
            $parentsData = [
                'mom' => ['gender' => 'female', 'field' => 'mom_user_information_id'],
                'dad' => ['gender' => 'male', 'field' => 'dad_user_information_id'],
            ];

            $updateUserInfo = [];
            foreach ($parentsData as $key => $meta) {
                if (! empty($validated['parents'][$key]['first_name'])) {
                    $pData = $validated['parents'][$key];

                    $query = UserInformation::where('gender', $meta['gender']);

                    if (! empty($pData['phone'])) {
                        $query->where('phone', $pData['phone']);
                    } else {
                        $query->where('first_name', $pData['first_name'])
                            ->where('last_name', $pData['last_name']);
                    }

                    $pInfo = $query->first();

                    if (! $pInfo) {
                        $pInfo = UserInformation::create([
                            'first_name' => $pData['first_name'],
                            'last_name' => $pData['last_name'],
                            'gender' => $meta['gender'],
                            'phone' => $pData['phone'] ?? null,
                        ]);
                    }

                    $updateUserInfo[$meta['field']] = $pInfo->id;
                }
            }

            if (! empty($updateUserInfo)) {
                $userInfo->update($updateUserInfo);
            }

            // 7. Enrollment (Register student into a curriculum if provided)
            if ($request->filled('curriculum_id')) {
                StudentEnrollment::enrollWithPayment([
                    'student_id' => $student->id,
                    'curriculum_id' => $request->curriculum_id,
                    'shift_id' => $request->shift_id,
                    'semester_id' => $request->semester_id,
                    'academic_year_id' => $request->academic_year_id,
                ]);
            }

            Auth::login($user);
            DB::commit();

            // ---------------------------------------------------------
            // 🔔 NOTIFICATIONS (Shutdown Function)
            // ---------------------------------------------------------

            return response()->json([
                'success' => true,
                'message' => 'សិស្សត្រូវបានចុះឈ្មោះដោយជោគជ័យ ✅',
                'data' => $student, // Optional: return basic data
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Student Registration Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហា​ក្នុងការចុះឈ្មោះសិស្ស ❌',
                'error' => $e->getMessage(), // Hide this in production
            ], 500);
        }
    }

    public function show(string $id)
    {
        $enrollment = StudentEnrollment::with([
            'student.userInformation',
            'curriculum.majorDegreeLevel.major',
            'curriculum.academicYear',
        ])->findOrFail($id);

        $data = [
            'id' => $enrollment->id,
            'total_due' => 0.0,
            'total_paid' => 0.0,
            'remaining_balance' => 0.0,
            'student_name' => $enrollment->student->userInformation->full_name ?? '-',
            'major_name' => $enrollment->curriculum->majorDegreeLevel->major->name ?? '-',
            'academic_year' => $enrollment->curriculum->academicYear->name ?? '-',
        ];

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function reportFiltered(Request $request)
    {
        try {
            $query = StudentEnrollment::query();
            if ($request->filled('from') && $request->filled('to')) {
                $query->whereBetween('created_at', [$request->from, $request->to]);
            }

            $groupType = $request->input('group', 'month');

            switch ($groupType) {
                case 'year':
                    $data = $query->select(
                        DB::raw('YEAR(created_at) as label'),
                        DB::raw('COUNT(*) as total')
                    )->groupBy('label')->orderBy('label')->get();
                    break;

                case 'month':
                    $data = $query->select(
                        DB::raw('DATE_FORMAT(created_at, "%Y-%m") as label'),
                        DB::raw('COUNT(*) as total')
                    )
                        ->groupBy('label')
                        ->orderByDesc('label')
                        ->limit(12) // ✅ Limit to last 12 months
                        ->get()
                        ->sortBy('label') // restore ascending order
                        ->values();
                    break;

                case 'week':
                    $data = $query->select(
                        DB::raw('YEARWEEK(created_at, 1) as label'),
                        DB::raw('COUNT(*) as total')
                    )
                        ->groupBy('label')
                        ->orderByDesc('label')
                        ->limit(4) // ✅ limit to last 4 weeks
                        ->get()
                        ->sortBy('label') // restore ascending order after limit
                        ->values();
                    break;

                case 'day':
                    $data = $query->select(
                        DB::raw('DATE(created_at) as label'),
                        DB::raw('COUNT(*) as total')
                    )
                        ->groupBy('label')
                        ->orderByDesc('label')
                        ->limit(30) // ✅ limit to last 30 days
                        ->get()
                        ->sortBy('label') // restore ascending order after limit
                        ->values();
                    break;
                default:
                    $data = collect([]);
                    break;
            }
            Log::info('📊 Registration count by time unit', [
                'unit' => $validated['unit'] ?? 'year',
                'data' => $data,
            ]);
        } catch (Exception $e) {
            Log::error('❌ Registration count failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        return response()->json([
            'success' => true,
            'labels' => $data->pluck('label'),
        ]);
    }

    public function createFinancialRegistration(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_year_id' => 'required',
            'major_degree_level_id' => 'required',
            'year_level' => 'integer|in:1,2,3,4',
        ]);

        try {
            // Find all active curriculums matching the criteria
            $curriculums = Curriculum::where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('year_level', $validated['year_level'] ?? 1)
                ->where('is_active', true)
                ->get();

            if ($curriculums->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'មិនមានថ្នាក់សិក្សាណាមួយត្រូវបានរកឃើញសម្រាប់ព័ត៌មានខាងលើទេ ❌',
                ], 400);
            }

            foreach ($curriculums as $curr) {
                StudentEnrollment::firstOrCreate([
                    'student_id' => $validated['student_id'],
                    'curriculum_id' => $curr->id,
                    'academic_year_id' => $curr->academic_year_id,
                    'semester_id' => $curr->semester_id,
                ], [
                    'status' => 'registered',
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $curriculums->first()->id, // Return first curriculum id as virtual registration id
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Registration Error', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function createFinancialPayment(Request $request)
    {
        return response()->json(['success' => false, 'message' => 'Payment flow is disabled.'], 400);
    }

    public function lookupTuitionFee(Request $request)
    {
        return response()->json([
            'success' => true,
            'fee' => 0,
        ]);
    }

    public function viewRegistrations()
    {
        return Inertia::render('Educational/Student/components/RegistrationList');
    }

    public function getRegistrationsJson(Request $request)
    {
        $query = StudentEnrollment::with([
            'student.userInformation',
            'curriculum.majorDegreeLevel.major',
            'curriculum.majorDegreeLevel.degreeLevel',
            'curriculum.academicYear',
            'curriculum.studyShift',
            'semester',
            'academicYear',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                    ->orWhereHas('userInformation', function ($u) use ($search) {
                        $u->where('first_name', 'like', "%$search%")
                            ->orWhere('last_name', 'like', "%$search%");
                    });
            });
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        $enrollments = $query->latest()->get();

        // Group enrollments to mimic registrations: grouped by student_id, academic_year_id, major_degree_level_id, year_level
        $grouped = $enrollments->groupBy(function ($en) {
            return $en->student_id . '-' . ($en->curriculum?->academic_year_id ?? $en->academic_year_id) . '-' . ($en->curriculum?->major_degree_level_id) . '-' . ($en->curriculum?->year_level ?? 1);
        });

        $registrationRecords = $grouped->map(function ($group, $key) {
            $first = $group->first();
            
            // Build a virtual registration record
            return (object) [
                'id' => $first->id,
                'student_id' => $first->student_id,
                'student' => $first->student,
                'academic_year_id' => $first->curriculum?->academic_year_id ?? $first->academic_year_id,
                'academic_year' => $first->curriculum?->academicYear ?? $first->academicYear,
                'major_degree_level_id' => $first->curriculum?->major_degree_level_id,
                'major_degree_level' => $first->curriculum?->majorDegreeLevel,
                'major_name' => $first->curriculum?->majorDegreeLevel?->major?->name,
                'year_level' => $first->curriculum?->year_level ?? 1,
                'status' => $first->status,
                'balance' => 0.0,
                'remarks' => $first->remarks,
                'created_at' => $first->created_at,
                'updated_at' => $first->updated_at,
                'enrollments' => $group->values()->all(),
            ];
        })->values();

        // Paginate manually
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);
        $total = $registrationRecords->count();
        $items = $registrationRecords->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return response()->json([
            'data' => $items,
            'total' => $total,
            'filters' => [
                'academic_years' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name']),
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->sortBy('major.name')->values(),
            ],
        ]);
    }

    public function updateRegistration(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        try {
            $enrollment = StudentEnrollment::findOrFail($id);
            $enrollment->update($validated);

            return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function deleteRegistration($id)
    {
        try {
            $enrollment = StudentEnrollment::findOrFail($id);
            StudentEnrollment::deleteEnrollment($enrollment->id);

            return response()->json(['success' => true, 'message' => 'បានលុបទិន្នន័យជោគជ័យ ✅']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    //  enroll---------------------------

    public function getAvailableClasses(Request $request)
    {
        $query = Curriculum::with(['studyShift', 'semester'])
            ->where('is_active', true);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->filled('year_level')) {
            $query->where('year_level', $request->year_level);
        }

        if ($request->filled('student_id')) {
            $studentId = $request->student_id;

            // If No registration_id, we can show curriculums they aren't in yet.
            $query->whereDoesntHave('enrollments', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            });
        }

        return response()->json($query->orderBy('year_level')->latest()->get());
    }

    public function bulkEnrollStudents(Request $request)
    {
        $autoCreate = $request->boolean('auto_create', false);

        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            // curriculum_id is only required when NOT auto-creating
            'curriculum_id' => $autoCreate ? 'nullable' : 'required|exists:curriculums,id',
            // These are required when auto-creating
            'academic_year_id' => $autoCreate ? 'required|exists:academic_years,id' : 'nullable',
            'major_degree_level_id' => $autoCreate ? 'required|exists:major_degree_levels,id' : 'nullable',
            'semester_id' => $autoCreate ? 'required|exists:academic_semesters,id' : 'nullable',
            'year_level' => 'nullable|integer|min:1|max:5',
            'generation_id' => 'nullable|exists:academic_years,id',
            'shift_id' => 'nullable|exists:academic_study_shifts,id',
        ]);

        try {
            DB::beginTransaction();

            // -----------------------------------------------------------------
            // Resolve the Curriculum — either find existing or auto-create
            // -----------------------------------------------------------------
            if ($autoCreate) {
                $matchAttrs = [
                    'academic_year_id' => $validated['academic_year_id'],
                    'major_degree_level_id' => $validated['major_degree_level_id'],
                    'semester_id' => $validated['semester_id'],
                ];
                if (! empty($validated['year_level'])) {
                    $matchAttrs['year_level'] = $validated['year_level'];
                }
                if (! empty($validated['generation_id'])) {
                    $matchAttrs['generation_id'] = $validated['generation_id'];
                }
                if (! empty($validated['shift_id'])) {
                    $matchAttrs['shift_id'] = $validated['shift_id'];
                }

                // Build a meaningful auto-generated name
                $semester = Semester::find($validated['semester_id']);
                $yearLabel = isset($validated['year_level']) ? "ឆ្នាំទី {$validated['year_level']}" : '';
                $semLabel = $semester ? "ឆមាស {$semester->name}" : '';
                $autoName = trim(implode(' - ', array_filter([$yearLabel, $semLabel, 'Auto'])));

                $cur = Curriculum::firstOrCreate(
                    $matchAttrs,
                    array_merge($matchAttrs, [
                        'name' => $autoName,
                        'is_active' => true,
                        'max_students' => 50,
                    ])
                );

                $wasCreated = $cur->wasRecentlyCreated;
            } else {
                $cur = Curriculum::findOrFail($validated['curriculum_id']);
                $wasCreated = false;
            }

            // -----------------------------------------------------------------
            // Enroll each student into the resolved curriculum
            // -----------------------------------------------------------------
            $count = 0;
            $errors = [];

            foreach ($validated['student_ids'] as $studentId) {
                // Skip if already enrolled in this curriculum
                $exists = StudentEnrollment::where('student_id', $studentId)
                    ->where('curriculum_id', $cur->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                StudentEnrollment::create([
                    'student_id' => $studentId,
                    'academic_year_id' => $cur->academic_year_id,
                    'curriculum_id' => $cur->id,
                    'semester_id' => $cur->semester_id,
                    'enrollment_date' => now(),
                    'status' => 'active',
                    'created_by' => auth()->id(),
                ]);
                $count++;
            }

            DB::commit();

            $msg = $wasCreated
                ? "បានបង្កើតថ្នាក់ថ្មី \"{$cur->name}\" និងបញ្ចូលសិស្ស $count នាក់ជោគជ័យ ✅"
                : "បានបញ្ចូលសិស្ស $count នាក់ទៅក្នុងថ្នាក់ជោគជ័យ ✅";

            return response()->json([
                'success' => true,
                'message' => $msg,
                'curriculum_id' => $cur->id,
                'auto_created' => $wasCreated,
                'errors' => $errors,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ bulkEnrollStudents failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkRegisterStudents(Request $request)
    {
        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'year_level' => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $curriculums = Curriculum::where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('year_level', $validated['year_level'] ?? 1)
                ->where('is_active', true)
                ->get();

            if ($curriculums->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'មិនមានថ្នាក់សិក្សាណាមួយត្រូវបានរកឃើញសម្រាប់ព័ត៌មានខាងលើទេ ❌',
                ], 400);
            }

            $count = 0;
            foreach ($validated['student_ids'] as $studentId) {
                foreach ($curriculums as $curr) {
                    $enrollment = StudentEnrollment::firstOrCreate([
                        'student_id' => $studentId,
                        'curriculum_id' => $curr->id,
                        'academic_year_id' => $curr->academic_year_id,
                        'semester_id' => $curr->semester_id,
                    ], [
                        'status' => 'active',
                    ]);
                    if ($enrollment->wasRecentlyCreated) {
                        $count++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "បានចុះឈ្មោះសិស្ស $count នាក់ជោគជ័យ ✅",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getRegistrationDependencies()
    {
        try {
            return response()->json([
                'academic_years' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name']),
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->sortBy(fn ($m) => $m->major?->name)->values(),
                'semesters' => Semester::getCachedList(),
                'generations' => AcademicYear::getCachedList()->whereNotNull('generations')->values(),
                'shifts' => StudyShift::getCachedList(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function registrationPdf($id)
    {
        $enrollment = StudentEnrollment::with([
            'student.userInformation.birthAddress',
            'student.userInformation.currentAddress',
            'student.userInformation.mom',
            'student.userInformation.dad',
            'curriculum.academicYear',
            'curriculum.majorDegreeLevel.major',
            'curriculum.majorDegreeLevel.degreeLevel',
        ])->findOrFail($id);

        $registration = (object) [
            'id' => $enrollment->id,
            'student' => $enrollment->student,
            'academic_year' => $enrollment->curriculum?->academicYear ?? $enrollment->academicYear,
            'majorDegreeLevel' => $enrollment->curriculum?->majorDegreeLevel,
            'year_level' => $enrollment->curriculum?->year_level ?? 1,
            'created_at' => $enrollment->created_at,
        ];

        $html = view('Educational.pdf.registration_contract', compact('registration'))->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output("registration-{$id}.pdf", 'I');
    }
}
