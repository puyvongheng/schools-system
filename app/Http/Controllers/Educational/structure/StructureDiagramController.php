<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Faculty;
use App\Models\Educational\Department;
use App\Models\Educational\Major;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\Subject;
use Inertia\Inertia;

use Illuminate\Support\Facades\Cache;

class StructureDiagramController extends Controller
{
    /**
     * Get the full academic structure hierarchy.
     * Optimized with column selection and caching.
     */
    public function index()
    {
        // Cache the structure for 30 minutes to boost performance
        // If data changes, the cache can be cleared or will expire naturally
        $faculties = Cache::remember('academic_structure_diagram', 1800, function () {
            return Faculty::select('id', 'name')
                ->with([
                    'departments' => function ($query) {
                        $query->select('id', 'name', 'faculty_id');
                    },
                    'departments.majors' => function ($query) {
                        $query->select('id', 'name', 'department_id');
                    },
                    'departments.majors.majorDegreeLevel' => function ($query) {
                        $query->select('id', 'major_id', 'degree_level_id');
                    },
                    'departments.majors.majorDegreeLevel.degreeLevel' => function ($query) {
                        $query->select('id', 'name');
                    },
                    'departments.majors.subjects' => function ($query) {
                        $query->select('id', 'name', 'major_id');
                    }
                ])
                ->get();
        });

        return Inertia::render('Educational/Structure/Diagram', [
            'faculties' => $faculties
        ]);
    }
}
