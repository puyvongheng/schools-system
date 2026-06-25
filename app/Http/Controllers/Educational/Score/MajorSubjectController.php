<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Timetable\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MajorSubjectController extends Controller
{
    public function index(Request $request)
    {
        $majors = Major::getDropdownForUser();

        $selectedMajorId = $request->major_id ?? $majors->first()?->id;

        $curriculum = [];
        if ($selectedMajorId) {
            // Fetch subjects associated with this major from Timetable to get the year/semester mapping
            $curriculum = DB::table('timetables as t')
                ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
                ->join('major_degree_levels as mdl', 'mdl.id', '=', 't.major_degree_level_id')
                ->join('semesters as sem', 'sem.id', '=', 't.semester_id')
                ->where('mdl.major_id', $selectedMajorId)
                ->select([
                    'sub.id',
                    'sub.name as subject_name',
                    'sub.code as subject_code',
                    'sub.credit',
                    't.year_level',
                    'sem.name as semester_name',
                    'sem.id as semester_id',
                ])
                ->distinct()
                ->orderBy('t.year_level')
                ->orderBy('sem.id')
                ->orderBy('sub.name')
                ->get()
                ->groupBy(['year_level', 'semester_name']);
        }

        // Also get subjects that belong to the major's faculty but aren't in any timetable yet (Unscheduled)
        $major = Major::with('department')->find($selectedMajorId);
        $facultyId = $major?->department?->faculty_id;

        $unscheduledSubjects = collect();
        if ($facultyId) {
            $unscheduledSubjects = Subject::where('faculty_id', $facultyId)
                ->whereNotExists(function ($query) use ($selectedMajorId) {
                    $query->select(DB::raw(1))
                        ->from('timetables')
                        ->join('major_degree_levels', 'major_degree_levels.id', '=', 'timetables.major_degree_level_id')
                        ->whereRaw('timetables.subject_id = subjects.id')
                        ->where('major_degree_levels.major_id', $selectedMajorId);
                })
                ->get(['id', 'name', 'code', 'credit']);
        }

        return Inertia::render('Educational/Structure/MajorSubject/Index', [
            'majors' => $majors,
            'selectedMajorId' => (int) $selectedMajorId,
            'curriculum' => $curriculum,
            'unscheduledSubjects' => $unscheduledSubjects,
            'semesters' => Semester::all(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'credit' => 'nullable|integer|min:1',
            'major_id' => 'required|exists:majors,id',
            'year_level' => 'nullable|integer|min:1|max:4',
            'semester_id' => 'nullable|exists:academic_semesters,id',
        ]);

        $major = Major::with('department')->find($request->major_id);
        $facultyId = $major?->department?->faculty_id;

        $subject = Subject::create([
            'name' => $request->name,
            'code' => $request->code,
            'credit' => $request->credit ?? 3,
            'faculty_id' => $facultyId,
        ]);

        if ($request->filled('year_level') && $request->filled('semester_id')) {
            $this->assign(new Request([
                'subject_id' => $subject->id,
                'semester_id' => $request->semester_id,
                'year_level' => $request->year_level,
                'major_id' => $request->major_id,
            ]));
        }

        return back()->with('success', 'Subject created and assigned successfully');
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'credit' => 'nullable|integer|min:1',
        ]);

        $subject->update($validated);

        return back()->with('success', 'Subject updated successfully');
    }

    public function destroy($id)
    {
        $subject = Subject::findOrFail($id);

        // Remove from timetables too if requested?
        // For now, just delete the subject (cascading or restricted by DB)
        $subject->delete();

        return back()->with('success', 'Subject deleted successfully');
    }

    public function assign(Request $request)
    {
        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'year_level' => 'required|integer|min:1|max:4',
            'major_id' => 'required|exists:majors,id',
        ]);

        // Find MajorDegreeLevel for this major
        $mdl = MajorDegreeLevel::where('major_id', $request->major_id)->first();
        if (! $mdl) {
            return back()->with('error', 'Major configuration (Degree Level) not found.');
        }

        // We create a "template" timetable entry.
        // Usually curriculum needs a reference Academic Year.
        // Let's use the current or latest one if not provided.
        $academicYear = AcademicYear::latest()->first();

        Timetable::updateOrCreate(
            [
                'subject_id' => $request->subject_id,
                'major_degree_level_id' => $mdl->id,
                'semester_id' => $request->semester_id,
                'year_level' => $request->year_level,
                'academic_year_id' => $academicYear?->id,
            ],
            [
                // We default other fields to null for curriculum templates
            ]
        );

        return back()->with('success', 'Subject assigned to curriculum successfully');
    }

    public function unassign(Request $request)
    {
        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'year_level' => 'required|integer',
        ]);

        Timetable::where('subject_id', $request->subject_id)
            ->where('semester_id', $request->semester_id)
            ->where('year_level', $request->year_level)
            ->delete();

        return back()->with('success', 'Subject removed from curriculum');
    }
}
