<?php
namespace App\Http\Controllers\Educational\structure;
use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\{Faculty, Department, Major, Subject};
use Inertia\Inertia;
use Illuminate\Support\Facades\Cache;
class StructureDiagramController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $academic_year_id = $request->academic_year_id;
        $semester_id = $request->semester_id;
        // Use a dynamic cache key that includes filters
        $cacheKey = "academic_structure_diagram_{$academic_year_id}_{$semester_id}";
        $faculties = Cache::remember($cacheKey, 1800, function () use ($academic_year_id, $semester_id) {
            $query = Faculty::query()->select('id', 'name');
            // If filtering, we only want faculties that have active majors in this period
            if ($academic_year_id || $semester_id) {
                $query->whereHas('departments.majors.curriculums', function ($q) use ($academic_year_id, $semester_id) {
                    $q->when($academic_year_id, fn($sq, $v) => $sq->where('academic_year_id', $v))
                        ->when($semester_id, fn($sq, $v) => $sq->where('semester_id', $v));
                });
            }
            return $query->with([
                'departments' => function ($query) use ($academic_year_id, $semester_id) {
                    $query->select('id', 'name', 'faculty_id');
                    if ($academic_year_id || $semester_id) {
                        $query->whereHas('majors.curriculums', function ($q) use ($academic_year_id, $semester_id) {
                            $q->when($academic_year_id, fn($sq, $v) => $sq->where('academic_year_id', $v))
                                ->when($semester_id, fn($sq, $v) => $sq->where('semester_id', $v));
                        });
                    }
                },
                'departments.majors' => function ($query) use ($academic_year_id, $semester_id) {
                    $query->select('id', 'name', 'department_id');
                    if ($academic_year_id || $semester_id) {
                        $query->whereHas('curriculums', function ($q) use ($academic_year_id, $semester_id) {
                            $q->when($academic_year_id, fn($sq, $v) => $sq->where('academic_year_id', $v))
                                ->when($semester_id, fn($sq, $v) => $sq->where('semester_id', $v));
                        });
                    }
                },
                'departments.majors.majorDegreeLevels' => function ($query) {
                    $query->select('id', 'major_id', 'degree_level_id');
                },
                'departments.majors.majorDegreeLevels.degreeLevel' => function ($query) {
                    $query->select('id', 'name');
                },
                'departments.majors.subjects' => function ($query) use ($academic_year_id, $semester_id) {
                    $query->select('subjects.id', 'subjects.name', 'subjects.major_id');

                    if ($academic_year_id || $semester_id) {
                        $query->whereExists(function ($q) use ($academic_year_id, $semester_id) {
                            $q->select(\DB::raw(1))
                                ->from('curriculum_subjects')
                                ->join('curriculums', 'curriculums.id', '=', 'curriculum_subjects.curriculum_id')
                                ->whereColumn('curriculum_subjects.subject_id', 'subjects.id')
                                ->when($academic_year_id, fn($sq, $v) => $sq->where('curriculums.academic_year_id', $v))
                                ->when($semester_id, fn($sq, $v) => $sq->where('curriculums.semester_id', $v));
                        });
                    }
                }
            ])
                ->get();
        });

        return Inertia::render('Educational/Structure/Diagram', [
            'faculties' => $faculties,
            'dropdowns' => [
                'academicYears' => \App\Models\Educational\Calendar\AcademicYear::orderBy('name', 'desc')->get(['id', 'name']),
                'semesters' => $academic_year_id ? \App\Models\Educational\Calendar\Semester::where('academic_year_id', $academic_year_id)->get(['id', 'name']) : collect()
            ],
            'filters' => [
                'academic_year_id' => $academic_year_id ? (int) $academic_year_id : null,
                'semester_id' => $semester_id ? (int) $semester_id : null
            ]
        ]);
    }

}
