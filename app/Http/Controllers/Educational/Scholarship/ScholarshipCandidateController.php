<?php

namespace App\Http\Controllers\Educational\Scholarship;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Scholarship\ScholarshipCandidate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use App\Services\PdfService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ScholarshipCandidateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scholarships.view', only: ['index', 'exportPdf']),
            new Middleware('permission:academic.scholarships.create', only: ['store']),
            new Middleware('permission:academic.scholarships.edit', only: ['update']),
            new Middleware('permission:academic.scholarships.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $query = ScholarshipCandidate::with(['scholarship', 'majorDegreeLevel.major', 'student.userInformation']);

            if ($request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('first_name', 'like', "%$search%")
                    ->orWhere('last_name', 'like', "%$search%")
                    ->orWhere('latin_first_name', 'like', "%$search%")
                    ->orWhere('latin_last_name', 'like', "%$search%")
                    ->orWhere('phone', 'like', "%$search%");
                });
            }

            if ($request->filled('is_claimed')) {
                $query->where('is_claimed', $request->is_claimed);
            }

            $candidates = $query->latest()->paginate($request->per_page ?? 10);

            return Inertia::render('Educational/Scholarship/ScholarshipCandidate', [
                'candidates' => $candidates,
                'scholarships' => Scholarship::where('is_active', true)->get(),
                'majorDegreeLevels' => MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
                'filters' => $request->only(['search', 'is_claimed'])
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading scholarship candidate index: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'required|string|max:255',
            'latin_last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:255',
            'scholarship_id' => 'required|exists:scholarships,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
        ]);

        try {
            $exists = ScholarshipCandidate::where('first_name', $validated['first_name'])
                ->where('last_name', $validated['last_name'])
                ->where('phone', $validated['phone'])
                ->exists();
            
            if ($exists) {
                return back()->with('error', 'បេក្ខជននេះមានរួចហើយ ⚠️');
            }

            ScholarshipCandidate::create($validated);
            return back()->with('success', 'បានបន្ថែមបេក្ខជនអាហារូបករណ៍ដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to store scholarship candidate: " . $e->getMessage(), ['request' => $request->all()]);
            return back()->with('error', 'បរាជ័យក្នុងការបន្ថែម ❌');
        }
    }

    public function update(Request $request, ScholarshipCandidate $scholarshipCandidate)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'required|string|max:255',
            'latin_last_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:255',
            'scholarship_id' => 'required|exists:scholarships,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
        ]);

        try {
            $exists = ScholarshipCandidate::where('first_name', $validated['first_name'])
                ->where('last_name', $validated['last_name'])
                ->where('phone', $validated['phone'])
                ->where('id', '!=', $scholarshipCandidate->id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'បេក្ខជននេះមានរួចហើយ ⚠️');
            }

            $scholarshipCandidate->update($validated);
            return back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពទិន្នន័យដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update scholarship candidate: " . $e->getMessage(), ['id' => $scholarshipCandidate->id, 'request' => $request->all()]);
            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function exportPdf(Request $request)
    {
        $query = ScholarshipCandidate::with(['scholarship', 'majorDegreeLevel.major', 'student.userInformation']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%$search%")
                  ->orWhere('last_name', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            });
        }

        if ($request->filled('is_claimed')) {
            $query->where('is_claimed', $request->is_claimed);
        }

        $candidates = $query->latest()->get();

        $html = view('Educational.pdf.scholarship.candidates', [
            'candidates'  => $candidates,
            'exportedBy'  => auth()->user()->email ?? 'System',
            'date'        => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
        $mpdf->SetTitle('បញ្ជីរាយនាមបើក្ខជនអាហារូបករណ៍');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('scholarship_candidates.pdf', 'I');
    }

    public function destroy(ScholarshipCandidate $scholarshipCandidate)
    {
        try {
            $scholarshipCandidate->delete();
            return back()->with('success', 'បានលុបបេក្ខជនអាហារូបករណ៍ដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete scholarship candidate: " . $e->getMessage(), ['id' => $scholarshipCandidate->id]);
            return back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
