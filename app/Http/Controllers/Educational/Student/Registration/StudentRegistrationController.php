<?php
namespace App\Http\Controllers\Educational\Student\Registration;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Auth, Log};
use Inertia\Inertia;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Student\StudentRegistration;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Student\{Student, StudentPayment, StudentEnrollment};
use App\Models\Educational\TuitionFee\TuitionFee;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Payment\PaymentMethod;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Services\Notification\{NotificationService, TelegramFluent};
use App\Jobs\SendTelegramNotification;
use Carbon\Carbon;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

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
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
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

            // Scholarship & Transfer
            'scholarship.type' => 'nullable|in:none,partial,full',
            'scholarship.duration_years' => 'nullable|integer',
            'scholarship.academic_year' => 'nullable|string',
            'transfer.old_school_name_kh' => 'nullable|string',
            'transfer.new_school_name_kh' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();
            $user = User::create([
                'name' => $validated['first_name'] . ' ' . $validated['last_name'],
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
                'code' => 'STU-' . strtoupper(substr(uniqid(), -6)), // Consider using a better generator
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
                            'last_name' => $pData['last_name'],
                            'gender' => $meta['gender'],
                            'phone' => $pData['phone'] ?? null,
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
                    'type' => $validated['scholarship']['type'],
                    'duration_years' => $validated['scholarship']['duration_years'],
                    'academic_year' => $validated['scholarship']['academic_year'],
                    'is_active' => true,
                ]);
            }

            // 7. Enrollment (Register student into a curriculum if provided)
            if ($request->filled('curriculum_id')) {
                StudentEnrollment::enrollWithPayment([
                    'student_id' => $student->id,
                    'curriculum_id' => $request->curriculum_id,
                    'shift_id' => $request->shift_id,
                    'amount_due' => $request->final_fee ?? $request->amount_due ?? 0,
                    'amount_paid' => $request->amount_paid ?? 0,
                    'semester_id' => $request->semester_id,
                    'academic_year_id' => $request->academic_year_id,
                    'total_fee_to_pay' => $request->total_fee_to_pay ?? $request->amount_due ?? 0,
                    'discount' => $request->discount ?? 0,
                    'final_fee' => $request->final_fee ?? $request->amount_due ?? 0,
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
                'data' => $student // Optional: return basic data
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
        $reg = StudentRegistration::with([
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



    //  for  regisant no palyment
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
            'admin_fee' => 'nullable|numeric|min:0',
            'year_level' => 'integer|in:1,2,3,4',
            'remarks' => 'nullable|string',
            'is_custom_fee' => 'nullable|boolean',
        ]);

        try {
            // Check if student already registered for this year/major
            $exists = StudentRegistration::where('student_id', $validated['student_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('year_level', $validated['year_level'])
                ->first();

            if ($exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'សិស្សនេះបានចុះឈ្មោះសម្រាប់ឆ្នាំសិក្សា និងថ្នាក់នេះរួចហើយ ❌'
                ], 400);
            }
            // Check if there's any other registration for this major that is still PENDING
            $pending = StudentRegistration::where('student_id', $validated['student_id'])
                ->where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('status', 'pending')
                ->first();
            if ($pending) {
                return response()->json([
                    'success' => false,
                    'message' => 'សិស្សមានកិច្ចសន្យាចាស់ដែលមិនទាន់បានបង់ប្រាក់ (Pending)។ សូមបញ្ចប់កិច្ចសន្យានោះសិន ❌'
                ], 400);
            }
            // ១. ទាញយកទិន្នន័យចុងក្រោយដែលសិស្សម្នាក់នេះធ្លាប់ចុះឈ្មោះរៀន
            $latestReg = StudentRegistration::where('student_id', $validated['student_id'])
                ->where('major_degree_level_id', $validated['major_degree_level_id'])
                ->orderBy('year_level', 'desc')
                ->first();
            // ២. Logic ត្រួតពិនិត្យ
            if ($latestReg) {
                // បើធ្លាប់រៀនពីមុន ឆ្នាំថ្មីត្រូវតែធំជាងឆ្នាំចាស់ (ឧទាហរណ៍៖ រៀនចប់ឆ្នាំទី ១ អាចឡើងឆ្នាំ ២, ៣ ឬ ៤ បាន)
                if ($validated['year_level'] <= $latestReg->year_level) {
                    return response()->json([
                        'success' => false,
                        'message' => "កម្រិតឆ្នាំសិក្សាមិនត្រឹមត្រូវ។ អ្នកធ្លាប់បានចុះឈ្មោះក្នុង ឆ្នាំទី {$latestReg->year_level} រួចរាល់ហើយ ដូច្នេះត្រូវចុះឈ្មោះក្នុងឆ្នាំដែលខ្ពស់ជាងនេះ។ ❌"
                    ], 400);
                }
            }
            $remarks = $validated['remarks'] ?? null;
            if (isset($validated['admin_fee']) && $validated['admin_fee'] > 0) {
                $remarks = ($remarks ? $remarks . "\n" : "") . "បូករួមថ្លៃរដ្ឋបាលអាហារូបករណ៍: $" . number_format($validated['admin_fee'], 2);
            }


            // Verify with tuition-fees if not using custom fee
            $isCustomFee = $request->boolean('is_custom_fee');

            if (!$isCustomFee) {
                $dbFee = TuitionFee::where('academic_year_id', $validated['academic_year_id'])
                    ->where('major_degree_level_id', $validated['major_degree_level_id'])
                    ->where('year_level', $validated['year_level'] ?? 1)
                    ->where('is_active', true)
                    ->first();

                if (!$dbFee) {
                    return response()->json([
                        'success' => false,
                        'message' => 'មិនអាចរកឃើញតម្លៃសិក្សាសម្រាប់ឆ្នាំសិក្សា និងជំនាញនេះនៅក្នុងប្រព័ន្ធទេ ❌'
                    ], 400);
                }

                if (abs((float) $validated['base_fee'] - (float) $dbFee->fee_amount) > 0.01) {
                    return response()->json([
                        'success' => false,
                        'message' => 'តម្លៃសិក្សាគោលដែលបានបញ្ជូនមក ($' . number_format($validated['base_fee'], 2) . ') មិនត្រូវគ្នាជាមួយតម្លៃក្នុងប្រព័ន្ធ ($' . number_format($dbFee->fee_amount, 2) . ') ទេ ❌'
                    ], 400);
                }
            }



            $reg = StudentRegistration::create([
                'student_id' => $validated['student_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'major_degree_level_id' => $validated['major_degree_level_id'],
                'year_level' => $validated['year_level'] ?? 1,
                'total_fee' => $validated['base_fee'],
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'scholarship_percentage' => $validated['scholarship_percentage'] ?? 0,
                'final_fee' => $validated['final_fee'],
                'status' => 'pending',
                'remarks' => $remarks,
            ]);
            // Send Telegram Notification
            try {
                $reg->load(['student.userInformation.telegramChat', 'academicYear', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel']);
                $student = $reg->student;
                $studentName = $student?->userInformation?->full_name ?? 'Unknown Student';
                $majorName = $reg->majorDegreeLevel?->major?->name ?? 'Unknown Major';
                $degree = $reg->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';
                $academicYear = $reg->academicYear?->name ?? 'N/A';

                $scholarshipInfo = $reg->scholarship_percentage > 0
                    ? "អាហារូបករណ៍ " . number_format($reg->scholarship_percentage, 2) . "%"
                    : "គ្មានអាហារូបករណ៍";

                // 1. Send to Administrator
                SendTelegramNotification::dispatch(
                    TelegramFluent::make()
                        ->chat('7797068349')
                        ->title("📢 ការចុះឈ្មោះសិក្សាថ្មី (New Registration)")
                        ->message(
                            "👨‍🎓 និស្សិត: " . $studentName . "\n" .
                            "🆔 អត្តលេខ: " . ($student?->code ?? 'N/A') . "\n" .
                            "📅 ឆ្នាំសិក្សា: " . $academicYear . "\n" .
                            "📚 ជំនាញ: " . $majorName . " (" . $degree . ")\n" .
                            "🎓 ឆ្នាំទី: " . $reg->year_level . "\n" .
                            "🎁 ប្រភព: " . $scholarshipInfo . "\n" .
                            "------------------------------\n" .
                            "💰 តម្លៃសរុប: $" . number_format($reg->final_fee, 2) . "\n" .
                            "📝 សម្គាល់: " . ($reg->remarks ?? 'N/A')
                        )
                        ->footer('ប្រព័ន្ធគ្រប់គ្រងសាលារៀន')
                );

                // 2. Send to Student (if linked)
                if ($student?->userInformation?->telegramChat?->chat_id) {
                    SendTelegramNotification::dispatch(
                        TelegramFluent::make()
                            ->chat($student->userInformation->telegramChat->chat_id)
                            ->title("🎉 ការចុះឈ្មោះរបស់អ្នកទទួលបានជោគជ័យ")
                            ->message(
                                "ជម្រាបសួរ " . $studentName . ",\n\n" .
                                "ការចុះឈ្មោះសិក្សារបស់អ្នកសម្រាប់ឆ្នាំសិក្សា " . $academicYear . " ជំនាញ " . $majorName . " (ឆ្នាំទី " . $reg->year_level . ") ត្រូវបានរក្សាទុកក្នុងប្រព័ន្ធរួចរាល់ហើយ។\n\n" .
                                "💰 តម្លៃសិក្សាសរុប៖ $" . number_format($reg->final_fee, 2) . "\n" .
                                "🎁 ស្ថានភាពអាហារូបករណ៍៖ " . $scholarshipInfo . "\n\n" .
                                "សូមអរគុណ!"
                            )
                            ->footer('វិទ្យាស្ថានបច្ចេកវិទ្យាកម្ពុជា')
                    );
                }



            } catch (\Exception $e) {
                Log::error('Telegram Notification Error: ' . $e->getMessage());
            }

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
            'registration_id' => 'required_without_all:student_registration_id,student_enrollment_id|nullable|exists:student_registrations,id',
            'student_registration_id' => 'required_without_all:registration_id,student_enrollment_id|nullable|exists:student_registrations,id',
            'student_enrollment_id' => 'required_without_all:registration_id,student_registration_id|nullable|exists:student_enrollments,id',
            'amount_paid' => 'required|numeric|min:1',
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'transaction_ref' => 'nullable|string',
            'remarks' => 'nullable|string',
            'receipt_image' => 'nullable|image|max:2048'
        ]);
        try {
            DB::beginTransaction();
            $regId = $request->input('registration_id') ?? $request->input('student_registration_id');
            if (!$regId && $request->filled('student_enrollment_id')) {
                $enrollment = StudentEnrollment::findOrFail($request->student_enrollment_id);
                $regId = $enrollment->student_registration_id;
            }
            if (!$regId) {
                throw new \Exception('មិនមានព័ត៌មានការចុះឈ្មោះសម្រាប់បង់ប្រាក់នេះឡើយ (No registration found)');
            }
            $reg = StudentRegistration::findOrFail($regId);
            $receiptPath = null;
            if ($request->hasFile('receipt_image')) {
                $receiptPath = $request->file('receipt_image')->store('payments/receipts', 'public');
            }

            $balanceAfter = max(0, $reg->balance - $validated['amount_paid']);
            $remarks = $validated['remarks'];
            if (empty($remarks)) {
                $yearName = $reg->academicYear?->name ?? '-';
                if ($balanceAfter > 0) {
                    $remarks = "នៅសល់ត្រឹម៖ $" . number_format($balanceAfter, 2) . " ទៀត ទើបគ្រប់ថ្លៃសិក្សាឆ្នាំ " . $yearName;
                } else {
                    $remarks = "បានបង់ផ្ដាច់ថ្លៃសិក្សាសម្រាប់ឆ្នាំ " . $yearName . " រួចរាល់ ✅";
                }
            }

            $payment = StudentPayment::create([
                'student_id' => $reg->student_id,
                'student_registration_id' => $reg->id,
                'amount_due' => $reg->final_fee,
                'amount_paid' => $validated['amount_paid'],
                'payment_method_id' => $validated['payment_method_id'],
                'transaction_ref' => $validated['transaction_ref'] ?? null,
                'remarks' => $remarks,
                'receipt_image' => $receiptPath,
                'payment_status' => 'paid',
                'payment_date' => now(),
                'balance' => $balanceAfter,
                'created_by' => auth()->id(),
            ]);

            // Recalculate everything for status update
            $totalPaid = $reg->payments()->sum('amount_paid');
            $currentBalance = $reg->final_fee - $totalPaid;

            $reg->update([
                'status' => $currentBalance <= 0 ? 'paid' : 'partially_paid'
            ]);

            DB::commit();

            // Send Telegram Notification for Payment
            try {
                $reg->load(['student.userInformation.telegramChat', 'academicYear', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel']);
                $student = $reg->student;
                $studentName = $student?->userInformation?->full_name ?? 'Unknown Student';
                $majorName = $reg->majorDegreeLevel?->major?->name ?? 'Unknown Major';
                $degree = $reg->majorDegreeLevel?->degreeLevel?->name ?? 'N/A';
                $academicYear = $reg->academicYear?->name ?? 'N/A';
                $createdBy = auth()->user()?->userInformation?->full_name ?? auth()->user()?->name ?? 'System';

                $scholarshipInfo = $reg->scholarship_percentage > 0
                    ? "អាហារូបករណ៍ " . number_format($reg->scholarship_percentage, 2) . "%"
                    : "គ្មានអាហារូបករណ៍";

                $adminChatId = '7797068349';

                // 1. Send to Administrator
                SendTelegramNotification::dispatch(
                    TelegramFluent::make()
                        ->chat($adminChatId)
                        ->title("💰 ការបង់ប្រាក់សិក្សាថ្មី (New Payment)")
                        ->message(
                            "👨‍🎓 និស្សិត: " . $studentName . "\n" .
                            "🆔 អត្តលេខ: " . ($student?->code ?? 'N/A') . "\n" .
                            "📅 ឆ្នាំសិក្សា: " . $academicYear . "\n" .
                            "📚 ជំនាញ: " . $majorName . " (" . $degree . ")\n" .
                            "🎓 ឆ្នាំទី: " . $reg->year_level . "\n" .
                            "🎁 ប្រភព: " . $scholarshipInfo . "\n" .
                            "------------------------------\n" .
                            "💵 ចំនួនទឹកប្រាក់: $" . number_format($validated['amount_paid'], 2) . "\n" .
                            "💳 វិធីសាស្ត្រ: " . ($payment->paymentMethod->name ?? 'N/A') . "\n" .
                            "🔢 លេខយោង: " . ($validated['transaction_ref'] ?? 'N/A') . "\n" .
                            "📉 នៅសល់៖ $" . number_format($currentBalance, 2) . "\n" .
                            "------------------------------\n" .
                            "✅ ស្ថានភាព: " . ($payment->verify_status === 'verified' ? 'ជោគជ័យ' : 'កំពុងពិនិត្យ') . "\n" .
                            "⏰ កាលបរិច្ឆេទ: " . now()->format('d-M-Y H:i') . "\n" .
                            "👤 រៀបចំដោយ: " . $createdBy
                        )
                        ->footer('ប្រព័ន្ធគ្រប់គ្រងការបង់ប្រាក់')
                );


                // 2. Send to Student (if linked)
                if ($student?->userInformation?->telegramChat?->chat_id) {
                    SendTelegramNotification::dispatch(
                        TelegramFluent::make()
                            ->chat($student->userInformation->telegramChat->chat_id)
                            ->title("🎉 ការបង់ប្រាក់របស់អ្នកត្រូវបានទទួល")
                            ->message(
                                "ជម្រាបសួរ " . $studentName . ",\n\n" .
                                "យើងខ្ញុំបានទទួលការបង់ប្រាក់របស់អ្នកចំនួន $" . number_format($validated['amount_paid'], 2) . " សម្រាប់ឆ្នាំសិក្សា " . $academicYear . " (" . $majorName . ") រួចរាល់ហើយ។\n\n" .
                                "📉 សមតុល្យនៅសល់៖ $" . number_format($currentBalance, 2) . "\n" .
                                "✅ ស្ថានភាព៖ " . ($payment->verify_status === 'verified' ? 'ជោគជ័យ' : 'កំពុងពិនិត្យ') . "\n" .
                                "🔢 លេខយោង៖ " . ($validated['transaction_ref'] ?? 'N/A') . "\n\n" .
                                "សូមអរគុណ!"
                            )
                            ->footer('វិទ្យាស្ថានបច្ចេកវិទ្យាកម្ពុជា')
                    );
                }



            } catch (\Exception $e) {
                Log::error('Telegram Payment Notification Error: ' . $e->getMessage());
            }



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

        $fee = TuitionFee::where('academic_year_id', $validated['academic_year_id'])
            ->where('major_degree_level_id', $validated['major_degree_level_id'])
            ->when($request->year_level, function ($q) use ($request) {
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
        return Inertia::render('Educational/Student/components/RegistrationList');
    }

    public function getRegistrationsJson(Request $request)
    {
        $query = StudentRegistration::with([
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

        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        $paginated = $query->latest()->paginate($request->input('per_page', 10));

        $paginated->getCollection()->transform(function ($reg) {
            $reg->balance = $reg->balance;
            $reg->major_name = $reg->majorDegreeLevel?->major?->name;
            return $reg;
        });


        return response()->json([
            'data' => $paginated->items(),
            'total' => $paginated->total(),
            'filters' => [
                'academic_years' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name']),
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->sortBy('major.name')->values(),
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
            $reg = StudentRegistration::findOrFail($id);
            $reg->update($validated);
            return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function deleteRegistration($id)
    {
        try {
            $reg = StudentRegistration::findOrFail($id);

            // logic: If student have payment verified cannot delete
            $hasVerifiedPayment = $reg->payments()->where('verify_status', 'verified')->exists();
            if ($hasVerifiedPayment) {
                return response()->json([
                    'success' => false,
                    'message' => 'មិនអាចលុបបានទេ! សិស្សមានប្រវត្តិកាលបង់ប្រាក់ដែលបានបញ្ជាក់រួចហើយ (Verified Payment) ❌'
                ], 400);
            }

            // Delete associated enrollments (if any)
            $reg->enrollments()->delete();

            $reg->delete();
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
            $regId = $request->registration_id;

            // If we have a specific registration, don't show curriculums the student is ALREADY enrolled in FOR THIS REGISTRATION
            // If No registration_id, we can show curriculums they aren't in yet.
            $query->whereDoesntHave('enrollments', function ($q) use ($studentId, $regId) {
                $q->where('student_id', $studentId);
                if ($regId) {
                    $q->where('student_registration_id', $regId);
                }
            });
        }
        return response()->json($query->orderBy('year_level')->latest()->get());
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
            $cur = Curriculum::findOrFail($validated['curriculum_id']);
            $count = 0;
            $errors = [];

            foreach ($validated['student_ids'] as $studentId) {
                // Find most recent registration for this student that matches the curriculum's context
                // Or just the latest registration
                $reg = StudentRegistration::where('student_id', $studentId)
                    ->latest()
                    ->first();

                if (!$reg) {
                    $errors[] = "Student ID $studentId has no financial registration.";
                    continue;
                }

                // Check if already enrolled in this curriculum
                $exists = StudentEnrollment::where('student_id', $studentId)
                    ->where('curriculum_id', $cur->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                StudentEnrollment::create([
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
            $feeAmount = TuitionFee::where('academic_year_id', $validated['academic_year_id'])
                ->where('major_degree_level_id', $validated['major_degree_level_id'])
                ->when($request->year_level, function ($q) use ($request) {
                    return $q->where('year_level', $request->year_level);
                })
                ->where('is_active', true)
                ->value('fee_amount') ?? 0;

            if ($feeAmount == 0) {
                return response()->json(['success' => false, 'message' => 'រកមិនឃើញតម្លៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សានេះទេ ❌'], 400);
            }

            $count = 0;
            foreach ($validated['student_ids'] as $studentId) {
                // Check for year level progression (Sequential: 1 > 2 > 3 > 4)
                $latestReg = StudentRegistration::where('student_id', $studentId)
                    ->where('major_degree_level_id', $validated['major_degree_level_id'])
                    ->orderBy('year_level', 'desc')
                    ->first();

                $expectedYear = $latestReg ? $latestReg->year_level + 1 : 1;
                $requestedYear = $validated['year_level'] ?? 1;

                if ($requestedYear != $expectedYear) {
                    continue;
                }

                StudentRegistration::create([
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
    public function getRegistrationDependencies()
    {
        try {
            return response()->json([
                'academic_years' => AcademicYear::orderBy('name', 'desc')->get(['id', 'name']),
                'major_degree_levels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get()->sortBy(fn($m) => $m->major?->name)->values(),
                'payment_methods' => PaymentMethod::where('status', true)->get()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function registrationPdf($id)
    {
        $registration = StudentRegistration::with([
            'student.userInformation.birthAddress',
            'student.userInformation.currentAddress',
            'student.userInformation.mom',
            'student.userInformation.dad',
            'academicYear',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel'
        ])->findOrFail($id);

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
