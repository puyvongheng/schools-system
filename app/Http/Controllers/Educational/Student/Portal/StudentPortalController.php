<?php

namespace App\Http\Controllers\Educational\Student\Portal;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\StudentRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class StudentPortalController extends Controller
{
    public function studentHome()
    {
        $user = Auth::user();
        if (! $user || ! $user->student) {
            abort(403, 'Student access required.');
        }

        $student = $user->student;

        return Inertia::render('students/studentsee', [
            'financials' => [
                'wallet_balance' => 0.0,
                'total_paid' => 0.0,
                'total_debt' => 0.0,
                'total_fee' => 0.0,
                'paid_percentage' => 0,
            ],
            'student' => $student->load('userInformation'),
        ]);
    }

    public function myTranscript(Request $request)
    {
        $user = auth()->user();
        $student = $user->student;
        if (! $student) {
            return redirect()->back()->with('error', 'Student record not found.');
        }

        $enrollments = $student->enrollments()->with(['curriculum.academicYear', 'curriculum.semester'])->get();

        $academicHistory = $enrollments->map(function ($enrollment) {
            $semester = $enrollment->curriculum->semester;
            $avg = \App\Models\Educational\Score\Score::calculateSemesterAverage($enrollment->id, $semester->id);

            return [
                'academic_year' => $enrollment->curriculum->academicYear->name,
                'semester' => $semester->name,
                'year_level' => $enrollment->curriculum->year_level,
                'average' => $avg,
                'status' => $avg >= 50 ? 'Passed' : 'Needs Improvement',
            ];
        });

        return Inertia::render('students/MyTranscript', [
            'history' => $academicHistory,
            'student' => $student->load('userInformation'),
        ]);
    }

    public function apiMyTranscript()
    {
        $user = auth()->user();
        $student = $user->student;
        if (! $student) {
            return response()->json(['error' => 'Student record not found'], 403);
        }

        $enrollments = $student->enrollments()->with(['curriculum.academicYear', 'curriculum.semester'])->get();

        $history = $enrollments->map(function ($enrollment) {
            $semester = $enrollment->curriculum->semester;

            return [
                'id' => $enrollment->id,
                'academic_year' => $enrollment->curriculum->academicYear->name,
                'semester' => $semester->name,
                'year_level' => $enrollment->curriculum->year_level,
                'average' => \App\Models\Educational\Score\Score::calculateSemesterAverage($enrollment->id, $semester->id),
            ];
        });

        return response()->json(['history' => $history]);
    }
}
