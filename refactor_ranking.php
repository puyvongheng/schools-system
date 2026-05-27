<?php
$file = 'E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Educational\Evaluation\TeacherPerformanceController.php';
$content = file_get_contents($file);

// We'll write a regex to find the teacherRanking method and exportRanking method
// and replace them entirely.

$replacement = <<<'EOD'
public function getComputedTeacherRankings($academicYearId, $semesterId, $facultyId)
    {
        // 1. Overall Student Stats grouped by Teacher only
        $studentStatsQuery = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where(function($q) {
                $q->where('evaluation_forms.evaluator_type', 'student')
                  ->orWhereNull('evaluation_forms.evaluator_type');
            })
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as student_response_count'),
                DB::raw('AVG(evaluation_scores.score) as student_avg')
            );

        if ($academicYearId) {
            $studentStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $studentStatsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($facultyId) {
            $studentStatsQuery->whereExists(function ($query) use ($facultyId) {
                $query->select(DB::raw(1))
                    ->from('major_degree_levels')
                    ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
                    ->whereColumn('major_degree_levels.id', 'evaluation_forms.major_degree_level_id')
                    ->where('majors.faculty_id', $facultyId);
            });
        }

        $studentStats = $studentStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        // 2. Fetch all assigned forms for these teachers
        $assignedTeachersQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->select('evaluation_form_teachers.teacher_id')
            ->distinct();

        if ($academicYearId) {
            $assignedTeachersQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $assignedTeachersQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($facultyId) {
            $assignedTeachersQuery->whereExists(function ($query) use ($facultyId) {
                $query->select(DB::raw(1))
                    ->from('major_degree_levels')
                    ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
                    ->whereColumn('major_degree_levels.id', 'evaluation_forms.major_degree_level_id')
                    ->where('majors.faculty_id', $facultyId);
            });
        }

        $assignedTeacherIds = $assignedTeachersQuery->pluck('teacher_id');

        // 3. Management Stats grouped by teacher
        $managementStatsQuery = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_forms.evaluator_type', 'management')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as management_response_count'),
                DB::raw('AVG(evaluation_scores.score) as management_avg')
            );

        if ($academicYearId) {
            $managementStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $managementStatsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $managementStats = $managementStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        $allTeacherIds = $assignedTeacherIds->merge($managementStats->keys())->unique()->toArray();

        $teachers = Teacher::with(['userInformation'])->whereIn('id', $allTeacherIds)->get()->keyBy('id');

        // Fetch all forms for these teachers in this term
        $formsQuery = \App\Models\Educational\Evaluation\EvaluationForm::with(['generation', 'studyShift', 'majorDegreeLevel.major.department', 'teachers' => function($q) use ($allTeacherIds) {
            $q->whereIn('teacher_id', $allTeacherIds);
        }])->whereHas('teachers', function($q) use ($allTeacherIds) {
            $q->whereIn('teacher_id', $allTeacherIds);
        });
        if ($academicYearId) $formsQuery->where('academic_year_id', $academicYearId);
        if ($semesterId) $formsQuery->where('semester_id', $semesterId);
        $forms = $formsQuery->get();

        $rankedTeachers = collect();

        foreach ($allTeacherIds as $tId) {
            $t = $teachers->get($tId);
            if (!$t) continue;

            $sStat = $studentStats->get($tId);
            $mStat = $managementStats->get($tId);

            $studentAvg = $sStat ? (float)$sStat->student_avg : 0;
            $studentResponses = $sStat ? (int)$sStat->student_response_count : 0;
            $managementAvg = $mStat ? (float)$mStat->management_avg : 0;

            if ($studentAvg > 0 && $managementAvg > 0) {
                $avg = ($studentAvg * 3 + $managementAvg * 5) / 8;
            } elseif ($studentAvg > 0) {
                $avg = $studentAvg;
            } elseif ($managementAvg > 0) {
                $avg = $managementAvg;
            } else {
                $avg = 0;
            }
            
            $avg = round($avg, 2);

            $teacherForms = $forms->filter(function($f) use ($tId) {
                return $f->teachers->contains('id', $tId);
            });

            $subjects = [];
            $generations = [];
            $yearLevels = [];
            $studyShifts = [];
            $studentLimit = 0;

            foreach ($teacherForms as $f) {
                $pivot = $f->teachers->where('id', $tId)->first()->pivot;
                if ($pivot && $pivot->subject_id) {
                    $subj = \App\Models\Educational\Structure\Subject::find($pivot->subject_id);
                    if ($subj) $subjects[] = $subj->name;
                }
                if ($f->generation) $generations[] = $f->generation->name;
                if ($f->year_level) $yearLevels[] = $f->year_level;
                if ($f->studyShift) $studyShifts[] = $f->studyShift->name;
                
                $studentLimit += $f->response_limit;
            }

            $rankedTeachers->push([
                'id' => $tId,
                'teacher_id' => $tId,
                'form_id' => null,
                'name' => $t->userInformation->full_name ?? $t->code,
                'avatar' => $t->userInformation->avatar ? asset('storage/' . $t->userInformation->avatar) : null,
                'code' => $t->code,
                'subject' => count($subjects) ? implode(', ', array_unique($subjects)) : 'N/A',
                'generation' => count($generations) ? implode(', ', array_unique($generations)) : 'N/A',
                'year_level' => count($yearLevels) ? implode(', ', array_unique($yearLevels)) : 'N/A',
                'study_shift' => count($studyShifts) ? implode(', ', array_unique($studyShifts)) : 'N/A',
                'student_response_count' => $studentResponses,
                'student_limit' => $studentLimit,
                'student_avg' => round($studentAvg, 2),
                'management_avg' => round($managementAvg, 2),
                'avg_score' => (float)$avg,
                'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($avg),
                'grade_color' => $this->getGradeColor($avg),
            ]);
        }

        $rankedTeachers = $rankedTeachers->sortByDesc('avg_score')->values();

        // Assign rank properly based on sorted position and identical averages
        $currentRank = 1;
        $currentScore = -1;
        $tieCount = 0;
        
        $rankedTeachers = $rankedTeachers->map(function($item, $index) use (&$currentRank, &$currentScore, &$tieCount) {
            if ($item['avg_score'] != $currentScore) {
                $currentRank += $tieCount;
                $tieCount = 1;
                $currentScore = $item['avg_score'];
                // Special case for first item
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
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $getRankedTeachers = function() use ($academicYearId, $semesterId, $facultyId) {
            return $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);
        };

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];
        $faculties = Faculty::getCachedList();

        return Inertia::render('Educational/Evaluation/Reports/TeacherRanking', [
            'rankedTeachers' => Inertia::defer($getRankedTeachers),
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'faculties' => $faculties,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'faculty_id']),
        ]);
    }
EOD;

$patternRanking = '/public function teacherRanking\(Request \$request\).*?public function teacherAnalysis/s';
$content = preg_replace($patternRanking, $replacement . "\n\n    public function teacherAnalysis", $content);


$exportReplacement = <<<'EOD'
public function exportRanking(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_rankings_' . date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $rankedTeachers = $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.rankings_report', [
                'teachers' => $rankedTeachers,
                'academicYear' => $academicYearId ? AcademicYear::find($academicYearId)->name : 'All',
                'semester' => $semesterId ? Semester::find($semesterId)->name : 'All',
                'faculty' => $facultyId ? Faculty::find($facultyId)->name : 'All Faculties',
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('ចំណាត់ថ្នាក់គ្រូបង្រៀន');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherRankingExport($rankedTeachers), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
EOD;

$patternExport = '/public function exportRanking\(Request \$request\).*?public function exportComparison/s';
$content = preg_replace($patternExport, $exportReplacement . "\n\n    public function exportComparison", $content);

file_put_contents($file, $content);
echo "Refactored teacherRanking and exportRanking successfully!";
