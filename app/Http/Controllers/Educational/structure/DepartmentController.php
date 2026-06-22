<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.departments.view||permission:academic.faculties.view', only: ['index', 'pdf', 'departmentsByFaculty']),
            new Middleware('permission:academic.departments.create||permission:academic.faculties.create', only: ['store']),
            new Middleware('permission:academic.departments.edit||permission:academic.faculties.edit', only: ['update']),
            new Middleware('permission:academic.departments.delete||permission:academic.faculties.delete', only: ['destroy', 'batchDestroy']), ];
    }

    public function index(Request $request)
    {
        $faculties = Faculty::get();
        $query = $this->filterDepartments($request);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        $departments = $query->paginate(10)->withQueryString();

        try {
            return Inertia::render('Educational/Structure/Department/Index', [
                'departments' => $departments,
                'faculties' => $faculties,
                'filters' => $request->only(['faculty_id', 'search', 'sort_field', 'sort_order']),
                // ✅ Async: activity log loads after the table renders
                'activities' => Inertia::defer(function () {
                    if (! \Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                        return [];
                    }

                    return \Spatie\Activitylog\Models\Activity::where('log_name', 'department')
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
            Log::error('Error loading department index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterDepartments(Request $request)
    {
        $query = Department::with('faculty')->whereHas('faculty');

        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->faculty_id);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'created_at'];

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
        $departments = $this->filterDepartments($request)->get();

        $html = view('Educational.pdf.structure.departments', [
            'departments' => $departments,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីដេប៉ាតឺម៉ង់');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('departments_report.pdf', 'I');
    }

    // Store new department
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                }),
            ],
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        try {
            $exists = Department::where('name', $validated['name'])
                ->where('faculty_id', $validated['faculty_id'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ដេប៉ាតឺម៉ង់នេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
            }

            Department::create($validated);

            return redirect()->back()->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store department: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                })->ignore($department->id),
            ],
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        try {
            $exists = Department::where('name', $validated['name'])
                ->where('faculty_id', $validated['faculty_id'])
                ->where('id', '!=', $department->id)
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះដេប៉ាតឺម៉ង់នេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
            }

            $department->update($validated);

            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update department: '.$e->getMessage(), ['department_id' => $department->id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function destroy($id)
    {
        try {
            $department = Department::withTrashed()->findOrFail($id);
            if ($department->trashed()) {
                $department->forceDelete();

                return redirect()->back()->with('success', 'បានលុបជាអចិន្ត្រៃយ៍ជោគជ័យ ✅');
            }
            $department->delete();

            return redirect()->back()->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete department: '.$e->getMessage(), ['department_id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }

    public function restore($id)
    {
        try {
            $department = Department::onlyTrashed()->findOrFail($id);
            $department->restore();

            return redirect()->back()->with('success', 'បានសង្គ្រោះឡើងវិញជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to restore department: '.$e->getMessage(), ['department_id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការសង្គ្រោះ ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:departments,id',
        ]);

        try {
            Department::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបដេប៉ាតឺម៉ង់ដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete departments: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបដេប៉ាតឺម៉ង់ ❌');
        }
    }

    public function departmentsByFaculty($facultyId)
    {
        $departments = Department::where('faculty_id', $facultyId)->get(['id', 'name', 'faculty_id']);

        return response()->json($departments);
    }
}
