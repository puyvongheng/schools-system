<?php


namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;



use App\Models\Educational\Score\Exam;
use App\Models\Educational\Major;
use App\Models\Educational\School;
use App\Models\Educational\Subject;
use App\Models\Educational\Teacher;
use App\Models\Educational\Term;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        // 1. Get Filters from Request
        $search = $request->input('search');
        $majorId = $request->input('major_id');
        $schoolId = $request->input('school_id');

        // 2. Build Query
        $exams = Exam::query()
            ->with([
                'major:id,name',
                'subject:id,name',
                'term:id,name',
                'school:id,name',
                'teacher:id',
                // Assuming relationship is teacher -> userInformation
                'teacher.userInformation:user_id,first_name,last_name'
            ])
            // Apply Search Filter
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            // Apply Major Filter
            ->when($majorId, fn($q, $id) => $q->where('major_id', $id))
            // Apply School Filter
            ->when($schoolId, fn($q, $id) => $q->where('school_id', $id))
            ->latest()
            ->paginate(10)
            ->withQueryString(); // Keeps filters in URL for pagination

        // 3. Prepare Dropdown Data
        $teachers = Teacher::with('userInformation:user_id,first_name,last_name')
            ->get()
            ->map(function ($t) {
                $info = $t->userInformation;
                return [
                    'id' => $t->id,
                    // Use null coalescing to prevent errors if user info is missing
                    'full_name' => $info ? ($info->last_name . ' ' . $info->first_name) : 'N/A'
                ];
            });

        // 4. Return Response
        return Inertia::render('Educational/Score/Exams/Index', [
            'exams'    => $exams,

            // Pass current filters back so inputs don't reset
            'filters'  => $request->only(['search', 'major_id', 'school_id']),

            'majors'   => Major::select('id', 'name')->orderBy('name')->get(),
            'subjects' => Subject::select('id', 'name')->orderBy('name')->get(),
            'teachers' => $teachers,
            'terms'    => Term::select('id', 'name')->orderBy('name')->get(),
            'schools'  => School::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'school_id'  => 'nullable|exists:schools,id',
            'major_id'   => 'nullable|exists:majors,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'term_id'    => 'nullable|exists:terms,id',
            'exam_date'  => 'nullable|date',
            'start_time' => 'nullable',
            'end_time'   => 'nullable',
        ]);

        Exam::create($validated);

        return redirect()->back()->with('success', 'Exam created successfully.');
    }

    public function update(Request $request, $id)
    {
        $exam = Exam::findOrFail($id);

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'school_id'  => 'nullable|exists:schools,id',
            'major_id'   => 'nullable|exists:majors,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'term_id'    => 'nullable|exists:terms,id',
            'exam_date'  => 'nullable|date',
            'start_time' => 'nullable',
            'end_time'   => 'nullable',
        ]);

        $exam->update($validated);

        return redirect()->back()->with('success', 'Exam updated successfully.');
    }

    public function destroy($id)
    {
        Exam::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Exam deleted successfully.');
    }
}
