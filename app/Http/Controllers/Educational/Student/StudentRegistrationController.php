<?php
namespace App\Http\Controllers\Educational\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Auth, Log};
use Inertia\Inertia;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Student\{Student, StudentPayment, StudentEnrollment};
use App\Models\Educational\Timetable\StudyShift;
use App\Services\Notification\{NotificationService, TelegramFluent};
use Carbon\Carbon; 
class StudentRegistrationController extends Controller
{

    public function index(Request $request)
    {
        try {
            $query = StudentEnrollment::select([
                'id',
                'student_id',
                'curriculum_id',
                'semester_id',
                'academic_year_id',
                'total_fee_to_pay',
                'discount',
                'final_fee',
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
                'major_degree_levels' => \App\Models\Educational\Structure\MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
                'shifts' => StudyShift::select('id', 'name')->get(),
                'statuses' => ['pending', 'registered', 'active', 'graduated', 'dropped', 'transferred', 'suspended'],
            ];

            if ($request->get('group_by') === 'major') {
                $grouped = $data->groupBy(fn($item) => $item->curriculum->majorDegreeLevel->major->name ?? 'មិនមានជំនាញ');
                $summary = $grouped->map(fn($group) => [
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
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|min:6',
            'first_name'       => 'required|string',
            'last_name'        => 'required|string',
            'latin_first_name' => 'required|string',
            'latin_last_name'  => 'required|string',
            'gender'           => 'required|in:male,female,other',
            'dob'              => 'required|date',
            'phone'            => 'required|string',

            'avatar'           => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'birth_address'    => 'required|string',
            'current_address'  => 'required|string',

            'student_type'     => 'required|in:normal,scholarship,exchange,special',
            'status'           => 'nullable|in:active,graduated,dropped,transferred,suspended',

            // Parents
            'parents.mom.first_name' => 'nullable|string|max:255',
            'parents.mom.last_name'  => 'nullable|string|max:255',
            'parents.mom.phone'      => 'nullable|string|max:30',
            'parents.dad.first_name' => 'nullable|string|max:255',
            'parents.dad.last_name'  => 'nullable|string|max:255',
            'parents.dad.phone'      => 'nullable|string|max:30',

            // Scholarship & Transfer
            'scholarship.type'              => 'nullable|in:none,partial,full',
            'scholarship.duration_years'    => 'nullable|integer',
            'scholarship.academic_year'     => 'nullable|string',
            'transfer.old_school_name_kh'   => 'nullable|string',
            'transfer.new_school_name_kh'   => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();
            $user = User::create([
                'name'     => $validated['first_name'] . ' ' . $validated['last_name'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'student',
            ]);

            // 2. Create User Info
            // Assuming createForUser handles file upload logic internally
            $userInfo = UserInformation::createForUser($user->id, [
                'first_name'       => $validated['first_name'],
                'last_name'        => $validated['last_name'],
                'latin_first_name' => $validated['latin_first_name'],
                'latin_last_name'  => $validated['latin_last_name'],
                'gender'           => $validated['gender'],
                'phone'            => $validated['phone'],
                'avatar'           => $request->file('avatar'),
                'dob'              => Carbon::parse($validated['dob'])->format('Y-m-d'),
                'birth_address'    => $validated['birth_address'],
                'current_address'  => $validated['current_address'],
            ]);

            // 3. Get Academic Year
            $latestAcademicYear = AcademicYear::where('school_id', $validated['school_id'])
                ->orderBy('id', 'DESC')
                ->first();

            // 4. Create Student
            $student = Student::create([
                'code'                => 'STU-' . strtoupper(substr(uniqid(), -6)), // Consider using a better generator
                'user_information_id' => $userInfo->id,
                //  'school_id'           => $validated['school_id'],
                'student_type'        => $validated['student_type'],
                'academic_year_id'    => $latestAcademicYear?->id,
                'verification_status' => $validated['verification_status'] ?? 'pending',
                'status'              => $validated['status'] ?? 'active',
            ]);

            // 5. Parents (Refactored Loop)
            $parentsData = [
                'mom' => ['gender' => 'female', 'field' => 'mom_user_information_id'],
                'dad' => ['gender' => 'male', 'field' => 'dad_user_information_id']
            ];

            $updateUserInfo = [];
            foreach ($parentsData as $key => $meta) {
                if (!empty($validated['parents'][$key]['first_name'])) {
                    $pData = $validated['parents'][$key];

                    $query = UserInformation::where('gender', $meta['gender']);
                    
                    if (!empty($pData['phone'])) {
                        $query->where('phone', $pData['phone']);
                    } else {
                        $query->where('first_name', $pData['first_name'])
                              ->where('last_name', $pData['last_name']);
                    }
                    
                    $pInfo = $query->first();

                    if (!$pInfo) {
                        $pInfo = UserInformation::create([
                            'first_name' => $pData['first_name'],
                            'last_name'  => $pData['last_name'],
                            'gender'     => $meta['gender'],
                            'phone'      => $pData['phone'] ?? null,
                        ]);
                    }

                    $updateUserInfo[$meta['field']] = $pInfo->id;
                }
            }
            
            if (!empty($updateUserInfo)) {
                $userInfo->update($updateUserInfo);
            }

            // 6. Scholarship
            if (!empty($validated['scholarship']['type']) && $validated['scholarship']['type'] !== 'none') {
                $student->scholarships()->create([
                    //    'school_id'       => $student->school_id,
                    'type'            => $validated['scholarship']['type'],
                    'duration_years'  => $validated['scholarship']['duration_years'],
                    'academic_year'   => $validated['scholarship']['academic_year'],
                    'is_active'       => true,
                ]);
            }

            // 7. Enrollment (Register student into a curriculum if provided)
            if ($request->filled('curriculum_id')) {
                StudentEnrollment::enrollWithPayment([
                    'student_id'       => $student->id,
                    'curriculum_id'    => $request->curriculum_id,
                    'shift_id'         => $request->shift_id,
                    'amount_due'       => $request->final_fee ?? $request->amount_due ?? 0,
                    'amount_paid'      => $request->amount_paid ?? 0,
                    'semester_id'      => $request->semester_id,
                    'academic_year_id' => $request->academic_year_id,
                    'total_fee_to_pay' => $request->total_fee_to_pay ?? $request->amount_due ?? 0,
                    'discount'         => $request->discount ?? 0,
                    'final_fee'        => $request->final_fee ?? $request->amount_due ?? 0,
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
                'data'    => $student // Optional: return basic data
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
                'error'   => $e->getMessage(), // Hide this in production
            ], 500);
        }
    }




    public function show(string $id)
    {
        $reg = \App\Models\Educational\Student\StudentRegistration::with([
            'student.userInformation',
            'majorDegreeLevel.major',
            'academicYear',
            'payments'
        ])->findOrFail($id);

        $totalPaid = (float) $reg->payments()->sum('amount_paid');
        
        $data = [
            'id' => $reg->id,
            'total_due' => (float) $reg->total_fee,
            'total_paid' => $totalPaid,
            'remaining_balance' => (float) ($reg->final_fee - $totalPaid),
            'student_name' => $reg->student->userInformation->full_name ?? '-',
            'major_name' => $reg->majorDegreeLevel->major->name ?? '-',
            'academic_year' => $reg->academicYear->name ?? '-',
        ];

        return response()->json(['success' => true, 'data' => $data]);
    }


    public function showEnrollment($id)
    {

        try {
            $enrollment = StudentEnrollment::with([
                'curriculum.semester',
                'curriculum.majorDegreeLevel.major',
            ])->findOrFail($id);

      
            // 🔹 ទាញប្រវត្តិបង់ប្រាក់ទាំងអស់សម្រាប់វគ្គនេះ
            $payments = StudentPayment::where('student_enrollment_id', $enrollment->id)
                ->orderBy('payment_date', 'desc')
                ->get([
                    'id',
                    'amount_due',
                    'amount_paid',
                    'balance',
                    'payment_status',
                    'payment_method',
                    'payment_date'
                ]);

            $lastPayment = $payments->first();
            $totalPaid = $payments->sum('amount_paid');
            $totalDue = $enrollment->final_fee ?? $enrollment->curriculum->price ?? 0;
            $remainingBalance = $totalDue - $totalPaid;

            // 📅 ទាញយកថ្ងៃខែពី Semester
            $semester = $enrollment->curriculum->semester;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'tuition_fee' => $totalDue,
                    'final_fee' => $totalDue,
                    'total_due' => $totalDue,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => max($remainingBalance, 0),
                    'status' => $enrollment->status,

                        // 🔹 បន្ថែមថ្ងៃខែសិក្សាសម្រាប់ឱ្យដឹងថ្ងៃត្រូវបង់ (Start/End Date)
                    'semester' => $semester,

                    // 💰 ការបង់ប្រាក់ចុងក្រោយបំផុត
                    'last_payment' => $lastPayment ? [
                        'id' => $lastPayment->id,
                        'amount_due' => $lastPayment->amount_due,
                        'amount_paid' => $lastPayment->amount_paid,
                        'balance' => $lastPayment->balance,
                        'payment_status' => $lastPayment->payment_status,
                        'payment_method' => $lastPayment->payment_method,
                        'payment_date' => $lastPayment->payment_date
                            ? \Carbon\Carbon::parse($lastPayment->payment_date)->format('Y-m-d')
                            : null,
                    ] : null,
                    'payment_history' => $payments->map(function ($p) {
                        return [
                            'id' => $p->id,
                            'amount_due' => $p->amount_due,
                            'amount_paid' => $p->amount_paid,
                            'balance' => $p->balance,
                            'payment_status' => $p->payment_status,
                            'payment_method' => $p->payment_method,
                            'payment_date' => $p->payment_date
                                ? \Carbon\Carbon::parse($p->payment_date)->format('Y-m-d')
                                : null,
                        ];
                    }),
                ]
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញព័ត៌មានវគ្គសិក្សា',
                'error' => $e->getMessage()
            ], 404);
        }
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

            return response()->json([
                'success' => true,
                'labels' => $data->pluck('label'),
                'totals' => $data->pluck('total'),
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Report filter error', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'បរាជ័យក្នុងការទាញយករបាយការណ៍ ❌',
            ], 500);
        }
    }

    public function createFinancialRegistration(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_year_id' => 'required',
            'major_degree_level_id' => 'required',
            'base_fee' => 'required|numeric',
            'scholarship_percentage' => 'nullable|numeric',
            'final_fee' => 'required|numeric',
            'discount_amount' => 'nullable|numeric',
            'year_level' => 'nullable|integer',
            'remarks' => 'nullable|string',
        ]);

        try {
            $reg = \App\Models\Educational\Student\StudentRegistration::create([
                'student_id' => $validated['student_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'major_degree_level_id' => $validated['major_degree_level_id'],
                'year_level' => $validated['year_level'] ?? 1,
                'total_fee' => $validated['base_fee'],
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'scholarship_percentage' => $validated['scholarship_percentage'] ?? 0,
                'final_fee' => $validated['final_fee'],
                'status' => 'pending',
                'remarks' => $validated['remarks'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $reg->id,
                    'status' => 'pending',
                    'balance' => $reg->final_fee,
                    'final_fee' => $reg->final_fee
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Financial Registration Error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function createFinancialPayment(Request $request)
    {
        $validated = $request->validate([
            'registration_id' => 'required|exists:student_registrations,id',
            'amount_paid' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'transaction_ref' => 'nullable|string',
            'remarks' => 'nullable|string',
            'receipt_image' => 'nullable|image|max:2048'
        ]);

        try {
            DB::beginTransaction();

            $reg = \App\Models\Educational\Student\StudentRegistration::findOrFail($validated['registration_id']);

            $receiptPath = null;
            if ($request->hasFile('receipt_image')) {
                $receiptPath = $request->file('receipt_image')->store('payments/receipts', 'public');
            }

            $payment = \App\Models\Educational\Student\StudentPayment::create([
                'student_id' => $reg->student_id,
                'student_registration_id' => $reg->id,
                'amount_due' => $reg->final_fee,
                'amount_paid' => $validated['amount_paid'],
                'payment_method' => $validated['payment_method'],
                'transaction_ref' => $validated['transaction_ref'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'receipt_image' => $receiptPath,
                'payment_status' => 'paid',
                'verify_status' => 'verified',
                'payment_date' => now(),
                'balance' => max(0, $reg->balance - $validated['amount_paid']), 
                'created_by' => auth()->id(),
            ]);

            // Recalculate everything for status update
            $totalPaid = $reg->payments()->sum('amount_paid');
            $currentBalance = $reg->final_fee - $totalPaid;

            $reg->update([
                'status' => $currentBalance <= 0 ? 'paid' : 'partially_paid'
            ]);

            DB::commit();
            return response()->json(['success' => true, 'message' => 'ការបង់ប្រាក់បានជោគជ័យ']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Financial Payment Error', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function lookupTuitionFee(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => 'required',
            'major_degree_level_id' => 'required',
            'year_level' => 'nullable|integer',
        ]);

        $fee = \App\Models\Educational\TuitionFee::where('academic_year_id', $validated['academic_year_id'])
            ->where('major_degree_level_id', $validated['major_degree_level_id'])
            ->when($request->year_level, function($q) use ($request) {
                return $q->where('year_level', $request->year_level);
            })
            ->where('is_active', true)
            ->first();

        return response()->json([
            'success' => true,
            'fee' => $fee ? $fee->fee_amount : 0
        ]);
    }

    public function viewRegistrations()
    {
        return Inertia::render('Educational/Student/RegistrationList');
    }

    public function getRegistrationsJson(Request $request)
    {
        $query = \App\Models\Educational\Student\StudentRegistration::with([
            'student.userInformation',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'payments',
            'enrollments.curriculum.studyShift',
            'enrollments.academicYear',
            'enrollments.semester'
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                  ->orWhereHas('userInformation', function($u) use ($search) {
                      $u->where('first_name', 'like', "%$search%")
                        ->orWhere('last_name', 'like', "%$search%");
                  });
            });
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        $paginated = $query->latest()->paginate($request->input('per_page', 10));

        $paginated->getCollection()->transform(function($reg) {
            $reg->balance = $reg->balance;
            $reg->major_name = $reg->majorDegreeLevel?->major?->name;
            return $reg;
        });

        return response()->json([
            'data' => $paginated->items(),
            'total' => $paginated->total(),
            'filters' => [
                'academic_years' => \App\Models\Educational\Calendar\AcademicYear::all(['id', 'name']),
                'major_degree_levels' => \App\Models\Educational\Structure\MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
            ]
        ]);
    }

    public function updateRegistration(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);

        try {
            $reg = \App\Models\Educational\Student\StudentRegistration::findOrFail($id);
            $reg->update($validated);
            return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function deleteRegistration($id)
    {
        try {
            $reg = \App\Models\Educational\Student\StudentRegistration::findOrFail($id);
            // Check if has payments? Maybe soft delete is enough.
            $reg->delete();
            return response()->json(['success' => true, 'message' => 'បានលុបទិន្នន័យជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updatePayment(Request $request, $id)
    {
        $validated = $request->validate([
            'payment_method' => 'nullable|string',
            'transaction_ref' => 'nullable|string',
            'remarks' => 'nullable|string',
            'verify_status' => 'nullable|string|in:pending,verified,rejected',
            'receipt_image' => 'nullable|image|max:2048'
        ]);

        try {
            $payment = \App\Models\Educational\Student\StudentPayment::findOrFail($id);
            
            $data = array_filter($validated, fn($v) => !is_null($v));
            
            if ($request->hasFile('receipt_image')) {
                $data['receipt_image'] = $request->file('receipt_image')->store('payments/receipts', 'public');
            }

            if (isset($data['verify_status'])) {
                $data['verified_by'] = auth()->id();
                $data['verified_at'] = now();
            }

            $payment->update($data);

            return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function enrollStudent(Request $request)
    {
        $validated = $request->validate([
            'registration_id' => 'required|exists:student_registrations,id',
            'curriculum_id' => 'required|exists:curriculums,id',
        ]);

        try {
            $reg = \App\Models\Educational\Student\StudentRegistration::findOrFail($validated['registration_id']);
            $cur = \App\Models\Educational\Curriculum\Curriculum::findOrFail($validated['curriculum_id']);

            // Using updateOrCreate ensures we don't have duplicate enrollment records for same student/class
            $enrollment = \App\Models\Educational\Student\StudentEnrollment::updateOrCreate(
                [
                    'student_id'    => $reg->student_id,
                    'curriculum_id' => $cur->id
                ],
                [
                    'student_registration_id' => $reg->id,
                    'academic_year_id'        => $reg->academic_year_id,
                    'semester_id'             => $cur->semester_id,
                    'status'                  => 'active',
                    // 'enrollment_date' => now(), // only if migrating/tracking date specifically
                ]
            );

            return response()->json(['success' => true, 'message' => 'បានបញ្ចូលសិស្សទៅក្នុងថ្នាក់ជោគជ័យ ✅']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function getAvailableClasses(Request $request)
    {
        $query = \App\Models\Educational\Curriculum\Curriculum::with(['studyShift', 'semester'])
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
            $regId = $request->registration_id;

            // If we have a specific registration, don't show curriculums the student is ALREADY enrolled in FOR THIS REGISTRATION
            // If No registration_id, we can show curriculums they aren't in yet.
            $query->whereDoesntHave('enrollments', function($q) use ($studentId, $regId) {
                $q->where('student_id', $studentId);
                if ($regId) {
                    $q->where('student_registration_id', $regId);
                }
            });
        }

        return response()->json($query->orderBy('year_level')->latest()->get());
    }


    public function removeEnrollment($id)
    {
        try {
            $enrollment = \App\Models\Educational\Student\StudentEnrollment::findOrFail($id);
            $enrollment->delete();
            return response()->json(['success' => true, 'message' => 'បានដកសិស្សចេញពីថ្នាក់ជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkEnrollStudents(Request $request)
    {
        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
            'curriculum_id' => 'required|exists:curriculums,id',
        ]);

        try {
            DB::beginTransaction();
            $cur = \App\Models\Educational\Curriculum\Curriculum::findOrFail($validated['curriculum_id']);
            $count = 0;
            $errors = [];

            foreach ($validated['student_ids'] as $studentId) {
                // Find most recent registration for this student that matches the curriculum's context
                // Or just the latest registration
                $reg = \App\Models\Educational\Student\StudentRegistration::where('student_id', $studentId)
                    ->latest()
                    ->first();

                if (!$reg) {
                    $errors[] = "Student ID $studentId has no financial registration.";
                    continue;
                }

                // Check if already enrolled in this curriculum
                $exists = \App\Models\Educational\Student\StudentEnrollment::where('student_id', $studentId)
                    ->where('curriculum_id', $cur->id)
                    ->exists();
                
                if ($exists) {
                    continue; 
                }

                \App\Models\Educational\Student\StudentEnrollment::create([
                    'student_id' => $studentId,
                    'student_registration_id' => $reg->id,
                    'academic_year_id' => $reg->academic_year_id,
                    'curriculum_id' => $cur->id,
                    'semester_id' => $cur->semester_id,
                    'enrollment_date' => now(),
                    'status' => 'active',
                    'created_by' => auth()->id(),
                ]);
                $count++;
            }

            DB::commit();
            return response()->json([
                'success' => true, 
                'message' => "បានបញ្ចូលសិស្ស $count នាក់ទៅក្នុងថ្នាក់ជោគជ័យ ✅",
                'errors' => $errors
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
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

            // 1. Lookup the fee
            $feeAmount = \App\Models\Educational\TuitionFee::where('academic_year_id', $validated['academic_year_id'])
                ->where('major_degree_level_id', $validated['major_degree_level_id'])
                ->when($request->year_level, function($q) use ($request) {
                    return $q->where('year_level', $request->year_level);
                })
                ->where('is_active', true)
                ->value('fee_amount') ?? 0;

            if ($feeAmount == 0) {
                return response()->json(['success' => false, 'message' => 'រកមិនឃើញតម្លៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សានេះទេ ❌'], 400);
            }

            $count = 0;
            foreach ($validated['student_ids'] as $studentId) {
                // Check if already registered for this year/major
                $exists = \App\Models\Educational\Student\StudentRegistration::where('student_id', $studentId)
                    ->where('academic_year_id', $validated['academic_year_id'])
                    ->where('major_degree_level_id', $validated['major_degree_level_id'])
                    ->exists();

                if ($exists) continue;

                \App\Models\Educational\Student\StudentRegistration::create([
                    'student_id' => $studentId,
                    'academic_year_id' => $validated['academic_year_id'],
                    'major_degree_level_id' => $validated['major_degree_level_id'],
                    'total_fee' => $feeAmount,
                    'discount_amount' => 0,
                    'final_fee' => $feeAmount,
                    'status' => 'pending',
                    'created_by' => auth()->id(),
                ]);
                $count++;
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "បានចុះឈ្មោះ (Financial) សិស្ស $count នាក់ជោគជ័យ ✅"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
