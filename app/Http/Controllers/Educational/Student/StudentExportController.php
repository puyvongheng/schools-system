<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use Illuminate\Http\Request;
use App\Services\PdfService;
use Mpdf\Mpdf;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentExportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.students.view', only: ['studentProfilePdf', 'idCard']),
        ];
    }
    public function studentProfilePdf($studentId)
    {
        $student = Student::with([
            'userInformation.user',
            'userInformation.birthAddress',
            'userInformation.currentAddress',
            'userInformation.mom',
            'userInformation.dad',
            'enrollments.curriculum.majorDegreeLevel.major',
            'enrollments.curriculum.academicYear'
        ])->findOrFail($studentId);

        $html = view('Educational.pdf.student.profile-pdf', compact('student'))->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4',
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output("student-{$studentId}-profile.pdf", 'I');
    }

    public function idCard(Request $request)
    {
        if ($request->filled('student_enrollment_id')) {
            $enrollment = StudentEnrollment::with([
                'student.userInformation',
                'curriculum.majorDegreeLevel.major.department.faculty',
                'curriculum.academicYear',
            ])->findOrFail($request->student_enrollment_id);

            $student = $enrollment->student;
            return view('id-card', compact('student', 'enrollment'));
        }

        abort(400, 'Please provide a student_enrollment_id.');
    }
}
