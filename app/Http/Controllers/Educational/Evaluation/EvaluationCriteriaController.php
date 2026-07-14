<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Exports\EvaluationCriteriaExport;
use App\Http\Controllers\Controller;
use App\Imports\EvaluationCriteriaImport;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class EvaluationCriteriaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluationcriteria.view', only: ['index', 'export', 'exportPdf']),
            new Middleware('permission:evaluations.evaluationcriteria.edit', only: ['store', 'update', 'storeCategory', 'updateCategory', 'import', 'storeGroup', 'updateGroup']),
            new Middleware('permission:evaluations.evaluationcriteria.delete', only: ['destroy', 'destroyCategory', 'destroyGroup']),
        ];
    }

    public function index(Request $request)
    {
        $query = EvaluationCriteria::with(['category', 'group']);
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $perPage = (int) $request->input('per_page', 10);
        $getCriteria = function () use ($query, $perPage) {
            return $query->orderBy('sort_order')->orderBy('code')->paginate($perPage)->withQueryString();
        };

        $getActivities = function () {
            if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {

                return \Spatie\Activitylog\Models\Activity::where('log_name', 'evaluation_criteria')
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

                        'properties' => $a->properties,
                        'created_at' => $a->created_at->format('Y-m-d H:i:s'),
                    ]);
            }

            return [];
        };

        $categories = \App\Models\Educational\Evaluation\EvaluationCategory::getCachedList();
        $groups = \App\Models\Educational\Evaluation\EvaluationCriteriaGroup::getCachedList();

        return Inertia::render('Educational/Evaluation/Criteria/Index', [
            'criteria' => $getCriteria(),
            'categories' => $categories,
            'groups' => $groups,
            'filters' => $request->only(['category_id']),
            'activities' => Inertia::defer($getActivities),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'nullable|exists:evaluation_categories,id',
            'criteria_group_id' => 'nullable|exists:evaluation_criteria_groups,id',
            'code' => 'required|unique:evaluation_criteria,code',
            'question' => [
                'required',
                Rule::unique('evaluation_criteria')->where(function ($q) use ($request) {
                    return $q->where('category_id', $request->category_id);
                }),
            ],

            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ]);

        // 🔥 CHECK LIMIT 30
        if ($request->category_id) {
            $count = EvaluationCriteria::where('category_id', $request->category_id)->count();

            if ($count >= 30) {
                return back()->withErrors([
                    'category_id' => 'ក្នុងមួយ Category មិនអាចមាន Criteria លើស 30 ទេ។',
                ]);
            }
        }

        EvaluationCriteria::create($request->all());

        return back()->with('success', 'Criteria created successfully!');
    }

    public function update(Request $request, EvaluationCriteria $criteria)
    {
        $request->validate([
            'category_id' => 'nullable|exists:evaluation_categories,id',
            'criteria_group_id' => 'nullable|exists:evaluation_criteria_groups,id',
            'code' => 'required|unique:evaluation_criteria,code,'.$criteria->id,
            'question' => [
                'required',
                Rule::unique('evaluation_criteria')
                    ->where(fn ($q) => $q->where('category_id', $request->category_id))
                    ->ignore($criteria->id),
            ],

            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ]);

        if ($request->category_id) {

            $count = EvaluationCriteria::where('category_id', $request->category_id)
                ->where('id', '!=', $criteria->id)
                ->count();

            if ($count >= 30) {
                return back()->withErrors([
                    'category_id' => 'ក្នុងមួយ Category មិនអាចមាន Criteria លើស 30 ទេ។',
                ]);
            }
        }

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

    public function storeGroup(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        \App\Models\Educational\Evaluation\EvaluationCriteriaGroup::create($request->all());

        return back()->with('success', 'Group created successfully!');
    }

    public function updateGroup(Request $request, \App\Models\Educational\Evaluation\EvaluationCriteriaGroup $group)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $group->update($request->all());

        return back()->with('success', 'Group updated successfully!');
    }

    public function destroyGroup(\App\Models\Educational\Evaluation\EvaluationCriteriaGroup $group)
    {
        if ($group->criteria()->count() > 0) {
            return back()->with('error', 'Cannot delete group because it has criteria assigned to it.');
        }

        $group->delete();

        return back()->with('success', 'Group deleted successfully!');
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'xlsx');
        $fileName = 'evaluation_criteria_'.now()->format('Ymd_His').'.'.$format;

        $writerType = match ($format) {
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            default => \Maatwebsite\Excel\Excel::XLSX,
        };

        // 👇 បង្កើត Query ដើម្បីទាញយកទិន្នន័យតាម Category (ដូច index និង pdf ដែរ)
        $query = EvaluationCriteria::query();
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        $criterias = $query->orderBy('sort_order')->orderBy('code')->get();

        // 👇 បញ្ជូនទិន្នន័យ $criterias ទៅកាន់ Export Class
        return Excel::download(new EvaluationCriteriaExport($criterias), $fileName, $writerType);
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
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
        $mpdf->SetTitle('បញ្ជីលក្ខណវិនិច្ឆ័យវាយតម្លៃ');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('evaluation_criteria_'.date('Ymd_His').'.pdf', 'I');
    }
}
