<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Evaluation\Evaluation;
use Illuminate\Http\Request;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EvaluationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluations.view', only: ['index']),
        ];
    }
    public function index(Request $request)
    {
        $query = Evaluation::with(['form', 'student.userInformation', 'teacher.userInformation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'academicYear', 'semester']);

        if ($request->teacher_id) {
            $query->where('teacher_id', $request->teacher_id);
        }
        if ($request->study_shift_id) {
            $query->whereHas('form', function ($q) use ($request) {
                $q->where('study_shift_id', $request->study_shift_id);
            });
        }
        if ($request->major_id) {
            $query->whereHas('form', function ($q) use ($request) {
                $q->where('major_degree_level_id', $request->major_id);
            });
        }

        $evaluations = $query->latest()->paginate(10);

        $teachers = Teacher::with('userInformation')->get()->map(fn($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->full_name ?? $t->code,
        ]);
        $shifts = StudyShift::all();
        $majors = \App\Models\Educational\Structure\Major::all();

        return Inertia::render('Educational/Evaluation/Index', [
            'evaluations' => $evaluations,
            'filters' => $request->only(['teacher_id', 'study_shift_id', 'major_id']),
            'teachers' => $teachers,
            'shifts' => $shifts,
            'majors' => $majors,
        ]);
    }
}
