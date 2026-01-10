<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\{
    AcademicYear,
    Semester,
    StudentEnrollment,
    Student
};
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentExplorerController extends Controller
{
    public function explorer(Request $request)
    {
        $items = [];
        $students = [];
        $breadcrumb = [];


 

        /* =====================================================
         | ROOT → Academic Years
         ===================================================== */
        if (!$request->academic_year) {


       

            $items = AcademicYear::orderBy('id', 'desc')->get()->map(fn($y) => [
                'id' => $y->id,
                'label' => $y->name,
                'type' => 'academic_year',
            ]);
        }

        /* =====================================================
         | Academic Year → Semesters (UI ONLY)
         ===================================================== */
        if ($request->academic_year && !$request->semester) {
            $breadcrumb[] = ['label' => 'Academic Year ' . $request->academic_year];

            $items = Semester::where('academic_year_id', $request->academic_year)
                ->orderBy('id')
                ->get()
                ->map(fn($s) => [
                    'id' => $s->id,
                    'label' => $s->name,
                    'type' => 'semester',
                ]);
        }

        /* =====================================================
         | Semester → Majors (NO semester filter)
         ===================================================== */
        if ($request->academic_year && $request->semester && !$request->major) {
            $breadcrumb[] = ['label' => 'Academic Year ' . $request->academic_year];
            $breadcrumb[] = ['label' => 'Semester ' . $request->semester];

            $items = StudentEnrollment::where('academic_year_id', $request->academic_year)
                ->with('major:id,name')
                ->get()

                ->pluck('major')
                ->filter()      

                ->unique('id')
                ->values()

                ->map(fn($m) => [
                    'id' => $m->id,
                    'label' => $m->name,
                    'type' => 'major',
                ]);


        }

        /* =====================================================
         | Major → Year Levels
         ===================================================== */
        if ($request->academic_year && $request->major && !$request->year_level) {
            $breadcrumb[] = ['label' => 'Academic Year ' . $request->academic_year];
            if ($request->semester) {
                $breadcrumb[] = ['label' => 'Semester ' . $request->semester];
            }
            $breadcrumb[] = ['label' => 'Major ' . $request->major];

            $items = StudentEnrollment::where([
                'academic_year_id' => $request->academic_year,
                'major_id' => $request->major,
            ])
                ->select('year_level')
                ->distinct()
                ->orderBy('year_level')
                ->get()
                ->map(fn($y) => [
                    'id' => $y->year_level,
                    'label' => 'Year ' . $y->year_level,
                    'type' => 'year_level',
                ]);
        }

        /* =====================================================
         | Year Level → Shifts
         ===================================================== */
        if ($request->academic_year && $request->major && $request->year_level && !$request->shift) {
            $breadcrumb[] = ['label' => 'Academic Year ' . $request->academic_year];

            if ($request->semester) {
                $breadcrumb[] = ['label' => 'Semester ' . $request->semester];


            }


            $breadcrumb[] = ['label' => 'Major ' . $request->major];
            $breadcrumb[] = ['label' => 'Year ' . $request->year_level];

            $items = StudentEnrollment::where([
                'academic_year_id' => $request->academic_year,
                'major_id' => $request->major,
                'year_level' => $request->year_level,
            ])
                ->with('shift:id,name_kh')
                ->get()
                ->pluck('shift')
                ->unique('id')
                ->values()
                ->map(fn($s) => [
                    'id' => $s->id,
                    'label' => $s->name_kh,
                    'type' => 'shift',
                ]);
        }

        /* =====================================================
         | Shift → Students
         ===================================================== */
        if ($request->academic_year && $request->major && $request->year_level && $request->shift) {


            $breadcrumb[] = ['label' => 'Academic Year ' . $request->academic_year];

            if ($request->semester) {
                $breadcrumb[] = ['label' => 'Semester ' . $request->semester];
            }

            $breadcrumb[] = ['label' => 'Major ' . $request->major];
            $breadcrumb[] = ['label' => 'Year ' . $request->year_level];
            $breadcrumb[] = ['label' => 'Shift ' . $request->shift];




            $students = Student::whereHas('enrollments', function ($q) use ($request,) {
                $q->where([
                    'academic_year_id' => $request->academic_year,
                    'major_id' => $request->major,
                    'year_level' => $request->year_level,
                    'shift_id' => $request->shift,

                ]);
            })
                ->with('userInformation:id,first_name,last_name,avatar')
                ->get()
                ->map(fn($s) => [
                    'id' => $s->id,
                    'code' => $s->code,
                    'avatar' => $s->userInformation->avatar
                        ? asset('storage/' . $s->userInformation->avatar)
                        : asset('images/default-avatar.png'),
                    'name' => $s->userInformation->first_name . ' ' . $s->userInformation->last_name,
                ]);
        }


        $generationId = \App\Models\Educational\AcademicYear::where(
            'academic_year_id',
            $request->academic_year
        )->orderBy('id', 'desc') // or asc, your choice
            ->value('id');

        return Inertia::render('Educational/Student/StudentExplorer', [
            'items' => $items,
            'students' => $students,
            'breadcrumb' => $breadcrumb,

            'filters' => [
                'academic_year' => $request->academic_year,
                'semester'      => $request->semester, // UI only
                'generation_id' => $generationId,       // AUTO
                'major'         => $request->major,
                'year_level'    => $request->year_level,
                'shift'         => $request->shift,
            ],
        ]);
    }
}
