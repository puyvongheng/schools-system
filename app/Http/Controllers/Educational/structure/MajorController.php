<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MajorController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.structures.view', only: ['index', 'pdf']),
            new Middleware('permission:academic.structures.create', only: ['store']),
            new Middleware('permission:academic.structures.edit', only: ['update']),
            new Middleware('permission:academic.structures.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $departments = Department::get();
        $faculties = Faculty::get();
        $query = $this->filterMajors($request);

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        $majors = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/Structure/Major/Index', [
            'majors' => $majors,
            'departments' => $departments,
            'faculties' => $faculties,
            'filters' => $request->only(['faculty_id', 'department_id', 'search', 'sort_field', 'sort_order']),
            // ✅ Async: activity log loads after the table renders
            'activities' => Inertia::defer(function () {
                if (! Auth::user()?->can('system.activitylogs.view')) {
                    return [];
                }

                return \Spatie\Activitylog\Models\Activity::where('log_name', 'major')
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
    }

    private function filterMajors(Request $request)
    {
        $query = Major::with(['department.faculty'])->whereHas('department.faculty');

        if ($request->filled('faculty_id')) {
            $query->whereHas('department', function ($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'duration_years', 'created_at'];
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
        $majors = $this->filterMajors($request)->get();

        $html = view('Educational.pdf.structure.majors', [
            'majors' => $majors,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីជំនាញ');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('majors_report.pdf', 'I');
    }

    // Store new major
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('majors')->where(function ($query) use ($request) {
                    return $query->where('department_id', $request->department_id);
                }),
            ],
            'department_id' => 'required|exists:departments,id',
        ]);

        try {
            $exists = Major::where('name', $validated['name'])
                ->where('department_id', $validated['department_id'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ជំនាញនេះមានរួចហើយនៅក្នុងដេប៉ាតឺម៉ង់នេះ ⚠️');
            }

            Major::create($request->all());

            return redirect()->route('majors.index')->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store major: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    // Update major
    public function update(Request $request, Major $major)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('majors')->ignore($major->id)->where(function ($query) use ($request) {
                    return $query->where('department_id', $request->department_id);
                }),
            ],
            'department_id' => 'required|exists:departments,id',
        ]);

        try {
            $exists = Major::where('name', $validated['name'])
                ->where('department_id', $validated['department_id'])
                ->where('id', '!=', $major->id)
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះជំនាញនេះមានរួចហើយនៅក្នុងដេប៉ាតឺម៉ង់នេះ ⚠️');
            }

            $major->update($request->all());

            return redirect()->route('majors.index')->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update major: '.$e->getMessage(), ['id' => $major->id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    // Delete major
    public function destroy($id)
    {
        try {
            $major = Major::withTrashed()->findOrFail($id);
            if ($major->trashed()) {
                $major->forceDelete();

                return redirect()->route('majors.index')->with('success', 'បានលុបជាអចិន្ត្រៃយ៍ជោគជ័យ ✅');
            }
            $major->delete();

            return redirect()->route('majors.index')->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete major: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }

    public function restore($id)
    {
        try {
            $major = Major::onlyTrashed()->findOrFail($id);
            $major->restore();

            return redirect()->route('majors.index')->with('success', 'បានសង្គ្រោះឡើងវិញជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to restore major: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការសង្គ្រោះ ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:majors,id',
        ]);

        try {
            Major::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបជំនាញដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete majors: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបជំនាញ ❌');
        }
    }
}
