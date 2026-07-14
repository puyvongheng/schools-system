<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class MajorDegreeLevelController extends Controller implements HasMiddleware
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

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        $data = $this->filterMajorDegreeLevels($request)->paginate($perPage)->withQueryString();

        try {
            return Inertia::render('Educational/Structure/MajorDegreeLevel/Index', [
                'data' => $data,
                'majors' => Major::getCachedList(),
                'departments' => Department::getCachedList(),
                'faculties' => Faculty::getCachedList(),
                'degreeLevels' => DegreeLevel::getCachedList(),
                'filters' => $request->only(['search', 'faculty_id', 'department_id', 'major_id', 'degree_level_id', 'sort_field', 'sort_order', 'per_page']),
                // ✅ Async: activity log loads after the table renders
                'activities' => Inertia::defer(function () {
                    if (! \Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                        return [];
                    }

                    return \Spatie\Activitylog\Models\Activity::where('log_name', 'majordegreelevel')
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
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading major degree level index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterMajorDegreeLevels(Request $request)
    {
        $query = MajorDegreeLevel::with(['major.department.faculty', 'degreeLevel']);

        if ($request->filled('search')) {
            $query->whereHas('major', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('faculty_id')) {
            $query->whereHas('major.department', function ($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('major', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('degree_level_id')) {
            $query->where('degree_level_id', $request->degree_level_id);
        }

        // ... sorting logic ...
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['major_id', 'degree_level_id', 'created_at'];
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
        $data = $this->filterMajorDegreeLevels($request)->get();

        $html = view('Educational.pdf.structure.major_degree_levels', [
            'data' => $data,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីជំនាញតាមកម្រិតសិក្សា');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_degree_levels_report.pdf', 'I');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'degree_level_id' => 'required|exists:degree_levels,id',
        ]);

        try {
            // ✅ ពិនិត្យថាមាន data នេះរួចហើយឬអត់
            $exists = MajorDegreeLevel::where('major_id', $validated['major_id'])
                ->where('degree_level_id', $validated['degree_level_id'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ជំនាញ និងកម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            MajorDegreeLevel::create($validated);

            return redirect()->back()->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store major degree level: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $mdl = MajorDegreeLevel::findOrFail($id);

            $validated = $request->validate([
                'major_id' => 'required|exists:majors,id',
                'degree_level_id' => 'required|exists:degree_levels,id',
            ]);

            $exists = MajorDegreeLevel::where('major_id', $validated['major_id'])
                ->where('degree_level_id', $validated['degree_level_id'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ជំនាញ និងកម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            $mdl->update($validated);

            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update major degree level: '.$e->getMessage(), ['id' => $id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    /**
     * Delete a MajorDegreeLevel.
     */
    public function destroy($id)
    {
        try {
            $mdl = MajorDegreeLevel::findOrFail($id);
            $mdl->delete();

            return redirect()->back()->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete major degree level: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:major_degree_levels,id',
        ]);

        try {
            MajorDegreeLevel::whereIn('id', $validated['ids'])->delete();

            return redirect()->back()->with('success', 'បានលុបជម្រើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete major degree levels: '.$e->getMessage());

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុបជម្រើស ❌');
        }
    }
}
