<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class CalendarDiagramController extends Controller
{
    /**
     * Display a visual diagram of Academic Years and Semesters.
     */
    public function index()
    {
        $academicYears = Cache::remember('calendar_structure_diagram', 1800, function () {
            return AcademicYear::select('id', 'name', 'start_date', 'end_date', 'status', 'generations')
                ->with(['semesters' => function($q) {
                    $q->select('id', 'name', 'academic_year_id', 'start_date', 'end_date', 'status');
                }])
                ->orderBy('start_date', 'desc')
                ->get();
        });

        return Inertia::render('Educational/Calendar/Diagram', [
            'academicYears' => $academicYears
        ]);
    }
}
