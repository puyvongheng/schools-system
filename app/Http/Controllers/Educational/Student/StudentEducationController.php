<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\StudentEducation;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentEducationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.students.view', only: ['show']),
            new Middleware('permission:academic.students.edit', only: ['update']),
        ];
    }

    public function show($studentId)
    {
        $education = StudentEducation::where('student_id', $studentId)->first();

        return response()->json([
            'success' => true,
            'data' => $education,
        ]);
    }

    public function update(Request $request, $studentId)
    {
        $data = $request->validate([
            'high_school_name' => 'required|string|max:255',
            'high_school_year' => 'required|digits:4',
            'diploma_no'       => 'nullable|string|max:100',
            'diploma_grade'    => 'nullable|string|max:50',
        ]);

        $education = StudentEducation::updateOrCreate(
            ['student_id' => $studentId],
            $data
        );

        return response()->json([
            'success' => true,
            'data' => $education,
            'message' => 'ព័ត៌មានការសិក្សាត្រូវបានរក្សាទុកដោយជោគជ័យ!',
        ]);
    }
}
