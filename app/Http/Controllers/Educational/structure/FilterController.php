<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\DegreeLevel;
use App\Models\Educational\Faculty;
use App\Models\Educational\Department;
use App\Models\Educational\Major;
use App\Models\Educational\MajorPricing;
use App\Models\Educational\MajorDegreeLevel;

class FilterController extends Controller
{
    /**
     * 1️⃣ Get Academic Years by School
     */
    public function getAcademicYears($school_id)
    {
        $years = AcademicYear::where('school_id', $school_id)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($years);
    }

    /**
     * 2️⃣ Get ALL Degree Levels
     */
    public function getDegreeLevels()
    {
        return DegreeLevel::orderBy('id', 'asc')->get();
    }

    /**
     * 3️⃣ Get Faculties by Education Level
     */
    // public function getFaculties($education_level_id)
    // {
    //     $faculties = Faculty::where('education_level_id', $education_level_id)
    //         ->orderBy('id', 'asc')
    //         ->get();

    //     return response()->json($faculties);
    // }

    public function getFaculties($school_id)
    {
        $faculties = Faculty::where('school_id', $school_id)
            ->orderBy('name')
            ->get();

        return response()->json($faculties);
    }

    /**
     * 4️⃣ Get Departments by Faculty
     */
    public function getDepartments($faculty_id)
    {
        $departments = Department::where('faculty_id', $faculty_id)
            ->orderBy('name')
            ->get();

        return response()->json($departments);
    }

    /**
     * 5️⃣ Get Majors by Department
     */
    public function getMajors($department_id)
    {
        $majors = Major::where('department_id', $department_id)
            ->orderBy('name')
            ->get();

        return response()->json($majors);
    }




    public function getMajorDegreeLevels($major_id)
    {
        $levels = MajorDegreeLevel::where('major_id', $major_id)
            ->where('is_active', true)
            ->with('degreeLevel')
            ->orderBy('degree_level_id')
            ->get();

        return response()->json($levels);
    }


    /**
     * 6️⃣ Get Major Pricing 
     * Required: academic_year_id, major_id, degree_level_id, student_type
     */
    // public function getMajorPricing(Request $request)
    // {
    //     $validated = $request->validate([
    //         'academic_year_id'        => 'required|integer',
    //         'major_degree_level_id'   => 'required|integer',
    //         'student_type'            => 'required|string',
    //     ]);

    //     $pricing = MajorPricing::where('academic_year_id', $validated['academic_year_id'])
    //         ->where('major_degree_level_id', $validated['major_degree_level_id'])
    //         ->where('student_type', $validated['student_type'])
    //         ->orderBy('id', 'DESC')
    //         ->first();

    //     if (!$pricing) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'No pricing found for selected academic year, degree level, and student type.',
    //         ], 404);
    //     }

    //     return response()->json([
    //         'success' => true,
    //         'data' => $pricing
    //     ]);
    // }






    public function getMajorPricing(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id'        => 'required|integer',
            'major_degree_level_id'   => 'required|integer',
            'student_type'            => 'required|string',
        ]);

        $pricing = MajorPricing::with([
            'majorDegreeLevel',
            'majorDegreeLevel.major',
            'majorDegreeLevel.major.department',
            'majorDegreeLevel.major.department.faculty',
            'majorDegreeLevel.degreeLevel'
        ])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('major_degree_level_id', $validated['major_degree_level_id'])
            ->where('student_type', $validated['student_type'])
            ->orderBy('id', 'DESC')
            ->first();

        if (!$pricing) {
            return response()->json([
                'success' => false,
                'message' => 'No pricing found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pricing
        ]);
    }
}
