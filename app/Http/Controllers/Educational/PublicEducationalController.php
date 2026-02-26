<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Faculty;
use App\Models\Educational\Teacher;
use App\Models\Educational\Department;
use App\Models\Educational\Major;
use Inertia\Inertia;
use Illuminate\Http\Request;

class PublicEducationalController extends Controller
{
   
    public function majors()
    {
        $faculties = Faculty::with(['departments.majors'])->get();

        return Inertia::render('Public/Educational/Majors', [
            'faculties' => $faculties
        ]);
    }

    public function teachers()
    {
        $teachers = Teacher::with(['userInformation', 'subjects']) ->get()->groupBy('position');
        $hierarchyOrder = ['principal', 'vice_principal', 'head_of_department', 'teacher'];
        $groupedTeachers = [];
        foreach ($hierarchyOrder as $pos) {
            if (isset($teachers[$pos])) {
                $groupedTeachers[$pos] = $teachers[$pos];
            }
        }
        return Inertia::render('Public/Educational/Teachers', [
            'groupedTeachers' => $groupedTeachers
        ]);
    }
}
