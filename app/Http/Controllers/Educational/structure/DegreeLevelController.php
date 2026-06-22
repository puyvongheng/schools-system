<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\DegreeLevel;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class DegreeLevelController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.degreelevels.view', only: ['index', 'pdf']),
            new Middleware('permission:academic.degreelevels.create', only: ['store']),
            new Middleware('permission:academic.degreelevels.edit', only: ['update']),
            new Middleware('permission:academic.degreelevels.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    /**
     * 🟢 Show degree levels page
     */
    public function index(Request $request)
    {
        try {
            $levels = $this->filterDegreeLevels($request)->get();

            return Inertia::render('Educational/Structure/DegreeLevel/Index', [
                'levels' => $levels,
                'filters' => $request->only(['search', 'sort_field', 'sort_order']),
                // ✅ Async: activity log loads after the table renders
                'activities' => Inertia::defer(function () {
                    if (! \Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                        return [];
                    }

                    return \Spatie\Activitylog\Models\Activity::where('log_name', 'degree_level')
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
                            'created_at' => $a->created_at?->format('d/m/Y H:i'),
                        ]);
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading degree levels: '.$e->getMessage());

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterDegreeLevels(Request $request)
    {
        $query = DegreeLevel::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('description', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'name', 'duration_years'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'id';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'asc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $levels = $this->filterDegreeLevels($request)->get();

        $html = view('Educational.pdf.structure.degree_levels', [
            'levels' => $levels,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីកម្រិតសិក្សា');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('degree_levels_report.pdf', 'I');
    }

    /**
     * 🟢 Store a new degree level
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:degree_levels,name',
            'description' => 'nullable|string|max:500',
            'duration_years' => 'nullable|integer|min:1|max:10',
        ]);

        try {
            $exists = DegreeLevel::where('name', $validated['name'])->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'កម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            DegreeLevel::create($validated);

            return redirect()->route('degree-levels.index')->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store degree level: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->route('degree-levels.index')->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    /**
     * 🟡 Update an existing degree level
     */
    public function update(Request $request, $id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:degree_levels,name,'.$id,
                'description' => 'nullable|string|max:500',
                'duration_years' => 'nullable|integer|min:1|max:10',
            ]);
            $exists = DegreeLevel::where('name', $validated['name'])
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះកម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            $level->update($validated);

            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update degree level: '.$e->getMessage(), ['id' => $id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:degree_levels,id',
        ]);

        try {
            DegreeLevel::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបកម្រិតសិក្សាដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete degree levels: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបកម្រិតសិក្សា ❌');
        }
    }

    /**
     * 🔴 Delete degree level
     */
    public function destroy($id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);
            $level->delete();

            return redirect()->back()->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete degree level: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
