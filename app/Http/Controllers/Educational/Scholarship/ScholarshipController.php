<?php

namespace App\Http\Controllers\Educational\Scholarship;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship\Scholarship;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use App\Services\PdfService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ScholarshipController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scholarships.view', only: ['index', 'pdf']),
            new Middleware('permission:academic.scholarships.create', only: ['store']),
            new Middleware('permission:academic.scholarships.edit', only: ['update']),
            new Middleware('permission:academic.scholarships.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $scholarships = $this->filterScholarships($request)->get();
            return Inertia::render('Educational/Scholarship/Index', [
                'scholarships' => $scholarships,
                'filters' => $request->only(['search', 'sort_field', 'sort_order']),
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading scholarship index: " . $e->getMessage());
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterScholarships(Request $request)
    {
        $query = Scholarship::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'discount_percent', 'valid_semesters', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $scholarships = $this->filterScholarships($request)->get();

        $html = view('Educational.pdf.scholarship.index', [
            'scholarships' => $scholarships,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីអាហារូបករណ៍');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('scholarships_report.pdf', 'I');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'admin_fee' => 'nullable|numeric|min:0',
            'valid_semesters' => 'required|integer|min:1',
            'min_gpa_required' => 'nullable|numeric|min:0|max:4',
            'description' => 'nullable|string',
        ]);

        try {
            $exists = Scholarship::where('name', $validated['name'])->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះប្រភេទអាហារូបករណ៍នេះមានរួចហើយ ⚠️');
            }

            Scholarship::create($validated);
            return redirect()->back()->with('success', 'បានបន្ថែមប្រភេទអាហារូបករណ៍ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to store scholarship: " . $e->getMessage(), ['request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបន្ថែម ❌');
        }
    }

    public function update(Request $request, Scholarship $scholarship)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'admin_fee' => 'nullable|numeric|min:0',
            'valid_semesters' => 'required|integer|min:1',
            'min_gpa_required' => 'nullable|numeric|min:0|max:4',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        try {
            $exists = Scholarship::where('name', $validated['name'])
                ->where('id', '!=', $scholarship->id)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះអាហារូបករណ៍នេះមានរួចហើយ ⚠️');
            }

            $scholarship->update($validated);
            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពអាហារូបករណ៍ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update scholarship: " . $e->getMessage(), ['id' => $scholarship->id, 'request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function destroy(Scholarship $scholarship)
    {
        try {
            $scholarship->delete();
            return redirect()->back()->with('success', 'បានលុបអាហារូបករណ៍ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete scholarship: " . $e->getMessage(), ['id' => $scholarship->id]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
