<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Enums\EvaluatorType;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Teacher\Teacher;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeacherRankingReportController extends BaseReportController
{
    use HasAcademicPeriodFilters;

    public function getComputedTeacherRankings($academicYearId, $semesterId, $facultyId, $departmentId = null)
    {
        $teacherQuery = Teacher::query();
        if ($departmentId) {
            $teacherQuery->where('departments_id', $departmentId);
        } elseif ($facultyId) {
            $teacherQuery->whereHas('department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        $validTeacherIds = ($departmentId || $facultyId) ? $teacherQuery->pluck('id') : collect();

        // ១. បង្កើត Subquery ដើម្បីរកចំនួនគ្រូសរុបក្នុង Form នីមួយៗ (ការពារការបូក Response លើស)
        $formTeacherCounts = DB::table('evaluation_form_teachers')
            ->select('form_id', DB::raw('COUNT(teacher_id) as total_teachers'))
            ->groupBy('form_id');

        // ២. ទាញយកមូលដ្ឋានទិន្នន័យ Evaluations (រាប់ចំនួន Response ពិតប្រាកដតាមរូបមន្តចែកនឹងចំនួនគ្រូ)
        $baseEvaluationsQuery = DB::table('evaluations')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->joinSub($formTeacherCounts, 'form_counts', function ($join) {
                $join->on('evaluations.form_id', '=', 'form_counts.form_id');
            });

        if ($academicYearId) {
            $baseEvaluationsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $baseEvaluationsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($departmentId || $facultyId) {
            $baseEvaluationsQuery->whereIn('evaluations.teacher_id', $validTeacherIds);
        }

        $allEvaluations = $baseEvaluationsQuery->select(
            'evaluations.id as evaluation_id',
            'evaluations.teacher_id',
            'evaluation_forms.id as ef_id', // <-- បាន Fix រួចរាល់ (ប្ដូរពី form_id មក id)
            'evaluation_forms.evaluator_type',
            'form_counts.total_teachers'
        )->get();

        $evaluationIds = $allEvaluations->pluck('evaluation_id')->toArray();

        // ៣. ទាញយកមធ្យមភាគពិន្ទុពិតប្រាកដចេញពី evaluation_scores (Grouping តាមសន្លឹកនីមួយៗ ការពារ SQL Multiplier)
        $scoresAvgMap = collect();
        if (! empty($evaluationIds)) {
            $scoresAvgMap = DB::table('evaluation_scores')
                ->whereIn('evaluation_id', $evaluationIds)
                ->select('evaluation_id', DB::raw('AVG(score) as avg_score'))
                ->groupBy('evaluation_id')
                ->pluck('avg_score', 'evaluation_id');
        }

        // ៤. គណនា Stat (Responses & Score) សម្រាប់គ្រូម្នាក់ៗ ញែកដាច់រវាង Student និង Management
        $teacherStats = [];

        // ១. ទាញយកតម្លៃ String ពី Enum ចេញមកក្រៅ Loop ទុកមុន (ជួយឱ្យលឿនជាងការហៅ ->value ក្នុង Loop រាប់ពាន់ដង)
        $mgmtValue = EvaluatorType::MANAGEMENT->value;
        $studentValue = EvaluatorType::STUDENT->value;

        foreach ($allEvaluations as $eval) {
            $tId = $eval->teacher_id;
            $type = $eval->evaluator_type;
            $score = $scoresAvgMap->get($eval->evaluation_id) ?: 0;
            // $weight = 1 / $eval->total_teachers;
            $weight = 1;

            // ២. ប្រកាស Array ដើមបើមិនទាន់មាន (សរសេរខ្លីងាយយល់)
            if (! isset($teacherStats[$tId])) {
                $teacherStats[$tId] = [
                    'student_responses' => 0,
                    'student_score_sum' => 0,
                    'student_count' => 0,
                    'management_responses' => 0,
                    'management_score_sum' => 0,
                    'management_count' => 0,
                ];
            }

            // ៣. បំប្លែងតម្លៃចេញពី DB ការពារករណីមានអក្សរធំ-តូច ឬដកឃ្លា
            $cleanType = strtolower(trim($type));

            // ៤. ប្រើ if-elseif-else ជំនួសឱ្យ if ដាច់ៗពីគ្នា (លឿនជាង ព្រោះបើត្រូវមួយហើយ វារំលងមួយទៀតភ្លាម)
            if ($cleanType === strtolower($mgmtValue) || $cleanType === 'management') {
                $teacherStats[$tId]['management_responses'] += $weight;
                if ($score > 0) {
                    $teacherStats[$tId]['management_score_sum'] += $score;
                    $teacherStats[$tId]['management_count']++;
                }
            } elseif ($cleanType === strtolower($studentValue) || $cleanType === 'student') {
                $teacherStats[$tId]['student_responses'] += $weight;
                if ($score > 0) {
                    $teacherStats[$tId]['student_score_sum'] += $score;
                    $teacherStats[$tId]['student_count']++;
                }
            }
        }

        // ៥. ទាញយកសន្លឹក Form ទាំងអស់ដែលពាក់ព័ន្ធនឹងគ្រូ (ទាញទាំង Form ដែលបាន Assign និង Form ដែលធ្លាប់បំពេញជាក់ស្ដែង)
        $assignedTeachersQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->select('evaluation_form_teachers.teacher_id')->distinct();

        if ($academicYearId) {
            $assignedTeachersQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $assignedTeachersQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($departmentId || $facultyId) {
            $assignedTeachersQuery->whereIn('evaluation_form_teachers.teacher_id', $validTeacherIds);
        }

        $allTeacherIds = array_unique(array_merge($assignedTeachersQuery->pluck('teacher_id')->toArray(), array_keys($teacherStats)));
        $teachers = Teacher::with(['userInformation'])->whereIn('id', $allTeacherIds)->get()->keyBy('id');

        // រកមើល Form IDs ទាំងអស់ដែលធ្លាប់មានប្រវត្តបំពេញវាយតម្លៃលើគ្រូទាំងនេះ
        $evaluatedFormIds = DB::table('evaluations')
            ->whereIn('teacher_id', $allTeacherIds)
            ->pluck('form_id')
            ->toArray();

        $formsQuery = EvaluationForm::with([
            'generation',
            'studyShift',
            'majorDegreeLevel.major.department',
            'teachers' => function ($q) use ($allTeacherIds) {
                $q->whereIn('teacher_id', $allTeacherIds);
            },
        ])->where(function ($query) use ($allTeacherIds, $evaluatedFormIds) {
            $query->whereHas('teachers', function ($q) use ($allTeacherIds) {
                $q->whereIn('teacher_id', $allTeacherIds);
            })->orWhereIn('id', $evaluatedFormIds);
        });

        if ($academicYearId) {
            $formsQuery->where('academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $formsQuery->where('semester_id', $semesterId);
        }
        $forms = $formsQuery->get();

        $rankedTeachers = collect();

        foreach ($allTeacherIds as $tId) {
            $t = $teachers->get($tId);
            if (! $t) {
                continue;
            }

            $stat = $teacherStats[$tId] ?? null;

            $studentResponses = $stat ? (int) round($stat['student_responses']) : 0;

            $studentAvg = ($stat && $stat['student_count'] > 0) ? ($stat['student_score_sum'] / $stat['student_count']) : 0;

            $managementResponses = $stat ? (int) round($stat['management_responses']) : 0;

            $managementAvg = ($stat && $stat['management_count'] > 0) ? ($stat['management_score_sum'] / $stat['management_count']) : 0;

            $avg = EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg);

            // ចម្រោះយកតែ Form ណាដែលជារបស់គ្រូបច្ចុប្បន្នក្នុង Loop
            $teacherForms = $forms->filter(function ($f) use ($tId, $evaluatedFormIds) {
                return $f->teachers->contains('id', $tId) || (in_array($f->id, $evaluatedFormIds) && ($f->evaluator_type === 'management' || $f->evaluator_type === EvaluatorType::MANAGEMENT->value));
            });

            $subjects = [];
            $generations = [];
            $yearLevels = [];
            $studyShifts = [];
            $studentLimit = 0;
            $managementLimit = 0;

            foreach ($teacherForms as $f) {
                $teacherPivot = $f->teachers->where('id', $tId)->first();
                if ($teacherPivot && $teacherPivot->pivot && $teacherPivot->pivot->subject_id) {
                    $subj = Subject::find($teacherPivot->pivot->subject_id);
                    if ($subj) {
                        $subjects[] = $subj->name;
                    }
                }
                if ($f->generation) {
                    $generations[] = $f->generation->generations;
                }
                if ($f->year_level) {
                    $yearLevels[] = $f->year_level;
                }
                if ($f->studyShift) {
                    $studyShifts[] = $f->studyShift->name;
                }

                // ឆែកលក្ខខណ្ឌ Limit ដោយប្រើ Enum ត្រឹមត្រូវដើម្បីកុំឲ្យចេញ 0 ទៀត
                if ($f->evaluator_type === EvaluatorType::MANAGEMENT) {
                    $managementLimit += $f->response_limit;
                }

                if ($f->evaluator_type === EvaluatorType::STUDENT) {
                    $studentLimit += $f->response_limit;
                }

            }

            $rankedTeachers->push([
                'id' => $tId,
                'teacher_id' => $tId,
                'form_id' => null,
                'name' => $t->userInformation->full_name ?? $t->code,
                'avatar' => $t->userInformation->avatar ? asset('storage/'.$t->userInformation->avatar) : null,
                'code' => $t->code,
                'subject' => count($subjects) ? implode(', ', array_unique($subjects)) : 'N/A',
                'generation' => count($generations) ? implode(', ', array_unique($generations)) : 'N/A',
                'year_level' => count($yearLevels) ? implode(', ', array_unique($yearLevels)) : 'N/A',
                'study_shift' => count($studyShifts) ? implode(', ', array_unique($studyShifts)) : 'N/A',
                'student_response_count' => $studentResponses,
                'student_limit' => $studentLimit,
                'management_response_count' => $managementResponses,
                'management_limit' => $managementLimit,
                'student_avg' => round($studentAvg, 2),
                'management_avg' => round($managementAvg, 2),
                'avg_score' => (float) $avg,
                'grade' => EvaluationScore::getScoreteacher($avg),
                'grade_color' => EvaluationScore::getGradeColor($avg), // <-- កែសម្រួលត្រង់នេះ (ទាញពណ៌ពី Model ផ្ទាល់)
                //
                //
            ]);
        }

        // ៦. ដំណើរការរៀបចំចំណាត់ថ្នាក់ Ranking (Tie-breaker logic)
        $rankedTeachers = $rankedTeachers->sortByDesc('avg_score')->values();
        $currentRank = 1;
        $currentScore = -1;
        $tieCount = 0;

        $rankedTeachers = $rankedTeachers->map(function ($item, $index) use (&$currentRank, &$currentScore, &$tieCount) {
            if ($item['avg_score'] != $currentScore) {
                $currentRank += $tieCount;
                $tieCount = 1;
                $currentScore = $item['avg_score'];
                if ($index === 0) {
                    $currentRank = 1;
                }
            } else {
                $tieCount++;
            }
            $item['rank'] = $currentRank;

            return $item;
        });

        return $rankedTeachers;
    }

    public function teacherRanking(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);
        $departmentId = $request->department_id ? (int) $request->department_id : null;

        $getRankedTeachers = function () use ($academicYearId, $semesterId, $facultyId, $departmentId) {
            return $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId, $departmentId);
        };

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        $user = auth()->user();

        // ១. ឆែកលក្ខខណ្ឌថាគាត់ជា User ធម្មតាដែលត្រូវលាក់/Filter Faculty មែនទេ
        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            // ចាប់យកតែ Faculty ណាដែលជារបស់គាត់ផ្ទាល់
            $faculties = Faculty::where('id', $user->faculty_id)->select('id', 'name')->get();
        } else {
            // ២. បើគាត់ជា Admin ឬមានសិទ្ធិ Bypass គឺឲ្យឃើញទាំងអស់ (អាចទាញពី Cache រួមបាន)
            $faculties
              = Faculty::getCachedList();
        }

        // Load departments filtered by selected faculty
        $departmentsQuery = \App\Models\Educational\Structure\Department::select('id', 'name', 'faculty_id');
        if ($facultyId) {
            $departmentsQuery->where('faculty_id', $facultyId);
        }
        $departments = $departmentsQuery->orderBy('name')->get();

        return Inertia::render('Educational/Evaluation/Reports/TeacherRanking', [
            'rankedTeachers' => Inertia::defer($getRankedTeachers),
            'academicYears' => $academicYears,

            'semesters' => $semesters,
            'faculties' => $faculties,
            'departments' => $departments,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'faculty_id', 'department_id']),
        ]);
    }

    public function exportRanking(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_rankings_'.date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $rankedTeachers = $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.rankings_report', [
                'teachers' => $rankedTeachers,
                'academicYear' => $academicYearId ? AcademicYear::find($academicYearId)->name : 'All',
                'semester' => $semesterId ? Semester::find($semesterId)->name : 'All',
                'faculty' => $facultyId ? Faculty::find($facultyId)->name : null,
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('ចំណាត់ថ្នាក់គ្រូបង្រៀន');
            $mpdf->WriteHTML($html);

            return $mpdf->Output($filename.'.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherRankingExport(
                $rankedTeachers,
                $academicYearId ? AcademicYear::find($academicYearId)->name : '',
                $semesterId ? Semester::find($semesterId)->name : '',
                $facultyId ? Faculty::find($facultyId)->name : ''
            ),
            $filename.'.'.$format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function exportRankingCombined(Request $request, TeacherAnalysisReportController $analysisController)
    {
        ini_set('memory_limit', '512M');
        ini_set('pcre.backtrack_limit', 50000000);
        set_time_limit(300);

        $filename = 'teacher_rankings_combined_'.date('Y-m-d_His').'.xlsx';

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $rankedTeachers = $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);
        
        $rankedTeachersArray = $rankedTeachers->toArray();
        $teachersData = [];
        
        foreach ($rankedTeachersArray as &$t) {
            $teacher = Teacher::find($t['id']);
            if ($teacher) {
                $teacherName = $t['name'] ?? 'Teacher';
                // Ensure name is safe for sheet name (no special chars like ? * / \ [ ] :)
                $safeName = preg_replace('/[?*\/\\\[\]:]/', '_', $teacherName);
                
                // Add ID to name, e.g. "Sok San_4"
                $sheetNameStr = $safeName . '_' . $teacher->id;
                
                // Max length for Excel sheet name is 31 characters
                if (mb_strlen($sheetNameStr) > 31) {
                    $idLength = mb_strlen((string)$teacher->id) + 1; // +1 for the underscore
                    $allowedNameLength = 31 - $idLength;
                    $safeName = mb_substr($safeName, 0, $allowedNameLength);
                    $sheetNameStr = $safeName . '_' . $teacher->id;
                }
                
                $sheetName = $sheetNameStr;
                $t['sheetName'] = $sheetName;

                $data = $analysisController->getTeacherData($request, $teacher, false);
                $data['sheetName'] = $sheetName;
                
                // Calculate the row for averages exactly as teacher_analysis.blade.php does
                $studentGroups = $data['studentMatrixGroups'] ?? [];
                $managementGroups = $data['managementMatrixGroups'] ?? [];
                $maxGroups = max(count($studentGroups), count($managementGroups));
                $maxGroups = max($maxGroups, 1); // Ensure at least 1 group for empty tables
                
                $currentRow = 4;
                for ($gIndex = 0; $gIndex < $maxGroups; $gIndex++) {
                    $sGroup = $studentGroups[$gIndex] ?? null;
                    $mGroup = $managementGroups[$gIndex] ?? null;
                    $sRows = ($sGroup && isset($sGroup['rows'])) ? $sGroup['rows'] : [];
                    $mRows = ($mGroup && isset($mGroup['rows'])) ? $mGroup['rows'] : [];
                    
                    $sComments = [];
                    foreach ($sRows as $r) {
                        if (!empty($r['comments']['good_points']) || !empty($r['comments']['improvements'])) {
                            $sComments[] = $r['comments'];
                        }
                    }
                    
                    $mComments = [];
                    foreach ($mRows as $r) {
                        if (!empty($r['comments']['good_points']) || !empty($r['comments']['improvements'])) {
                            $mComments[] = $r['comments'];
                        }
                    }
                    
                    $maxDataRows = max(count($sRows), count($mRows), count($sComments), count($mComments));
                    if ($gIndex === 0) {
                        $maxDataRows = max($maxDataRows, count(($sGroup && isset($sGroup['questions'])) ? $sGroup['questions'] : []), count(($mGroup && isset($mGroup['questions'])) ? $mGroup['questions'] : []));
                    }
                    if ($maxDataRows === 0) {
                        $maxDataRows = 1;
                    }
                    
                    $startDataRow = $currentRow + 4;
                    $currentRow = $startDataRow + $maxDataRows + 9;
                }
                
                $t['student_avg_cell'] = 'D' . ($currentRow + 3);
                $t['management_avg_cell'] = 'D' . ($currentRow + 4);

                $convertedData = $analysisController->convertDataToArrays($data);
                $teachersData[] = $convertedData;
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherRankingCombinedExport(
                collect($rankedTeachersArray),
                $teachersData,
                $academicYearId ? AcademicYear::find($academicYearId)->name : '',
                $semesterId ? Semester::find($semesterId)->name : '',
                $facultyId ? Faculty::find($facultyId)->name : ''
            ),
            $filename
        );
    }
}
