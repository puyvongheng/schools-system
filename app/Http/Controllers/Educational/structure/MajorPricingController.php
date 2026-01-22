<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


use App\Models\Educational\{MajorPricing, StudyShift};
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\AcademicYear;
use Inertia\Inertia;


class MajorPricingController extends Controller
{
    

    public function filter(Request $request)
    {
        $query = MajorPricing::with([
            'academicYear',
            'majorDegreeLevel.major.department.faculty',
            'majorDegreeLevel.degreeLevel'
        ])->where('is_active', true);

        if ($request->filled('faculty_id')) {
            $query->whereHas('majorDegreeLevel.major.department.faculty', function ($q) use ($request) {
                $q->where('id', $request->faculty_id);
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('majorDegreeLevel.major.department', function ($q) use ($request) {
                $q->where('id', $request->department_id);
            });
        }

        if ($request->filled('degree_level_id')) {
            $query->whereHas('majorDegreeLevel.degreeLevel', function ($q) use ($request) {
                $q->where('id', $request->degree_level_id);
            });
        }

        if ($request->filled('student_type')) {
            $query->where('student_type', $request->student_type);
        }

        $data = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'ទាញយកតម្លៃសិក្សាបានជោគជ័យ ✅',
            'data' => $data
        ]);
    }





    public function index(Request $request)
    {
        $academicYears = AcademicYear::all();
        $majorDegreeLevels = MajorDegreeLevel::with([
            'major.department.faculty',
            'degreeLevel'
        ])->get();

        $query = MajorPricing::with([
            'majorDegreeLevel.major.department.faculty',
            'academicYear',
            'majorDegreeLevel.degreeLevel',
        ]);

        // 🔍 Filter
        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = [
                'id',
                'academic_year_id',
                'tuition_fee',
                'effective_date',
                'expiry_date',
                'is_active',
            ];

            $field = in_array($request->sort_field, $allowedSorts)  ? $request->sort_field : 'id';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'desc');
        }

        // 📄 Pagination (NO latest())
        $pricings = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/MajorPricingList', [
            'pricings' => $pricings,
            'academicYears' => $academicYears,
            'majorDegreeLevels' => $majorDegreeLevels,
            'filters' => $request->only([
                'academic_year_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }



    public function latestActive(Request $request)
    {
        try {



            // ✅ Find the most recent academic year
            $latestAcademicYear = AcademicYear::where('status', true)
                ->orderByDesc('id')
                ->first();


            if (!$latestAcademicYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'រកមិនឃើញឆ្នាំសិក្សា ❌'
                ], 404);
            }



            // 🧮 Build query
            $pricings = MajorPricing::with(['academicYear', 'majorDegreeLevel'])
                ->where('academic_year_id', $latestAcademicYear->id)

                ->currentlyEffective() ->orderByDesc('id') ->get();
            $shifts = StudyShift::select('id', 'name_kh')->get();



            return response()->json([
                'success' => true,
                'message' => 'ទាញយកតម្លៃសិក្សាថ្មីបំផុតបានជោគជ័យ ✅',
                'academic_year' => $latestAcademicYear,
                'shifts'=> $shifts,
                'data' => $pricings
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ Failed to get latest active pricings', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ sss❌',
            ], 500);
        }
    }


    /**
     * ➕ Create new major pricing
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'tuition_fee' => 'required|numeric|min:0',
            'discount_type' => 'in:percent,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
            'max_students' => 'nullable|integer|min:0',
        ]);

        try {
            DB::beginTransaction();
            $finalFee = $this->calculateFinalFee(
                $validated['tuition_fee'],
                $validated['discount_type'] ?? 'percent',
                $validated['discount_value'] ?? 0
            );
            $validated['final_fee'] = $finalFee;

            MajorPricing::create($validated);

            DB::commit();
            return redirect()->back()->with('success', 'បានបង្កើតតម្លៃសិក្សាថ្មីដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Failed to create major pricing', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើតតម្លៃសិក្សា ❌');
        }
    }

    /**
     * 📋 Show a specific pricing record
     */
    public function show($id)
    {
        try {
            $pricing = MajorPricing::with([
                'majorDegreeLevel.major.department.faculty',
                'academicYear',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'ទាញយកព័ត៌មានតម្លៃសិក្សាបានជោគជ័យ ✅',
                'data' => $pricing,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Error fetching pricing', [
                'pricing_id' => $id,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញតម្លៃសិក្សានេះ ❌',
            ], 404);
        }
    }

    /**
     * ✏️ Update major pricing
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'tuition_fee' => 'required|numeric|min:0',
            'discount_type' => 'in:percent,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'effective_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:effective_date',
            'max_students' => 'nullable|integer|min:0',
        ]);

        try {
            $pricing = MajorPricing::findOrFail($id);

            $finalFee = $this->calculateFinalFee(
                $validated['tuition_fee'] ?? $pricing->tuition_fee,
                $validated['discount_type'] ?? $pricing->discount_type,
                $validated['discount_value'] ?? $pricing->discount_value
            );
            $validated['final_fee'] = $finalFee;

            $pricing->update($validated);

            // ✅ CORRECT: Redirect back
            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពតម្លៃសិក្សា ✅');
        } catch (\Exception $e) {
            Log::error('❌ Failed to update pricing', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    /**
     * 🗑️ Delete pricing record
     */
    public function destroy($id)
    {
        try {
            $pricing = MajorPricing::findOrFail($id);
            $pricing->delete();

            // ✅ CORRECT: Redirect back
            return redirect()->back()->with('success', 'បានលុបតម្លៃសិក្សាដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('❌ Failed to delete pricing', ['error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុបតម្លៃសិក្សា ❌');
        }
    }

    private function calculateFinalFee($tuitionFee, $discountType, $discountValue)
    {
        if ($discountType === 'percent') {
            return round($tuitionFee - ($tuitionFee * ($discountValue / 100)), 2);
        }
        if ($discountType === 'fixed') {
            return round($tuitionFee - $discountValue, 2);
        }
        return $tuitionFee;
    }

    
    public function updateStatus(Request $request, MajorPricing $majorPricing)
    {
        $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $majorPricing->update([
            'is_active' => $request->is_active,
        ]);

        return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាព ✅');
    }
}
