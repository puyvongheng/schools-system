<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class DashboardParentController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $parentUserInfo = $user->userInformation;
        
        $children = collect();
        if ($parentUserInfo) {
            $children = \App\Models\Educational\Student\Student::with([
                'userInformation', 
                'academicYear',
                'latestEnrollment.major',
                'latestEnrollment.shift'
            ])
            ->whereHas('userInformation', function ($query) use ($parentUserInfo) {
                $query->where('mom_user_information_id', $parentUserInfo->id)
                      ->orWhere('dad_user_information_id', $parentUserInfo->id);
            })->get()
            ->map(function ($student) {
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
                    'major' => optional(optional($student->latestEnrollment)->major)->name,
                    'shift' => optional(optional($student->latestEnrollment)->shift)->name,
                    'status' => $student->status,
                ];
            });
        }

        return Inertia::render('Dashboard/DashboardParent', [
            'user' => $user,
            'children' => $children,
        ]);
    }
}
