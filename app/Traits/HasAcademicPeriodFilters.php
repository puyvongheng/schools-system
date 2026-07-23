<?php

namespace App\Traits;

use App\Models\Educational\Calendar\AcademicYear;
use Illuminate\Http\Request;

trait HasAcademicPeriodFilters
{
    /**
     * Set default academic year and semester filters if not provided
     */
    protected function setDefaultAcademicPeriodFilters(Request $request): Request
    {
        // បើមានទាំង academic_year_id និង semester_id រួចហើយ មិនបាច់ធ្វើអ្វីទេ
        if ($request->has('academic_year_id') && $request->has('semester_id')) {
            return $request;

        }
        $academicYearId = $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');
        // ១. ស្វែងរក Academic Year បច្ចុប្បន្នដោយប្រើ Method ពី Model ផ្ទាល់
        if (! $request->has('academic_year_id')) {
            $currentAcademicYear = AcademicYear::currentYear();
            // Fallback: បើថ្ងៃនេះមិនចំឆ្នាំសិក្សាណាមួយទេ ឱ្យយកឆ្នាំដែលបង្កើតចុងក្រោយគេបង្អស់
            if (! $currentAcademicYear) {
                $currentAcademicYear = AcademicYear::active()->
                    orderBy('start_date', 'desc')->first();
            }
            $academicYearId = $currentAcademicYear->id ?? null;
            // ទុកសម្រាប់ទាញយក Semester ក្នុងករណីដែលកូដត្រូវការរក Semester ជំនួស
            $targetYearModel = $currentAcademicYear;
        } else {
            // បើ Request មាន academic_year_id ស្រាប់ តែគ្មាន semester_id ត្រូវទៅរក Model នោះដើម្បីយកមកទាញ Semester
            $targetYearModel = AcademicYear::find($academicYearId);
        }
        // ២. ស្វែងរក Semester (ប្រើការតម្រៀបតាមឈ្មោះ 'desc' ដើម្បីបានឆមាសទី ២ មុនគេ)
        if (! $request->has('semester_id') && $targetYearModel) {
            $currentSemester = $targetYearModel->semesters()
                ->active()
                ->orderBy('name', 'desc')
                ->first();
            $semesterId = $currentSemester->id ?? null;
        }

        // ៣. បញ្ចូលតម្លៃ Default ទៅក្នុង Request
        $request->merge([
            'academic_year_id' => $academicYearId,
            'semester_id' => $semesterId,
        ]);

        return $request;
    }
}
