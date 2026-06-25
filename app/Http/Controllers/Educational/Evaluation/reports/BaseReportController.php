<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BaseReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluations.view', only: ['index', 'comparison', 'teacherRanking', 'teacherAnalysis', 'export', 'exportRanking', 'exportComparison']),
        ];
    }

    protected function getAuthorizedFacultyId($requestedFacultyId)
    {
        $user = auth()->user();

        // Admin and users with bypass permission can see everything
        if ($user->can('evaluations.evaluations.bypass_faculty_filter')) {
            return $requestedFacultyId;
        }

        // Teachers are restricted to their own faculty
        $teacher = $user->teacher;
        if ($teacher && $teacher->faculty_id) {
            return $teacher->faculty_id;
        }

        // Default to requested if no specific restriction found
        return $requestedFacultyId;
    }

    protected function calculateGrade($avg)
    {
        if ($avg <= 0) {
            return 'No Data';
        }
        if ($avg >= 4.5) {
            return 'Excellent (A)';
        }
        if ($avg >= 4.0) {
            return 'Very Good (B)';
        }
        if ($avg >= 3.0) {
            return 'Good (C)';
        }
        if ($avg >= 2.0) {
            return 'Fair (D)';
        }

        return 'Poor (E/F)';
    }

    protected function getGradeColor($avg)
    {
        if ($avg <= 0) {
            return 'default';
        }
        if ($avg >= 4.5) {
            return 'success';
        }
        if ($avg >= 4.0) {
            return 'processing';
        }
        if ($avg >= 3.0) {
            return 'warning';
        }

        return 'error';
    }
}
