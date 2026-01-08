<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use App\Models\User;
use App\Models\UserInformation;
use App\Models\Educational\Student;
use App\Models\Educational\StudentTransfer;
use App\Models\Educational\StudentScholarship;
use App\Models\Address;
use App\Models\Educational\StudentParent;
use App\Models\Educational\StudentPayment;
use App\Models\Educational\StudentRegister;
use Illuminate\Support\Facades\Log; // ✅ add Log
use Carbon\Carbon; // ✅ Add this
use Illuminate\Support\Facades\Auth;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Major;
use App\Models\Educational\Generation;
use App\Models\Educational\StudyShift;


use App\Services\Notification\NotificationService;
use App\Services\Notification\TelegramService;
use App\Services\Notification\EmailService;
use App\Services\Notification\TelegramFluent;

class StudentRegistrationController extends Controller
{



    public function index(Request $request)
    {
        try {
         

            $query = StudentRegister::select([
                'id',
                'student_id',
                'student_enrollment_id',
                'major_pricing_id',
                'status',
            ])
            ->with([
                'student:id,code', 
         
            ]);



            // 🔍 Filters
            if ($request->filled('academic_year_id')) {
                $query->whereHas('studentEnrollment', function ($q) use ($request) {
                    $q->where('academic_year_id', $request->academic_year_id);
                });
            }
            


            if ($request->filled('major_id')) {
                $query->whereHas('studentEnrollment', function ($q) use ($request) {
                    $q->where('major_id', $request->major_id);
                });
            }


            if ($request->filled('shift_id')) {
                $query->whereHas('studentEnrollment', function ($q) use ($request) {
                    $q->where('shift_id', $request->shift_id);
                });
            }

            if ($request->filled('generation_id')) {
                $query->whereHas('studentEnrollment', function ($q) use ($request) {
                    $q->where('generation_id', $request->generation_id);
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $data = $query->latest()->get();


            // 🧩 Filters Dropdown Data
            $filters = [
                'academic_years' => AcademicYear::select('id', 'name')->orderBy('id', 'desc')->get(),
                'majors' => Major::select('id', 'name')->orderBy('name')->get(),
                'shifts' => StudyShift::select('id', 'name_kh')->get(),
                'statuses' => ['registered', 'ongoing', 'completed', 'dropped', 'failed'],
            ];


            // 🧮 Optional: Grouped by major
            if ($request->get('group_by') === 'major') {
                $grouped = $data->groupBy(fn($item) => $item->studentEnrollment->major->name ?? 'មិនមានជំនាញ');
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
        Log::info('📥 Incoming Student Register Request', [
            'data' => $request->except(['avatar', 'password']) // Don't log passwords or binary files
        ]);

        // 🔍 Validation rules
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
            'school_id'        => 'required|integer|exists:schools,id', // Added School ID validation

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

            // 1. Create User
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
                'school_id'           => $validated['school_id'],
                'student_type'        => $validated['student_type'],
                'academic_year_id'    => $latestAcademicYear?->id,
                'verification_status' => $validated['verification_status'] ?? 'pending',
                'status'              => $validated['status'] ?? 'active',
            ]);

            // 5. Parents (Refactored Loop)
            $parentsData = [
                'mom' => ['gender' => 'female'],
                'dad' => ['gender' => 'male']
            ];

            foreach ($parentsData as $key => $meta) {
                if (!empty($validated['parents'][$key]['first_name'])) {
                    $pData = $validated['parents'][$key];

                    $pInfo = UserInformation::create([
                        'first_name' => $pData['first_name'],
                        'last_name'  => $pData['last_name'],
                        'gender'     => $meta['gender'],
                        'phone'      => $pData['phone'] ?? null,
                    ]);

                    $student->parents()->create([
                        'code'                => strtoupper($key) . '-' . strtoupper(substr(uniqid(), -5)),
                        'type'                => $key,
                        'user_information_id' => $pInfo->id,
                        'user_id'             => $user->id, // Linking parent to student's user account? Verify if this is intended. Usually parents have their own users or null.
                    ]);
                }
            }

            // 6. Scholarship
            if (!empty($validated['scholarship']['type']) && $validated['scholarship']['type'] !== 'none') {
                $student->scholarships()->create([
                    'school_id'       => $student->school_id,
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

            // IMPORTANT: Pass $userInfo and $latestAcademicYear into 'use'
            register_shutdown_function(function () use ($validated, $student, $userInfo, $latestAcademicYear) {
                try {
                    $schoolName = $latestAcademicYear->school->name_kh ?? 'មិនមាន';
                    $avatarUrl  = $userInfo->avatar_url ?? "https://png.pngtree.com/png-vector/20231019/ourmid/pngtree-user-profile-avatar-png-image_10211467.png";

                    // 1. Telegram
                    TelegramFluent::make()
                        ->chat("7797068349")
                        ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                        ->subtitle("ស្ថានភាព៖ បានបញ្ចប់ដោយជោគជ័យ")
                        ->nav(["Dashboard", "Students", "Registration"])
                        ->message(
                            "<b>🎉 ការចុះឈ្មោះសិស្សថ្មីបានបញ្ចប់!</b>\n\n" .
                                "<b>👤 ឈ្មោះសិស្ស៖</b> {$validated['last_name']} {$validated['first_name']}\n" .
                                "<b>🆔 លេខកូដសិស្ស៖</b> {$student->code}\n" .
                                "<b>🎯 ប្រភេទសិស្ស៖</b> " . ucfirst($validated['student_type']) . "\n\n" .
                                "<b>📅 ថ្ងៃចុះឈ្មោះ៖</b> " . now()->format('Y-m-d H:i') . "\n" .
                                "<b>🏫 សាលាដែលបានជ្រើស៖</b> {$schoolName}\n\n" .
                                "📌 <i>សូមពិនិត្យព័ត៌មានបន្ថែមនៅក្នុងប្រព័ន្ធ។</i>"
                        )
                        ->photo($avatarUrl, "🎭 រូបសិស្ស")
                        ->buttons([
                            ['text' => '👁 មើលព័ត៌មានសិស្ស', 'url' => config('app.url') . "/students/{$student->id}"],
                            ['text' => '➕ បន្ថែមវគ្គសិក្សា', 'url' => config('app.url') . "/enrollments/create?student_id={$student->id}"]
                        ])
                        ->footer("✔️ ផ្ញើដោយប្រព័ន្ធ Student Management System")
                        ->send();

                    // 2. System Notification (Database)
                    NotificationService::toAdmins()
                        ->title("🎓 ចុះឈ្មោះសិស្សថ្មី")
                        ->subtitle("ព័ត៌មានសិស្សថ្មីត្រូវបានបញ្ចូលក្នុងប្រព័ន្ធ")
                        ->icon("🟦")
                        ->tags(["student", "registration", "system"])
                        ->category("student_registration")
                        ->priority(2)
                        ->meta([
                            "student_code" => $student->code,
                            "student_name" => $validated['last_name'] . " " . $validated['first_name'],
                            "registered_at" => now()->format("Y-m-d H:i"),
                        ])
                        ->message("👤 {$validated['last_name']} {$validated['first_name']} ({$student->code}) បានចុះឈ្មោះ។")
                        ->url("/studentspage/{$student->id}")
                        ->actions([
                            ["label" => "👁 មើលសិស្ស", "action" => "open_url", "type" => "primary"],
                        ])
                        ->success("ការចុះឈ្មោះត្រូវបានបញ្ចប់ដោយជោគជ័យ")
                        ->send();
                } catch (\Exception $ex) {
                    Log::error("❌ Notification send failed after response", [
                        "error" => $ex->getMessage()
                    ]);
                }
            });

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
                'student',
                'studentEnrollment',
                'majorPricing',
                'subject'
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

            // 🔹 ការបង់ប្រាក់ចុងក្រោយបំផុត
            $lastPayment = $payments->first();

            // 🔹 គណនាចំនួនសរុប
            $totalPaid = $payments->sum('amount_paid');
            $totalDue = $payments->max('amount_due') ?: ($register->majorPricing->final_fee ?? $register->tuition_fee);
            $remainingBalance = $totalDue - $totalPaid;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $register->id,
                    'student_id' => $register->student_id,
                    'student_name' => $register->student
                        ? $register->student->first_name . ' ' . $register->student->last_name
                        : null,
                    'subject' => $register->subject->subject_name ?? 'មិនមាន',
                    'tuition_fee' => $register->tuition_fee,
                    'final_fee' => $register->majorPricing->final_fee ?? $register->tuition_fee,
                    'total_due' => $totalDue,
                    'total_paid' => $totalPaid,
                    'remaining_balance' => max($remainingBalance, 0),
                    'status' => $register->status,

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

                    // 📜 ប្រវត្តិបង់ប្រាក់ទាំងអស់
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
            \Log::error('StudentRegister show error: ' . $e->getMessage());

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

            // ✅ Filter by date range (from - to)
            if ($request->filled('from') && $request->filled('to')) {
                $query->whereBetween('created_at', [$request->from, $request->to]);
            }

            // ✅ Group by filter type
            $groupType = $request->input('group', 'month'); // default month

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
