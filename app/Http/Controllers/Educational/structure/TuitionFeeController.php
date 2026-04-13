<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\TuitionFee;
use App\Models\Educational\Structure\{Major, DegreeLevel};
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Curriculum;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Student\StudentScholarship;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TuitionFeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TuitionFee::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'academicYear'])
            ->addSelect(['students_count' => \App\Models\Educational\Student\StudentRegistration::selectRaw('count(DISTINCT student_id)')
                ->whereColumn('academic_year_id', 'tuition_fees.academic_year_id')
                ->whereColumn('major_degree_level_id', 'tuition_fees.major_degree_level_id')
                ->whereColumn('year_level', 'tuition_fees.year_level')
            ]);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        if ($request->filled('major_id')) {
            $query->whereHas('majorDegreeLevel', function ($q) use ($request) {
                $q->where('major_id', $request->major_id);
            });
        }

        if ($request->filled('degree_level_id')) {
            $query->whereHas('majorDegreeLevel', function ($q) use ($request) {
                $q->where('degree_level_id', $request->degree_level_id);
            });
        }

        if ($request->filled('year_level')) {
            $query->where('year_level', $request->year_level);
        }

        $sortField = $request->input('sortField');
        $sortOrder = $request->input('sortOrder') === 'ascend' ? 'asc' : 'desc';

        if ($sortField) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('academic_year_id', 'desc')
                ->orderBy('major_degree_level_id')
                ->orderBy('year_level');
        }

        $tuitionFees = $query->paginate(10)
            ->withQueryString();

        // Load recent activity logs for this model
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'tuition_fee')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id' => $a->subject_id,
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/TuitionFee/Index', [
            'tuitionFees' => $tuitionFees,
            'majorDegreeLevels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
            'majors' => Major::orderBy('name')->get(),
            'degreeLevels' => DegreeLevel::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
            'filters' => $request->all(['academic_year_id', 'major_id', 'degree_level_id', 'major_degree_level_id', 'year_level', 'sortField', 'sortOrder']),
            'activities' => $activities,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'year_level' => 'required|integer|min:1',
            'fee_amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        TuitionFee::create($validated);

        return redirect()->back()->with('success', 'បានបង្កើតតម្លៃសិក្សាថ្មីដោយជោគជ័យ ✅');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function clone(Request $request)
    {
        $request->validate([
            'from_academic_year_id' => 'required|exists:academic_years,id',
            'to_academic_year_id' => 'required|exists:academic_years,id|different:from_academic_year_id',
        ]);

        $feesToClone = TuitionFee::where('academic_year_id', $request->from_academic_year_id)->get();

        if ($feesToClone->isEmpty()) {
            return redirect()->back()->with('error', 'មិនមានទិន្នន័យពីឆ្នាំសិក្សាចាស់សម្រាប់ចម្លងទេ ❌');
        }

        $clonedCount = 0;
        foreach ($feesToClone as $fee) {
            $exists = TuitionFee::where('major_degree_level_id', $fee->major_degree_level_id)
                ->where('academic_year_id', $request->to_academic_year_id)
                ->where('year_level', $fee->year_level)
                ->exists();

            if (!$exists) {
                TuitionFee::create([
                    'major_degree_level_id' => $fee->major_degree_level_id,
                    'academic_year_id' => $request->to_academic_year_id,
                    'year_level' => $fee->year_level,
                    'fee_amount' => $fee->fee_amount,
                    'description' => "Cloned from year {$fee->academic_year_id}. " . $fee->description,
                    'is_active' => $fee->is_active,
                ]);
                $clonedCount++;
            }
        }

        if ($clonedCount == 0) {
            return redirect()->back()->with('warning', 'ទិន្នន័យមានស្រាប់ទាំងអស់នៅក្នុងឆ្នាំថ្មី មិនមានអ្វីត្រូវបានចម្លងបន្ថែមទេ ⚠️');
        }

        activity('tuition_fee')
            ->causedBy(auth()->user())
            ->withProperties([
                'from_year' => AcademicYear::find($request->from_academic_year_id)?->name,
                'to_year' => AcademicYear::find($request->to_academic_year_id)?->name,
                'count' => $clonedCount
            ])
            ->log("Cloned {$clonedCount} tuition fee structures from one academic year to another.");

        return redirect()->back()->with('success', "បានចម្លងតម្លៃសិក្សាចំនួន {$clonedCount} ទៅឆ្នាំថ្មីដោយជោគជ័យ ✅");
    }

    /**
     * Check what items will be cloned (Preview)
     */
    public function checkClone(Request $request)
    {
        $request->validate([
            'from_academic_year_id' => 'required|exists:academic_years,id',
            'to_academic_year_id' => 'required|exists:academic_years,id|different:from_academic_year_id',
        ]);

        $fromFees = TuitionFee::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel'])
            ->where('academic_year_id', $request->from_academic_year_id)
            ->get();

        $toFees = TuitionFee::where('academic_year_id', $request->to_academic_year_id)
            ->get();

        $missing = [];

        foreach ($fromFees as $from) {
            $found = $toFees->contains(function ($to) use ($from) {
                return $to->major_degree_level_id == $from->major_degree_level_id
                    && $to->year_level == $from->year_level;
            });

            if (!$found) {
                $missing[] = [
                    'id' => $from->id,
                    'major_name' => $from->majorDegreeLevel->major->name,
                    'degree_level_name' => $from->majorDegreeLevel->degreeLevel->name,
                    'year_level' => $from->year_level,
                    'fee_amount' => $from->fee_amount,
                ];
            }
        }

        return response()->json([
            'missing' => $missing,
            'total_count' => count($missing)
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(TuitionFee $tuitionFee)
    {
        $tuitionFee->load(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'academicYear']);

        $curriculums = Curriculum::with([
            'studyShift',
            'semester',
            'generation',
        ])
            ->where('major_degree_level_id', $tuitionFee->major_degree_level_id)
            ->where('academic_year_id', $tuitionFee->academic_year_id)
            ->where('year_level', $tuitionFee->year_level)
            ->get();

        // Fetch all student registrations for this tuition fee structure
        $registrations = \App\Models\Educational\Student\StudentRegistration::with(['student.userInformation', 'student.enrollments'])
            ->where('academic_year_id', $tuitionFee->academic_year_id)
            ->where('major_degree_level_id', $tuitionFee->major_degree_level_id)
            ->where('year_level', $tuitionFee->year_level)
            ->with(['payments'])
            ->get();

        $students = $registrations->map(function ($reg) use ($tuitionFee) {
            $student = $reg->student;
            $userInfo = $student?->userInformation;

            // Check if student has active scholarship
            $hasScholarship = StudentScholarship::where('student_id', $student->id)
                ->where('status', 'active')
                ->exists();

            // Check if student is already enrolled in ANY curriculum for this year level/semester
            $enrollment = $student->enrollments
                ->where('academic_year_id', $tuitionFee->academic_year_id)
                ->first();

            // Calculate financial details for this specific registration
            $paid = $reg->payments->where('verify_status', 'verified')->sum('amount_paid');
            $balance = max(0, $reg->final_fee - $paid);

            return [
                'id' => $student->id ?? null,
                'name_kh' => $userInfo?->full_name_kh ?? 'N/A',
                'name_en' => $userInfo?->full_latin_name ?? 'N/A',
                'first_name' => $userInfo?->first_name ?? 'N/A',
                'last_name' => $userInfo?->last_name ?? 'N/A',
                'code' => $student->code ?? 'N/A',
                'gender' => $userInfo?->gender ?? 'N/A',
                'phone' => $userInfo?->phone ?? 'N/A',
                'dob' => $userInfo?->dob ?? null,
                'has_scholarship' => $hasScholarship,
                'is_enrolled' => !!$enrollment,
                'enrollment_status' => $enrollment->status ?? 'pending',
                'final_fee' => (float)$reg->final_fee,
                'paid' => (float)$paid,
                'balance' => (float)$balance,
                'registration_id' => $reg->id,
            ];
        });

        $totalExpected = $students->sum('final_fee');
        $totalPaid = $students->sum('paid');

        return Inertia::render('Educational/TuitionFee/Show', [
            'tuitionFee' => $tuitionFee,
            'curriculums' => $curriculums,
            'students' => $students,
            'totalStudents' => $students->count(),
            'scholarshipCount' => $students->where('has_scholarship', true)->count(),
            'totalFinancials' => [
                'expected' => $totalExpected,
                'paid' => $totalPaid,
                'balance' => max(0, $totalExpected - $totalPaid)
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TuitionFee $tuitionFee)
    {
        $validated = $request->validate([
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'year_level' => 'required|integer|min:1',
            'fee_amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $tuitionFee->update($validated);

        return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពតម្លៃសិក្សា ✅');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TuitionFee $tuitionFee)
    {
        $tuitionFee->delete();

        return redirect()->back()->with('success', 'បានលុបតម្លៃសិក្សាដោយជោគជ័យ ✅');
    }
}
