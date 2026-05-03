<?php

namespace App\Http\Controllers\Dms;

use App\Http\Controllers\Controller;
use App\Models\Dms\{Dormitory,Room,Bed,StudentRoomAssignment,Utility,BillingRecord,CheckInOutLog};
use App\Models\Educational\Student\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class DormitoryController extends Controller
{
    public function index()
    {
        $dormitories = Dormitory::with(['rooms.beds.currentAssignment.student.userInformation'])->get();
        $students = Student::with('userInformation')->get();

        return Inertia::render('Dms/Overview', [
            'dormitories' => $dormitories,
            'students' => $students,
        ]);
    }

    public function billing()
    {
        $utilities = Utility::all();
        $billingRecords = BillingRecord::with('room.dormitory')->latest()->take(100)->get();
        $dormitories = Dormitory::with('rooms')->get();

        return Inertia::render('Dms/Billing', [
            'utilities' => $utilities,
            'billingRecords' => $billingRecords,
            'dormitories' => $dormitories,
        ]);
    }

    public function logs()
    {
        $logs = CheckInOutLog::with(['student.userInformation', 'bed.room.dormitory'])->latest()->take(200)->get();

        return Inertia::render('Dms/Logs', [
            'logs' => $logs,
        ]);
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

    public function addRoom(Request $request, Dormitory $dormitory)
    {
        $request->validate([
            'room_number' => 'required|string',
            'capacity' => 'required|integer|min:1',
        ]);

        $room = $dormitory->rooms()->create([
            'room_number' => $request->room_number,
            'capacity' => $request->capacity,
        ]);

        // Automatically create beds based on capacity
        for ($i = 1; $i <= $request->capacity; $i++) {
            $room->beds()->create([
                'bed_number' => "Bed " . $i,
            ]);
        }

        return back()->with('success', 'Room and beds added successfully.');
    }

    public function assignStudent(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'bed_id' => 'required|exists:dms_beds,id',
        ]);

        DB::transaction(function () use ($request) {
            // Check if bed is already occupied
            $exists = StudentRoomAssignment::where('bed_id', $request->bed_id)
                ->whereNull('check_out_at')
                ->exists();

            if ($exists) {
                throw new \Exception('This bed is already occupied.');
            }

            StudentRoomAssignment::create([
                'student_id' => $request->student_id,
                'bed_id' => $request->bed_id,
                'assigned_at' => now(),
            ]);

            // Create Log
            CheckInOutLog::create([
                'student_id' => $request->student_id,
                'bed_id' => $request->bed_id,
                'check_in' => now(),
            ]);
        });

        return back()->with('success', 'Student assigned to bed.');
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

    // Utility & Billing Methods
    public function updateUtility(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'rate_per_unit' => 'required|numeric|min:0',
        ]);

        Utility::updateOrCreate(
            ['name' => $request->name],
            ['rate_per_unit' => $request->rate_per_unit]
        );

        return back()->with('success', 'Utility rate updated.');
    }

    public function generateBill(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:dms_rooms,id',
            'month_year' => 'required|string', // YYYY-MM
            'electricity_units' => 'required|numeric|min:0',
            'water_units' => 'required|numeric|min:0',
        ]);

        $eRate = Utility::where('name', 'Electricity')->first()?->rate_per_unit ?? 0;
        $wRate = Utility::where('name', 'Water')->first()?->rate_per_unit ?? 0;

        $total = ($request->electricity_units * $eRate) + ($request->water_units * $wRate);

        BillingRecord::create([
            'room_id' => $request->room_id,
            'month_year' => $request->month_year,
            'electricity_units' => $request->electricity_units,
            'water_units' => $request->water_units,
            'total_amount' => $total,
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
