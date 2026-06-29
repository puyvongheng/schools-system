<?php

namespace App\Http\Controllers\Educational\Student\Registration\Enrollment;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\StudentEnrollment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentEnrollmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.registrations.view', only: ['showEnrollment', 'history']),
            new Middleware('permission:academic.registrations.create', only: ['enrollStudent']),
            new Middleware('permission:academic.registrations.edit', only: ['updateStatus', 'updateRemarks']),
            new Middleware('permission:academic.registrations.delete', only: ['removeEnrollment']),
        ];
    }

    public function history($id)
    {
        try {
            $student = \App\Models\Educational\Student\Student::with([
                'enrollments.curriculum.academicYear',
                'enrollments.curriculum.semester',
                'enrollments.curriculum.generation',
                'enrollments.curriculum.studyShift',
                'enrollments.curriculum.majorDegreeLevel.major',
                'enrollments.curriculum.majorDegreeLevel.degreeLevel',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'student' => $student,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញប្រវត្តិចុះឈ្មោះសិស្សទេ',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    public function showEnrollment($id)
    {
        try {
            $enrollment = StudentEnrollment::with([
                'curriculum.semester',
                'curriculum.majorDegreeLevel.major',
            ])->findOrFail($id);

            // 📅 ទាញយកថ្ងៃខែពី Semester
            $semester = $enrollment->curriculum->semester;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'tuition_fee' => 0.0,
                    'final_fee' => 0.0,
                    'total_due' => 0.0,
                    'total_paid' => 0.0,
                    'remaining_balance' => 0.0,
                    'status' => $enrollment->status,
                    'semester' => $semester,
                    'last_payment' => null,
                    'payment_history' => [],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'រកមិនឃើញព័ត៌មានវគ្គសិក្សា',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    public function enrollStudent(Request $request)
    {
        $validated = $request->validate([
            'registration_id' => 'required|integer',
            'curriculum_id' => 'required|exists:curriculums,id',
        ]);

        try {
            // registration_id maps to an enrollment ID in our virtual registrations logic
            $enrollment = StudentEnrollment::findOrFail($validated['registration_id']);
            $studentId = $enrollment->student_id;
            
            $regMajorDegreeLevelId = $enrollment->curriculum?->major_degree_level_id;
            $regAcademicYearId = $enrollment->curriculum?->academic_year_id ?? $enrollment->academic_year_id;
            $regYearLevel = $enrollment->curriculum?->year_level ?? 1;

            $cur = Curriculum::findOrFail($validated['curriculum_id']);

            // 1. Check Matching (Major, Academic Year, Year Level)
            if ($regMajorDegreeLevelId != $cur->major_degree_level_id) {
                return response()->json(['success' => false, 'message' => 'ជំនាញរបស់សិស្ស និងថ្នាក់នេះមិនត្រូវគ្នាទេ ❌'], 400);
            }
            if ($regAcademicYearId != $cur->academic_year_id) {
                return response()->json(['success' => false, 'message' => 'ឆ្នាំសិក្សារបស់សិស្ស និងថ្នាក់នេះមិនត្រូវគ្នាទេ ❌'], 400);
            }
            if ($regYearLevel && $cur->year_level && $regYearLevel != $cur->year_level) {
                return response()->json(['success' => false, 'message' => 'កម្រិតឆ្នាំសិក្សាមិនត្រូវគ្នាទេ ❌'], 400);
            }
            // 2. Check Capacity
            if ($cur->isFull()) {
                return response()->json(['success' => false, 'message' => 'ថ្នាក់នេះបានពេញហើយ មិនអាចបញ្ចូលសិស្សបន្ថែមបានទេ ❌'], 400);
            }

            // 3. Check Semester Progression (តាមរយៈ Semester Name)
            $latestEnrollment = StudentEnrollment::where('student_id', $studentId)
                ->whereHas('curriculum', function ($q) use ($regMajorDegreeLevelId, $regAcademicYearId, $regYearLevel) {
                    $q->where('major_degree_level_id', $regMajorDegreeLevelId)
                        ->where('academic_year_id', $regAcademicYearId)
                        ->where('year_level', $regYearLevel);
                })
                ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
                ->join('academic_semesters', 'curriculums.semester_id', '=', 'academic_semesters.id')
                ->orderBy('academic_semesters.name', 'desc')
                ->select('student_enrollments.*', 'academic_semesters.name as sem_name')
                ->first();

            if ($latestEnrollment) {
                $newSemester = $cur->semester;

                if ($newSemester) {
                    if ($newSemester->name <= $latestEnrollment->sem_name) {
                        return response()->json([
                            'success' => false,
                            'message' => "សិស្សធ្លាប់មានប្រវត្តិចុះឈ្មោះក្នុង \"{$latestEnrollment->sem_name}\" រួចហើយ。 សម្រាប់ការចុះឈ្មោះថ្មី ត្រូវតែជាឆមាសដែលខ្ពស់ជាងនេះ (ដូចជា ឆមាសបន្ទាប់ ឬ Summer)។ ❌",
                        ], 400);
                    }
                }
            }

            // Using updateOrCreate ensures we don't have duplicate enrollment records for same student/class
            $newEnrollment = StudentEnrollment::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'curriculum_id' => $cur->id,
                ],
                [
                    'academic_year_id' => $regAcademicYearId,
                    'semester_id' => $cur->semester_id,
                    'status' => 'active',
                ]
            );

            return response()->json(['success' => true, 'message' => 'បានបញ្ចូលសិស្សទៅក្នុងថ្នាក់ជោគជ័យ ✅']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string',
        ]);

        try {
            $enrollment = StudentEnrollment::findOrFail($id);
            $enrollment->update($validated);

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពជោគជ័យ ✅']);
            }
            return back()->with('success', 'Status updated successfully');
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateRemarks(Request $request, $id)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string',
        ]);

        try {
            $enrollment = StudentEnrollment::findOrFail($id);
            $enrollment->update($validated);

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពមតិយោបល់ជោគជ័យ ✅']);
            }
            return back()->with('success', 'Remarks updated successfully');
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeEnrollment(Request $request, $id)
    {
        try {
            StudentEnrollment::deleteEnrollment($id);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Enrollment deleted successfully ✅'
                ]);
            }

            return back()->with(
                'success',
                'Enrollment deleted successfully'
            );
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function bulkRemoveClass(Request $request)
    {
        $validated = $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'shift_id' => 'required|exists:academic_study_shifts,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'year_level' => 'required|integer',
            'generation_id' => 'nullable|exists:academic_years,id',
        ]);

        try {
            $curriculum = Curriculum::where('major_degree_level_id', $validated['major_degree_level_id'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->where('semester_id', $validated['semester_id'])
                ->where('shift_id', $validated['shift_id'])
                ->where('year_level', $validated['year_level'])
                ->when($validated['generation_id'] ?? null, fn ($q, $gId) => $q->where('generation_id', $gId))
                ->first();

            if (! $curriculum) {
                return response()->json(['success' => false, 'message' => 'រកមិនឃើញថ្នាក់សិក្សានេះទេ ❌'], 404);
            }

            $enrollments = StudentEnrollment::whereIn('student_id', $validated['student_ids'])
                ->where('curriculum_id', $curriculum->id)
                ->get();

            if ($enrollments->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'មិនមានសិស្សដែលបានជ្រើសរើសនៅក្នុងថ្នាក់នេះទេ ⚠️'], 400);
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($enrollments) {
                foreach ($enrollments as $enrollment) {
                    StudentEnrollment::deleteEnrollment($enrollment->id);
                }
            });

            return response()->json(['success' => true, 'message' => 'បានដកសិស្សចេញពីថ្នាក់ដោយជោគជ័យ ✅']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
