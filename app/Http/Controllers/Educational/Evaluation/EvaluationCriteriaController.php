<?php
namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Exports\EvaluationCriteriaExport;
use App\Imports\EvaluationCriteriaImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\PdfService;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EvaluationCriteriaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluationcriteria.view', only: ['index', 'export', 'exportPdf']),
            new Middleware('permission:evaluations.evaluationcriteria.edit', only: ['store', 'update', 'storeCategory', 'updateCategory', 'import']),
            new Middleware('permission:evaluations.evaluationcriteria.delete', only: ['destroy', 'destroyCategory']),
        ];
    }
    public function index(Request $request)
    {
        $query = EvaluationCriteria::with('category');

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->has('is_active') && $request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        $getCriteria = function() use ($query) {
            return $query->orderBy('sort_order')->orderBy('code')->get();
        };

        $getActivities = function() {
            if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                return \Spatie\Activitylog\Models\Activity::where('log_name', 'evaluation_criteria')
                    ->with('causer')
                    ->latest()
                    ->take(10)
                    ->get()
                    ->map(fn($a) => [
                        'id' => $a->id,
                        'description' => $a->description,
                        'event' => $a->event,
                        'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                        'properties' => $a->properties,
                        'created_at' => $a->created_at->format('Y-m-d H:i:s'),
                    ]);
            }
            return [];
        };

        $categories = \App\Models\Educational\Evaluation\EvaluationCategory::getCachedList();

        return Inertia::render('Educational/Evaluation/Criteria/Index', [
            'criteria' => Inertia::defer($getCriteria),
            'categories' => $categories,
            'filters' => $request->only(['category_id', 'is_active']),
            'activities' => Inertia::defer($getActivities),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'nullable|exists:evaluation_categories,id',
            'code' => 'required|unique:evaluation_criteria,code',
            'question' => 'required|string',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ]);

        EvaluationCriteria::create($request->all());

        return back()->with('success', 'Criteria created successfully!');
    }

    public function update(Request $request, EvaluationCriteria $criteria)
    {
        $request->validate([
            'category_id' => 'nullable|exists:evaluation_categories,id',
            'code' => 'required|unique:evaluation_criteria,code,' . $criteria->id,
            'question' => 'required|string',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ]);

        $criteria->update($request->all());

        return back()->with('success', 'Criteria updated successfully!');
    }

    public function destroy(EvaluationCriteria $criteria)
    {
        $criteria->delete();
        return back()->with('success', 'Criteria deleted successfully!');
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        \App\Models\Educational\Evaluation\EvaluationCategory::create($request->all());

        return back()->with('success', 'Template created successfully!');
    }

    public function updateCategory(Request $request, \App\Models\Educational\Evaluation\EvaluationCategory $category)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $category->update($request->all());

        return back()->with('success', 'Template updated successfully!');
    }

    public function destroyCategory(\App\Models\Educational\Evaluation\EvaluationCategory $category)
    {
        // Check if category is used by any forms
        if ($category->forms()->count() > 0) {
            return back()->with('error', 'Cannot delete template because it is used by evaluation forms.');
        }

        $category->delete();
        return back()->with('success', 'Template deleted successfully!');
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'xlsx');
        $fileName = 'evaluation_criteria_' . now()->format('Ymd_His') . '.' . $format;
        
        $writerType = match($format) {
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            default => \Maatwebsite\Excel\Excel::XLSX,
        };

        return Excel::download(new EvaluationCriteriaExport, $fileName, $writerType);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,csv,xls',
        ]);

        Excel::import(new EvaluationCriteriaImport, $request->file('file'));

        return back()->with('success', 'Criteria imported successfully!');
    }

    public function exportPdf(Request $request)
    {
        $query = EvaluationCriteria::with('category');

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->has('is_active') && $request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        $criteria = $query->orderBy('sort_order')->orderBy('code')->get();
        
        $html = view('Educational.pdf.evaluation.criteria_report', [
            'criteria' => $criteria,
            'categoryName' => $request->category_id ? \App\Models\Educational\Evaluation\EvaluationCategory::find($request->category_id)->name : 'All Templates',
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y')
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
        $mpdf->SetTitle('បញ្ជីលក្ខណវិនិច្ឆ័យវាយតម្លៃ');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('evaluation_criteria_' . date('Ymd_His') . '.pdf', 'I');
    }
}
