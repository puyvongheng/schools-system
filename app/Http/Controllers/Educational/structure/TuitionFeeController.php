<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\TuitionFee\TuitionFee;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class TuitionFeeController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.tuitionfees.view', only: ['index', 'show', 'pdf', 'checkClone']),
            new Middleware('permission:academic.tuitionfees.create', only: ['store', 'clone']),
            new Middleware('permission:academic.tuitionfees.edit', only: ['update']),
            new Middleware('permission:academic.tuitionfees.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);

        $query = TuitionFee::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'academicYear'])
            ->addSelect([
                'students_count' => \App\Models\Educational\Student\StudentRegistration::selectRaw('count(DISTINCT student_id)')
                    ->whereColumn('academic_year_id', 'tuition_fees.academic_year_id')
                    ->whereColumn('major_degree_level_id', 'tuition_fees.major_degree_level_id')
                    ->whereColumn('year_level', 'tuition_fees.year_level'),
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

        // Manually load curriculums to handle multi-column association correctly
        $mdlIds = $tuitionFees->pluck('major_degree_level_id')->unique();
        $ayIds = $tuitionFees->pluck('academic_year_id')->unique();
        $yLevels = $tuitionFees->pluck('year_level')->unique();

        $allCurriculums = Curriculum::with(['studyShift', 'semester'])
            ->whereIn('major_degree_level_id', $mdlIds)
            ->whereIn('academic_year_id', $ayIds)
            ->whereIn('year_level', $yLevels)
            ->get();

        $tuitionFees->getCollection()->each(function ($fee) use ($allCurriculums) {
            $matched = $allCurriculums->where('major_degree_level_id', $fee->major_degree_level_id)
                ->where('academic_year_id', $fee->academic_year_id)
                ->where('year_level', $fee->year_level);
            $fee->setRelation('curriculums', $matched->values());
        });

        // Load recent activity logs for this model
        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'tuition_fee')
                ->with('causer')
                ->latest()
                ->take(10)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,
                    // 👇 user info (causer)
                    'causer_id' => $a->causer_id,
                    'causer_type' => class_basename($a->causer_type),
                    'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                    'causer_avatar' => $a->causer?->userInformation?->avatar,

                    'subject_id' => $a->subject_id,
                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);
        }

        try {
            return Inertia::render('Educational/TuitionFee/Index', [
                'tuitionFees' => $tuitionFees,
                'majorDegreeLevels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
                'majors' => Major::orderBy('name')->get(),
                'degreeLevels' => DegreeLevel::orderBy('name')->get(),
                'academicYears' => AcademicYear::orderByDesc('name')->get(),
                'filters' => $request->all(['academic_year_id', 'major_id', 'degree_level_id', 'major_degree_level_id', 'year_level', 'sortField', 'sortOrder']),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading tuition fee index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    public function pdf(Request $request)
    {
        $query = TuitionFee::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'academicYear']);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->filled('year_level')) {
            $query->where('year_level', $request->year_level);
        }

        $tuitionFees = $query->orderBy('academic_year_id', 'desc')
            ->orderBy('major_degree_level_id')
            ->orderBy('year_level')
            ->get();

        $html = view('Educational.pdf.structure.tuition_fees', [
            'tuitionFees' => $tuitionFees,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍រចនាសម្ព័ន្ធតម្លៃសិក្សា');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('tuition_fees.pdf', 'I');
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

        try {
            $exists = TuitionFee::where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('year_level', $validated['year_level'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'តម្លៃសិក្សានេះមានរួចហើយសម្រាប់ឆ្នាំសិក្សា និងកម្រិតឆ្នាំនេះ ⚠️');
            }

            TuitionFee::create($validated);

            return redirect()->back()->with('success', 'បានបង្កើតតម្លៃសិក្សាថ្មីដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store tuition fee: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើតតម្លៃសិក្សា ❌');
        }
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

        try {
            $clonedCount = 0;
            foreach ($feesToClone as $fee) {
                $exists = TuitionFee::where('major_degree_level_id', $fee->major_degree_level_id)
                    ->where('academic_year_id', $request->to_academic_year_id)
                    ->where('year_level', $fee->year_level)
                    ->exists();

                if (! $exists) {
                    TuitionFee::create([
                        'major_degree_level_id' => $fee->major_degree_level_id,
                        'academic_year_id' => $request->to_academic_year_id,
                        'year_level' => $fee->year_level,
                        'fee_amount' => $fee->fee_amount,
                        'description' => "Cloned from year {$fee->academic_year_id}. ".$fee->description,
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
                    'count' => $clonedCount,
                ])
                ->log("Cloned {$clonedCount} tuition fee structures from one academic year to another.");

            return redirect()->back()->with('success', "បានចម្លងតម្លៃសិក្សាចំនួន {$clonedCount} ទៅឆ្នាំថ្មីដោយជោគជ័យ ✅");
        } catch (\Exception $e) {
            Log::error('Failed to clone tuition fees: '.$e->getMessage());

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការចម្លងទិន្នន័យ ❌');
        }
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

        try {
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

                if (! $found) {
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
                'total_count' => count($missing),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to check clone tuition fees: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'បរាជ័យក្នុងការត្រួតពិនិត្យទិន្នន័យ ❌'], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TuitionFee $tuitionFee)
    {
        try {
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
                    'is_enrolled' => (bool) $enrollment,
                    'enrollment_status' => $enrollment->status ?? 'pending',
                    'final_fee' => (float) $reg->final_fee,
                    'paid' => (float) $paid,
                    'balance' => (float) $balance,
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
                    'balance' => max(0, $totalExpected - $totalPaid),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error showing tuition fee details: '.$e->getMessage(), ['tuition_fee_id' => $tuitionFee->id]);

            return back()->with('error', 'មានបញ្ហាក្នុងការបង្ហាញទិន្នន័យ ❌');
        }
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

        try {
            $exists = TuitionFee::where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('year_level', $validated['year_level'])
                ->where('id', '!=', $tuitionFee->id)
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'តម្លៃសិក្សានេះមានរួចហើយសម្រាប់ឆ្នាំសិក្សា និងកម្រិតឆ្នាំនេះ ⚠️');
            }

            $tuitionFee->update($validated);

            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពតម្លៃសិក្សា ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update tuition fee: '.$e->getMessage(), ['tuition_fee_id' => $tuitionFee->id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TuitionFee $tuitionFee)
    {
        try {
            $tuitionFee->delete();

            return redirect()->back()->with('success', 'បានលុបតម្លៃសិក្សាដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete tuition fee: '.$e->getMessage(), ['tuition_fee_id' => $tuitionFee->id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុបតម្លៃសិក្សា ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:tuition_fees,id',
        ]);

        try {
            TuitionFee::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបតម្លៃសិក្សាដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete tuition fees: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបតម្លៃសិក្សា ❌');
        }
    }
}
