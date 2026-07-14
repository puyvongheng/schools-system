<?php

namespace App\Traits;

use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Teacher\TeacherPosition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait HasFacultyFilters
{
    /**
     * Set default faculty filter if not provided
     */
    protected function setDefaultFacultyFilter(Request $request): Request
    {
        // បើមាន faculty_id ក្នុង request រួចហើយ មិនបាច់ធ្វើអ្វីទេ
        if ($request->has('faculty_id')) {
            return $request;
        }

        $user = Auth::user();
        if (! $user) {
            return $request;
        }

        // ១. ករណីជា Teacher Profile (មិនថាជាគ្រូធម្មតា ឬអ្នកគ្រប់គ្រងទេ)
        if ($user->teacher) {
            $teacher = $user->teacher;
            $facultyId = $user->faculty_id ?? $teacher->department?->faculty_id;

            // កំណត់ Filter សម្រាប់គ្រូធម្មតា (Teacher)
            if ($teacher->position === TeacherPosition::Teacher) {
                $request->merge([
                    'faculty_id' => $facultyId,
                    'department_id' => $teacher->departments_id,
                ]);

                return $request;
            }

            // កំណត់ Filter សម្រាប់អ្នកគ្រប់គ្រង (Management - មហាវិទ្យាល័យ ឬ ដេប៉ាតឺម៉ង់)
            if ($teacher->position === TeacherPosition::Management) {
                if ($user->faculty_id || $teacher->department) {
                    $request->merge([
                        'faculty_id' => $facultyId,
                        'department_id' => $teacher->departments_id,
                    ]);

                    return $request;
                }
            }
        }

        // ២. ករណី User ធម្មតាដែលមានភ្ជាប់ជាមួយ faculty_id
        if ($user->faculty_id) {
            $request->merge([
                'faculty_id' => $user->faculty_id,
            ]);
        }

        return $request;
    }

    /**
     * Get authorized faculties list based on user role, position, and permissions
     */
    protected function getAuthorizedFaculties()
    {
        $user = Auth::user();
        if (! $user) {
            return Faculty::getCachedList();
        }

        // បើជាគ្រូ ទាញយក Faculty របស់គាត់
        if ($user->teacher) {
            $facultyId = $user->faculty_id ?? $user->teacher->department?->faculty_id;
            if ($facultyId) {
                return Faculty::where('id', $facultyId)->select('id', 'name')->get();
            }
        }

        // បើជា User ធម្មតាដែលមិនអាច Bypass បាន
        if (! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            return Faculty::where('id', $user->faculty_id)->select('id', 'name')->get();
        }

        // Admin ឬអ្នកមាន Permission អាចឃើញទាំងអស់
        return Faculty::getCachedList();
    }

    /**
     * Get departments filtered by faculty_id, and restricted if regular teacher
     */
    protected function getFilteredDepartments(?int $facultyId)
    {
        $departmentsQuery = Department::select('id', 'name', 'faculty_id');

        if ($facultyId) {
            $departmentsQuery->where('faculty_id', $facultyId);
        }
        $user = Auth::user();
        if ($user && $user->teacher) {
            $teacher = $user->teacher;
            // គ្រូធម្មតា ឃើញតែដេប៉ាតឺម៉ង់ខ្លួនឯងប៉ុណ្ណោះ

            if ($teacher->position === TeacherPosition::Management && ! $user->faculty_id) {
                $departmentsQuery->where('id', $teacher->departments_id);
            }

            if ($teacher->position === TeacherPosition::Teacher) {
                $departmentsQuery->where('id', $teacher->departments_id);
            }

        }

        return $departmentsQuery->orderBy('name')->get();
    }
}
