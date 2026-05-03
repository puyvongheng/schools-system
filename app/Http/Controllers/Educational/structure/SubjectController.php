<?php

namespace App\Http\Controllers\Educational\Structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\{Subject, Major, Faculty, Department, DegreeLevel};
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Services\PdfService;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $subjects = $this->filterSubjects($request)->paginate(10)->withQueryString();

        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'subject')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'description' => $a->description,
                'event'       => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id'  => $a->subject_id,
                'properties'  => $a->properties,
                'created_at'  => $a->created_at?->format('d/m/Y H:i'),
            ]);

        try {
            return Inertia::render('Educational/Structure/Subject/Index', [
                'subjects'    => $subjects,
                'majors'      => Major::get(),
                'departments' => Department::get(),
                'faculties'   => Faculty::get(),
                'degreeLevels'=> DegreeLevel::get(),
                'teachers'    => Teacher::with('userInformation')->get(),
                'filters'     => $request->only(['search', 'faculty_id', 'department_id', 'major_id', 'degree_level_id', 'teacher_id', 'sort_field', 'sort_order']),
                'activities'  => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading subject index: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterSubjects(Request $request)
    {
        $query = Subject::with(['major.department.faculty', 'teachers.userInformation']);

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('faculty_id')) {
            $query->whereHas('major.department', function($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('major', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('degree_level_id')) {
            $query->whereHas('major.majorDegreeLevel', function($q) use ($request) {
                $q->where('degree_level_id', $request->degree_level_id);
            });
        }

        if ($request->filled('teacher_id')) {
            $query->whereHas('teachers', function($q) use ($request) {
                $q->where('teachers.id', $request->teacher_id);
            });
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'code', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts)? $request->sort_field: 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $subjects = $this->filterSubjects($request)->get();

        $html = view('Educational.pdf.structure.subjects', [
            'subjects' => $subjects,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីមុខវិជ្ជា');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('subjects_report.pdf', 'I');
    }


    public function assignTeachers(Request $request, Subject $subject)
    {
        $request->validate([
            'teacher_ids' => 'array',
            'teacher_ids.*' => 'exists:teachers,id',
        ]);

        try {
            $subject->teachers()->sync($request->teacher_ids);
            return back()->with('success', 'Teachers assigned successfully');
        } catch (\Exception $e) {
            Log::error("Failed to assign teachers to subject: " . $e->getMessage(), [
                'subject_id' => $subject->id,
                'teacher_ids' => $request->teacher_ids
            ]);
            return back()->with('error', 'បរាជ័យក្នុងការចាត់តាំងគ្រូ ❌');
        }
    }




    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                            'required',
                            'string',
                            'max:255',
                            // Unique name within the context of a major (if major_id is provided)
                            Rule::unique('subjects')->where(function ($query) use ($request) {
                                return $query->where('major_id', $request->major_id);
                            })
                        ],


             'code' => [ // Assuming 'code' should be globally unique or unique within major
                'nullable', // Or 'required' if every subject must have a code
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    // Make code unique globally if major_id is null, or unique within major
                    if ($request->major_id) {
                        return $query->where('major_id', $request->major_id);
                    }
                    return $query->whereNotNull('code'); // Check global uniqueness if no major_id
                })
            ],


            'major_id' => 'nullable|exists:majors,id',

            

        ]);
        try {
            $exists = Subject::where('name', $request->name)
                ->where('major_id', $request->major_id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'មុខវិជ្ជានេះមានរួចហើយនៅក្នុងជំនាញនេះ ⚠️');
            }

            if ($request->code) {
                $codeExists = Subject::where('code', $request->code)
                    ->where('major_id', $request->major_id)
                    ->exists();
                if ($codeExists) {
                    return back()->with('error', 'កូដមុខវិជ្ជានេះមានរួចហើយនៅក្នុងជំនាញនេះ ⚠️');
                }
            }

            Subject::create($request->all());
            return back()->with('success', 'មុខវិជ្ជាត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to create subject: " . $e->getMessage(), ['request' => $request->all()]);
            return back()->with('error', 'បរាជ័យក្នុងការបង្កើតមុខវិជ្ជា ❌');
        }
    }
    



  public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    return $query->where('major_id', $request->major_id);
                })->ignore($subject->id) // Ignore current subject
            ],
            'code' => [
                'nullable', // Or 'required'
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    if ($request->major_id) {
                        return $query->where('major_id', $request->major_id);
                    }
                    return $query->whereNotNull('code');
                })->ignore($subject->id) // Ignore current subject
            ],
            'major_id' => 'nullable|exists:majors,id',
            'credits'  => 'nullable|integer|min:0|max:10', // Example
            'description' => 'nullable|string', // Example
            // Add other subject-specific fields here
        ]);

        try {
            $exists = Subject::where('name', $validated['name'])
                ->where('major_id', $request->major_id)
                ->where('id', '!=', $subject->id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'ឈ្មោះមុខវិជ្ជានេះមានរួចហើយនៅក្នុងជំនាញនេះ ⚠️');
            }

            if (isset($validated['code']) && $validated['code']) {
                $codeExists = Subject::where('code', $validated['code'])
                    ->where('major_id', $request->major_id)
                    ->where('id', '!=', $subject->id)
                    ->exists();
                if ($codeExists) {
                    return back()->with('error', 'កូដមុខវិជ្ជានេះមានរួចហើយនៅក្នុងជំនាញនេះ ⚠️');
                }
            }

            $subject->update($validated); // Use $validated array
            return back()->with('success', 'មុខវិជ្ជាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update subject: " . $e->getMessage(), ['subject_id' => $subject->id, 'request' => $request->all()]);
            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាពមុខវិជ្ជា ❌');
        }
    }




    public function destroy(Subject $subject)
    {
        try {
            $subject->delete();
            return back()->with('success', 'មុខវិជ្ជាត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete subject: " . $e->getMessage(), ['subject_id' => $subject->id]);
            return back()->with('error', 'បរាជ័យក្នុងការលុបមុខវិជ្ជា ❌');
        }
    }
}
