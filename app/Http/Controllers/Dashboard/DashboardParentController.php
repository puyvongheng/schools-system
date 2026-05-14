<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DashboardParentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('role:Parent'),
        ];
    }
    public function index()
    {
        $user = Auth::user();
        $parentUserInfo = $user->userInformation;
        
        $children = collect();
        if ($parentUserInfo) {
            $children = \App\Models\Educational\Student\Student::with([
                'userInformation', 
                'academicYear',
                'latestEnrollment.curriculum.majorDegreeLevel.major',
                'latestEnrollment.curriculum.studyShift',
                'latestEnrollment.semester'
            ])
            ->whereHas('userInformation', function ($query) use ($parentUserInfo) {
                $query->where('mom_user_information_id', $parentUserInfo->id)
                      ->orWhere('dad_user_information_id', $parentUserInfo->id);
            })->get()
            ->map(function ($student) {
                // Calculation logic (simplified for dashboard)
                $absentCount = \App\Models\Educational\Student\StudentAttendance::where('student_id', $student->id)->where('status', 'absent')->count();
                $totalAttendance = \App\Models\Educational\Student\StudentAttendance::where('student_id', $student->id)->count();
                $attendancePerc = $totalAttendance > 0 ? round((($totalAttendance - $absentCount) / $totalAttendance) * 100) : 100;

                $avgScore = \App\Models\Educational\Score\Score::whereHas('studentEnrollment', function($q) use ($student) {
                    $q->where('student_id', $student->id);
                })->avg('score') ?? 0;

                $totalFee = \App\Models\Educational\Student\StudentRegistration::where('student_id', $student->id)->sum('final_fee');
                $paidFee = \App\Models\Educational\Student\StudentPayment::where('student_id', $student->id)->where('verify_status', 'verified')->sum('amount_paid');
                $unpaid = max(0, $totalFee - $paidFee);

                return [
                    'id' => $student->id,
                    'code' => $student->code,
                    'name' => optional($student->userInformation)->full_name,
                    'latin_name' => optional($student->userInformation)->full_latin_name,
                    'gender' => optional($student->userInformation)->gender,
                    'dob' => optional($student->userInformation)->dob,
                    'phone' => optional($student->userInformation)->phone,
                    'avatar' => optional($student->userInformation)->avatar,
                    'academic_year' => optional($student->academicYear)->name,
                    'major' => $student->latestEnrollment?->major?->name ?? '----------',
                    'semester_name' => $student->latestEnrollment?->semester?->name ?? '----------',
                    'shift' => $student->latestEnrollment?->shift?->name ?? '----------',
                    'status' => $student->status,
                    'attendance_percentage' => $attendancePerc,
                    'average_score' => number_format($avgScore, 2),
                    'unpaid_balance' => $unpaid > 0 ? '$' . number_format($unpaid, 2) : 0,
                ];
            });
        }

        return Inertia::render('Dashboard/DashboardParent', [
            'user' => $user,
            'children' => $children,
        ]);
    }
}
