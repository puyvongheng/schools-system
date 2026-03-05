<?php
namespace App\Http\Controllers\Educational\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Auth, Log};
use App\Models\{User, UserInformation};
use App\Models\Educational\{ Student, Major, AcademicYear, StudyShift, StudentPayment,  StudentRegister};
use App\Services\Notification\{NotificationService, TelegramFluent};
use Carbon\Carbon; 
class StudentRegistrationController extends Controller
{

    public function index(Request $request)
    {
        try {
            $query = StudentRegister::select([
                'id',
                'student_id',
                'student_enrollment_id',
                'status',
            ])
            ->with([
                'student:id,code',
                'studentEnrollment.curriculum.majorDegreeLevel.major:id,name',
                'studentEnrollment.curriculum.academicYear:id,name',
                'studentEnrollment.curriculum.studyShift:id,name',
                'studentEnrollment.curriculum.generation:id,generations',
            ]);

            if ($request->filled('academic_year_id')) {
                $query->whereHas('studentEnrollment.curriculum', function ($q) use ($request) {
                    $q->where('academic_year_id', $request->academic_year_id);
                });
            }

            if ($request->filled('major_id')) {
                $query->whereHas('studentEnrollment.curriculum.majorDegreeLevel', function ($q) use ($request) {
                    $q->where('major_id', $request->major_id);
                });
            }

            if ($request->filled('shift_id')) {
                $query->whereHas('studentEnrollment.curriculum', function ($q) use ($request) {
                    $q->where('shift_id', $request->shift_id);
                });
            }

            if ($request->filled('generation_id')) {
                $query->whereHas('studentEnrollment.curriculum', function ($q) use ($request) {
                    $q->where('generation_id', $request->generation_id);
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $data = $query->latest()->get();

            $filters = [
                'academic_years' => AcademicYear::select('id', 'name')->orderBy('id', 'desc')->get(),
                'majors' => Major::select('id', 'name')->orderBy('name')->get(),
                'shifts' => StudyShift::select('id', 'name')->get(),
                'statuses' => ['registered', 'ongoing', 'completed', 'dropped', 'failed'],
            ];

            if ($request->get('group_by') === 'major') {
                $grouped = $data->groupBy(fn($item) => $item->studentEnrollment->curriculum->majorDegreeLevel->major->name ?? 'មិនមានជំនាញ');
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

            // 7. Transfer
            if (!empty($validated['transfer']['old_school_name_kh']) || !empty($validated['transfer']['new_school_name_kh'])) {
                $student->transfers()->create([
                    'old_school_name_kh' => $validated['transfer']['old_school_name_kh'],
                    'new_school_name_kh' => $validated['transfer']['new_school_name_kh'],
                    'status'             => 'transferred',
                    'transferred_at'     => now(),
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




    public function show($id)
    {

        try {
            $register = StudentRegister::with([
                'studentEnrollment.curriculum.semester',
                'studentEnrollment.curriculum.majorDegreeLevel.major',
            ])->findOrFail($id);

      
            // 🔹 ទាញប្រវត្តិបង់ប្រាក់ទាំងអស់សម្រាប់វគ្គនេះ
            $payments = StudentPayment::where('student_register_id', $register->id)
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
            $totalDue = $payments->max('amount_due') ?: ($register->studentEnrollment->curriculum->price ?? $register->tuition_fee);
            $remainingBalance = $totalDue - $totalPaid;

            // 📅 ទាញយកថ្ងៃខែពី Semester
            $semester = $register->studentEnrollment->curriculum->semester;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $register->id,
                    'student_id' => $register->student_id,
                    'tuition_fee' => $register->tuition_fee,
                    'final_fee' => $register->studentEnrollment->curriculum->price ?? $register->tuition_fee,
                    'total_due' => $totalDue,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => max($remainingBalance, 0),
                    'status' => $register->status,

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
            $query = StudentRegister::query();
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

    
}
