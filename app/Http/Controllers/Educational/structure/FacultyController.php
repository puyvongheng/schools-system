<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Faculty;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class FacultyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.structures.view', only: ['index', 'pdf']),
            new Middleware('permission:academic.structures.create', only: ['create', 'store']),
            new Middleware('permission:academic.structures.edit', only: ['edit', 'update']),
            new Middleware('permission:academic.structures.delete', only: ['destroy', 'batchDestroy', 'restore']),
        ];
    }

    public function index(Request $request)
    {
        $query = $this->filterFaculties($request);
        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }
        $faculties = $query->paginate(10)->withQueryString();

        try {
            return Inertia::render('Educational/Structure/Faculty/Index', [
                'faculties' => $faculties,
                'filters' => $request->only(['search', 'sort_field', 'sort_order']),
                // ✅ Async: activity log loads after the table renders
                'activities' => Inertia::defer(function () {
                    if (! \Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                        return [];
                    }

                    return \Spatie\Activitylog\Models\Activity::where('log_name', 'faculty')
                        ->with('causer')
                        ->latest()
                        ->take(20)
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
            Log::error('Error loading faculty index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterFaculties(Request $request)
    {
        $query = Faculty::with('departments');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'name', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'id';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $faculties = $this->filterFaculties($request)->get();

        $html = view('Educational.pdf.structure.faculties', [
            'faculties' => $faculties,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីមហាវិទ្យាល័យ');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('faculties_report.pdf', 'I');
    }

    // Show create form
    public function create()
    {
        return Inertia::render('Educational/Structure/Faculty/Create', []);
    }

    // Store new faculty
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:faculties,name', // Added unique rule
        ]);

        try {
            $data = $request->all();

            $exists = Faculty::where('name', $data['name'])->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'មហាវិទ្យាល័យនេះមានរួចហើយ ⚠️');
            }

            Faculty::create($data);

            return redirect()->route('faculties.index')->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store faculty: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->route('faculties.index')->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    // Show edit form
    public function edit(Faculty $faculty)
    {
        return Inertia::render('Educational/Structure/Faculty/Edit', [
            'faculty' => $faculty,
        ]);
    }

    // Update faculty
    public function update(Request $request, Faculty $faculty)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:faculties,name,'.$faculty->id,
        ]);
        try {
            $data = $request->all();

            $exists = Faculty::where('name', $data['name'])
                ->where('id', '!=', $faculty->id)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះមហាវិទ្យាល័យនេះមានរួចហើយ ⚠️');
            }

            $faculty->update($data);

            return redirect()->route('faculties.index')->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update faculty: '.$e->getMessage(), ['faculty_id' => $faculty->id, 'request' => $request->all()]);

            return redirect()->route('faculties.index')->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    // Delete faculty
    public function destroy($id)
    {
        try {
            $faculty = Faculty::withTrashed()->findOrFail($id);
            if ($faculty->trashed()) {
                $faculty->forceDelete();

                return redirect()->route('faculties.index')->with('success', 'បានលុបជាអចិន្ត្រៃយ៍ជោគជ័យ ✅');
            }
            $faculty->delete();

            return redirect()->route('faculties.index')->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete faculty: '.$e->getMessage(), ['faculty_id' => $id]);

            return redirect()->route('faculties.index')->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:faculties,id',
        ]);

        try {
            Faculty::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបមហាវិទ្យាល័យដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete faculties: '.$e->getMessage());

            return back()->with('error', 'បរា័យក្នុងការលុបមហាវិទ្យាល័យ ❌');
        }
    }

    public function restore($id)
    {
        try {
            $faculty = Faculty::onlyTrashed()->findOrFail($id);
            $faculty->restore();

            return redirect()->route('faculties.index')->with('success', 'បានសង្គ្រោះឡើងវិញជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to restore faculty: '.$e->getMessage(), ['faculty_id' => $id]);

            return redirect()->route('faculties.index')->with('error', 'បរាជ័យក្នុងការសង្គ្រោះ ❌');
        }
    }
}
