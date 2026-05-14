<?php

namespace App\Http\Controllers\Educational\dms;

use App\Http\Controllers\Controller;
use App\Models\Educational\dms\{Dormitory,Room,Bed,StudentRoomAssignment,BillingRecord,CheckInOutLog,DmsAcademicYearFee};
use App\Models\Educational\Student\{Student, StudentPayment};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DormitoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.dms.view', only: ['dashboard', 'index', 'billing', 'logs', 'prices']),
            new Middleware('permission:academic.dms.create', only: ['store', 'addRoom', 'assignStudent', 'generateBill', 'storePrice']),
            new Middleware('permission:academic.dms.edit', only: ['update', 'updateRoom', 'checkoutStudent']),
            new Middleware('permission:academic.dms.delete', only: ['destroy', 'destroyRoom']),
        ];
    }
    public function dashboard(Request $request)
    {
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::orderBy('generations', 'desc')->get();
        $selectedAyId = $request->query('academic_year_id', \App\Models\Educational\Calendar\AcademicYear::currentYear()?->id);

        $totalDormitories = Dormitory::count();
        $totalRooms = Room::count();
        $totalBeds = Bed::count();
        
        $occupiedBeds = StudentRoomAssignment::where('academic_year_id', $selectedAyId)
            ->whereNull('check_out_at')
            ->count();
            
        $availableBeds = max(0, $totalBeds - $occupiedBeds);
        
        $recentLogs = CheckInOutLog::with(['student.userInformation', 'bed.room.dormitory'])
            ->where('academic_year_id', $selectedAyId)
            ->latest()
            ->take(6)
            ->get();
            
        $dormitoryStats = Dormitory::withCount(['rooms', 'beds'])->get();
        
        $totalRevenue = StudentPayment::whereNotNull('dms_student_room_assignment_id')
            ->sum('amount_paid');

        return Inertia::render('Educational/Dms/Dashboard', [
            'stats' => [
                'totalDormitories' => $totalDormitories,
                'totalRooms' => $totalRooms,
                'totalBeds' => $totalBeds,
                'occupiedBeds' => $occupiedBeds,
                'availableBeds' => $availableBeds,
                'totalRevenue' => $totalRevenue,
            ],
            'recentLogs' => $recentLogs,
            'dormitoryStats' => $dormitoryStats,
            'academicYears' => $academicYears,
            'selectedAyId' => (int) $selectedAyId,
        ]);
    }

    public function index(Request $request)
    {
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::orderBy('generations', 'desc')->get();
        $selectedAyId = $request->query('academic_year_id', \App\Models\Educational\Calendar\AcademicYear::currentYear()?->id);

        $dormitories = Dormitory::with(['rooms.beds' => function($query) use ($selectedAyId) {
            $query->with(['assignments' => function($q) use ($selectedAyId) {
                $q->where('academic_year_id', $selectedAyId)
                  ->whereNull('check_out_at')
                  ->with('student.userInformation');
            }]);
        }])->get();

        $students = Student::with('userInformation')->get();
        $currentFee = DmsAcademicYearFee::where('academic_year_id', $selectedAyId)->first();
        $paymentMethods = \App\Models\Payment\PaymentMethod::where('status', true)->get();

        return Inertia::render('Educational/Dms/Overview', [
            'dormitories' => $dormitories,
            'students' => $students,
            'academicYears' => $academicYears,
            'selectedAyId' => (int) $selectedAyId,
            'currentFee' => $currentFee,
            'paymentMethods' => $paymentMethods,
        ]);
    }

    public function billing()
    {
        $billingRecords = BillingRecord::with('room.dormitory')->latest()->take(100)->get();
        $dormitories = Dormitory::with('rooms')->get();

        return Inertia::render('Educational/Dms/Billing', [
            'billingRecords' => $billingRecords,
            'dormitories' => $dormitories,
        ]);
    }

    public function logs(Request $request)
    {
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::orderBy('generations', 'desc')->get();
        $selectedAyId = $request->query('academic_year_id', \App\Models\Educational\Calendar\AcademicYear::currentYear()?->id);

        $logs = CheckInOutLog::with(['student.userInformation', 'bed.room.dormitory'])
            ->when($selectedAyId, function($q) use ($selectedAyId) {
                $q->where('academic_year_id', $selectedAyId);
            })
            ->latest()->take(200)->get();

        return Inertia::render('Educational/Dms/Logs', [
            'logs' => $logs,
            'academicYears' => $academicYears,
            'selectedAyId' => (int) $selectedAyId,
        ]);
    }

    public function prices()
    {
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::orderBy('generations', 'desc')->get();
        $prices = DmsAcademicYearFee::with('academicYear')->get();

        return Inertia::render('Educational/Dms/Prices', [
            'academicYears' => $academicYears,
            'prices' => $prices,
        ]);
    }

    public function storePrice(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'amount' => 'required|numeric|min:0',
            'fee_name' => 'required|string|max:255',
        ]);

        DmsAcademicYearFee::updateOrCreate(
            ['academic_year_id' => $request->academic_year_id],
            ['amount' => $request->amount, 'fee_name' => $request->fee_name]
        );

        return back()->with('success', 'Price updated successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
        ]);

        Dormitory::create($request->all());

        return back()->with('success', 'Dormitory created successfully.');
    }

    public function update(Request $request, Dormitory $dormitory)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
        ]);

        $dormitory->update($request->all());

        return back()->with('success', 'Dormitory updated successfully.');
    }

    public function addRoom(Request $request, Dormitory $dormitory)
    {
        $request->validate([
            'room_number' => 'required|string',
            'capacity' => 'required|integer|min:1',
            'bed_type' => 'nullable|string|in:single,bunk',
        ]);

        $room = $dormitory->rooms()->create([
            'room_number' => $request->room_number,
            'capacity' => $request->capacity,
        ]);

        $bedType = $request->bed_type ?? 'single';

        // Automatically create beds based on capacity
        if ($bedType === 'bunk') {
            // For bunk beds, we create capacity/2 bunk pairs, or adjust if odd
            for ($i = 1; $i <= $request->capacity; $i++) {
                $room->beds()->create([
                    'bed_number' => "Bed " . $i,
                    'type' => 'bunk',
                    'position' => ($i % 2 === 1) ? 'bottom' : 'top',
                ]);
            }
        } else {
            for ($i = 1; $i <= $request->capacity; $i++) {
                $room->beds()->create([
                    'bed_number' => "Bed " . $i,
                    'type' => 'single',
                ]);
            }
        }

        return back()->with('success', 'Room and beds added successfully.');
    }

    public function updateRoom(Request $request, Room $room)
    {
        $request->validate([
            'room_number' => 'required|string',
            'capacity' => 'required|integer|min:1',
        ]);

        $oldCapacity = $room->capacity;
        $room->update([
            'room_number' => $request->room_number,
            'capacity' => $request->capacity,
        ]);

        // If capacity increased, add more beds
        if ($request->capacity > $oldCapacity) {
            for ($i = $oldCapacity + 1; $i <= $request->capacity; $i++) {
                $room->beds()->create([
                    'bed_number' => "Bed " . $i,
                ]);
            }
        }

        return back()->with('success', 'Room updated successfully.');
    }

    public function destroyRoom(Room $room)
    {
        // Check if any bed is occupied
        $occupied = $room->beds()->whereHas('currentAssignment', function($q) {
            $q->whereNull('check_out_at');
        })->exists();

        if ($occupied) {
            return back()->with('error', 'Cannot delete room with occupied beds.');
        }

        $room->delete();
        return back()->with('success', 'Room deleted successfully.');
    }

    public function assignStudent(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'bed_id' => 'required|exists:dms_beds,id',
            'payment_option' => 'nullable|string|in:now,later',
            'payment_method_id' => 'required_if:payment_option,now|nullable|exists:payment_methods,id',
        ]);

        $ay = \App\Models\Educational\Calendar\AcademicYear::currentYear();
        $adminFee = DmsAcademicYearFee::where('academic_year_id', $ay?->id)->first()?->amount ?? 10.00;

        DB::transaction(function () use ($request, $ay, $adminFee) {
            // Check if bed is already occupied
            $exists = StudentRoomAssignment::where('bed_id', $request->bed_id)
                ->whereNull('check_out_at')
                ->exists();

            if ($exists) {
                throw new \Exception('This bed is already occupied.');
            }

            $assignment = StudentRoomAssignment::create([
                'student_id' => $request->student_id,
                'bed_id' => $request->bed_id,
                'academic_year_id' => $ay?->id,
                'admin_fee' => $adminFee,
                'assigned_at' => now(),
            ]);

            // Create Log
            CheckInOutLog::create([
                'student_id' => $request->student_id,
                'bed_id' => $request->bed_id,
                'academic_year_id' => $ay?->id,
                'check_in' => now(),
            ]);

            // Handle Payment if "Pay Now"
            if ($request->payment_option === 'now') {
                StudentPayment::create([
                    'student_id' => $request->student_id,
                    'dms_student_room_assignment_id' => $assignment->id,
                    'amount_due' => $adminFee,
                    'amount_paid' => $adminFee,
                    'balance' => 0,
                    'payment_status' => 'paid',
                    'payment_method_id' => $request->payment_method_id,
                    'payment_date' => now(),
                    'created_by' => auth()->id(),
                    'verify_status' => 'verified',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                    'description' => "Dormitory Administration Fee - " . ($ay?->name ?? ''),
                    'transaction_ref' => 'DMS-' . strtoupper(uniqid()),
                ]);
            }
        });

        return back()->with('success', 'Student assigned and payment processed.');
    }

    public function checkoutStudent(Request $request, StudentRoomAssignment $assignment)
    {
        DB::transaction(function () use ($assignment) {
            $assignment->update([
                'check_out_at' => now(),
            ]);

            // Update Log
            CheckInOutLog::where('student_id', $assignment->student_id)
                ->where('bed_id', $assignment->bed_id)
                ->whereNull('check_out')
                ->latest()
                ->first()
                ?->update(['check_out' => now()]);
        });

        return back()->with('success', 'Student checked out successfully.');
    }

    public function generateBill(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:dms_rooms,id',
            'total_amount' => 'required|numeric|min:0',
        ]);

        BillingRecord::create([
            'room_id' => $request->room_id,
            'total_amount' => $request->total_amount,
            'generated_at' => now(),
        ]);

        return back()->with('success', 'Bill generated successfully.');
    }

    public function destroy(Dormitory $dormitory)
    {
        $dormitory->delete();
        return back()->with('success', 'Dormitory deleted.');
    }
}
