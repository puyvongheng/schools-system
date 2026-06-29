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
            'multiplication' => EvaluationScore::getMultiplication(),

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
        $departmentId = $request->department_id ? (int) $request->department_id : null;

        $rankedTeachers = $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId, $departmentId);

        $academicYearName = $academicYearId ? AcademicYear::find($academicYearId)?->name : 'All';
        $semesterName = $semesterId ? Semester::find($semesterId)?->name : 'All';
        $facultyName = $facultyId ? Faculty::find($facultyId)?->name : null;
        $departmentName = $departmentId ? \App\Models\Educational\Structure\Department::find($departmentId)?->name : null;

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.rankings_report', [
                'teachers' => $rankedTeachers,
                'academicYear' => $academicYearName,
                'semester' => $semesterName,
                'faculty' => $facultyName,
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('ចំណាត់ថ្នាក់គ្រូបង្រៀន');
            $mpdf->WriteHTML($html);

            return $mpdf->Output($filename.'.pdf', 'I');
        }

        if ($format === 'word' || $format === 'docx') {
            $phpWord = new \PhpOffice\PhpWord\PhpWord;
            $phpWord->setDefaultFontName('Khmer OS Battambang');
            $phpWord->setDefaultFontSize(11);

            // Landscape layout for rankings table (A4-L)
            $section = $phpWord->addSection([
                'paperSize' => 'A4',
                'orientation' => 'portrait',
                'marginTop' => 800,
                'marginBottom' => 800,
                'marginLeft' => 800,
                'marginRight' => 800,
            ]);

            // Styling definitions
            $titleStyle = ['bold' => true, 'size' => 12, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
            $subtitleStyle = ['size' => 10, 'name' => 'Khmer OS Battambang'];
            $leftPara = ['alignment' => 'left'];
            $rightPara = ['alignment' => 'right'];

            $centerPara = [
                'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
                'spaceAfter' => 0,
                'spaceBefore' => 0,
            ];

            $thStyle = ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
            $tdStyle = ['size' => 9, 'name' => 'Khmer OS Battambang'];
            $tdBoldStyle = ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Battambang'];
            $tdBoldBlueStyle = ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Battambang', 'color' => '000000'];

            $thBg = ['bgColor' => 'F2F2F2'];
            $borderStyle = ['borderSize' => 6, 'borderColor' => '333333'];
            $thCellOpts = array_merge($borderStyle, $thBg);

            // ── UNIVERSITY & KINGDOM HEADER ───────────────────────────────
            // ── UNIVERSITY & KINGDOM HEADER (3 Columns - A4 Portrait) ───
            $headerTable = $section->addTable([
                'cellMargin' => 0,
                'borderSize' => 0,
                'borderColor' => 'FFFFFF',
                'width' => 5000,       // លេខ 5000 នេះស្មើនឹង 100%
                'unit' => 'pct',       // កំណត់ខ្នាតគិតជាភាគរយ (Percentage)
                'layout' => 'fixed',    // ជួយឱ្យ Table រក្សាទំហំជួរឈរ (Columns) បានល្អ
            ]);

            $headerRow = $headerTable->addRow(null, ['cantSplit' => true]);

            // ជួរឈរទី ១ (ខាងឆ្វេង) - ឡូហ្គោ និងឈ្មោះសាកលវិទ្យាល័យ
            $leftCell = $headerRow->addCell(3235); // ចែកទទឹងសរុបជា ៣ ចំណែកស្មើគ្នា
            $logoPath = public_path('img/logo/logo.png');
            if (file_exists($logoPath)) {
                $leftCell->addImage($logoPath, [
                    'width' => 50,
                    'height' => 50,
                    'alignment' => 'center',
                ]);
            }
            $leftCell->addText('សាកលវិទ្យាល័យជាតិមានជ័យ', ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);

            $facultyName = $facultyId ? Faculty::find($facultyId)?->name : 'ការិយាល័យធានាគុណភាពផ្ទៃក្នុង';
            $leftCell->addText($facultyName, ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Battambang', 'color' => '000000'], $centerPara);
            $leftCell->addText('5', ['size' => 28, 'name' => 'Tacteing'], $centerPara); // រក្សាទុកទំហំ ២៨ តាមកូដថ្មីរបស់អ្នក

            // ជួរឈរទី ២ (កណ្តាល) - ព្រះរាជាណាចក្រកម្ពុជា (Center)
            $middleCell = $headerRow->addCell(3235);
            $middleCell->addText('ព្រះរាជាណាចក្រកម្ពុជា', ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);
            $middleCell->addText('ជាតិ សាសនា ព្រះមហាក្សត្រ', ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);
            $middleCell->addText('5', ['size' => 28, 'name' => 'Tacteing'], $centerPara);

            // ជួរឈរទី ៣ (ខាងស្តាំ) - ទុកទទេដើម្បីឱ្យអក្សរនៅជួរទី២ ធ្លាក់ចំកណ្តាលទំព័រល្មម
            $rightCell = $headerRow->addCell(3235);
            $rightCell->addText('', ['size' => 10, 'name' => 'Khmer OS Battambang'], $centerPara);

            // Report Title
            $section->addText('របាយការណ៍ចំណាត់ថ្នាក់គ្រូបង្រៀន', null, $centerPara);

            // Subtitle filters
            $filterParts = [];
            if ($facultyName && $facultyId) {
                $filterParts[] = 'មហាវិទ្យាល័យ៖ '.$facultyName;
            }
            if ($departmentName) {
                $filterParts[] = 'ដេប៉ាតេម៉ង់៖ '.$departmentName;
            }
            $filterParts[] = 'ឆ្នាំសិក្សា៖ '.$this->toKhmerNumerals($academicYearName);
            $filterParts[] = 'ឆមាស៖ '.$this->toKhmerNumerals($semesterName);
            $section->addText(implode('  |  ', $filterParts), $subtitleStyle, $centerPara);
            $section->addTextBreak(1);

            // Table Columns & Widths (Total: 14,600 twips)
            $colWidths = [
                1000,   // 0. ល.រ
                3000,  // 1. ឈ្មោះគ្រូបង្រៀន
                4000,  // 2. មុខវិជ្ជា
                1000,   // 3. ជំនាន់
                1000,   // 4. ឆ្នាំទី
                1500,   // 5. ពេលសិក្សា
                1300,  // 6. វាយតម្លៃ (និស្សិត)
                1300,   // 7. សរុប (និស្សិត)
                1300,  // 8. វាយតម្លៃ (ថ្នាក់ដឹកនាំ)
                1300,   // 9. សរុប (ថ្នាក់ដឹកនាំ)
                1300,   // 10. និស្សិត (ពិន្ទុ)
                1300,   // 11. ថ្នាក់ដឹកនាំ (ពិន្ទុ)
                1300,  // 12. មធ្យមរួម (ពិន្ទុ)
                1300,   // 13. និទ្ទេស
                1000,   // 14. ចំណាត់ថ្នាក់
            ];

            $table = $section->addTable([
                'alignment' => 'center',  // ១. បន្ថែមបន្ទាត់នេះ ដើម្បីឱ្យតារាងរត់មកចំកណ្តាលទំព័រ
                'cellMargin' => 40,
                'borderSize' => 6,
                'borderColor' => '333333',
                'layout' => 'autofit', // ធ្វើឱ្យ Cell រួញ/ពង្រីក តាមទំហំ Text
                'width' => 5000,       // 5000 ស្មើនឹង 100% នៅក្នុង PhpWord
                'unit' => 'pct',        // គិតជាភាគរយ
            ]);

            // ─── កំណត់ Styles សម្រាប់ក្បាលតារាង (Header Styles) ───
            $thStyle = ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
            $centerPara = ['alignment' => 'center'];

            // ពណ៌ Background តាមរូបភាព
            $bgBlue = null; // ខៀវខ្ចី
            $bgRed = null;  // ក្រហមខ្ចី
            $bgGray = null; // ប្រផេះខ្ចី

            $baseCell = ['borderSize' => 6, 'borderColor' => '333333', 'valign' => 'center'];
            // Style សម្រាប់អក្សរបញ្ឈរ (Bottom to Top)
            $vertCell = array_merge($baseCell, ['textDirection' => \PhpOffice\PhpWord\Style\Cell::TEXT_DIR_BTLR]);
            // ─── ជួរទី១ (ROW 1 - Top Header) ───
            $row1 = $table->addRow(800, ['tblHeader' => true, 'cantSplit' => true]);
            // ល.រ, ឈ្មោះ, មុខវិជ្ជា (Merge បញ្ឈរ 2 ជួរ)
            $row1->addCell($colWidths[0], array_merge($baseCell, ['vMerge' => 'restart']))->addText('ល.រ', null, $centerPara);
            $row1->addCell($colWidths[1], array_merge($baseCell, ['vMerge' => 'restart']))->addText('គ្រូបង្រៀន', null, $centerPara);
            $row1->addCell($colWidths[2], array_merge($baseCell, ['vMerge' => 'restart']))->addText('មុខវិជ្ជា', null, $centerPara);

            // ជំនាន់, ឆ្នាំទី, ពេលសិក្សា (Merge បញ្ឈរ 2 ជួរ + អក្សរបញ្ឈរ)
            $row1->addCell($colWidths[3], array_merge($vertCell, ['vMerge' => 'restart']))->addText('ជំនាន់', null, $centerPara);
            $row1->addCell($colWidths[4], array_merge($vertCell, ['vMerge' => 'restart']))->addText('ឆ្នាំទី', null, $centerPara);
            $row1->addCell($colWidths[5], array_merge($vertCell, ['vMerge' => 'restart']))->addText('ពេលសិក្សា', null, $centerPara);

            // និស្សិត (Merge ផ្តេក 2 ជួរ + ពណ៌ខៀវ)
            $row1->addCell($colWidths[6] + $colWidths[7], array_merge($baseCell, ['gridSpan' => 2, 'bgColor' => $bgBlue]))->addText('និស្សិត', null, $centerPara);

            // ថ្នាក់ដឹកនាំ (Merge ផ្តេក 2 ជួរ + ពណ៌ខៀវ)
            $row1->addCell($colWidths[8] + $colWidths[9], array_merge($baseCell, ['gridSpan' => 2, 'bgColor' => $bgBlue]))->addText('ថ្នាក់ដឹកនាំ', null, $centerPara);

            // ពិន្ទុទទួលបាន (Merge ផ្តេក 3 ជួរ)
            $row1->addCell($colWidths[10] + $colWidths[11] + $colWidths[12], array_merge($baseCell, ['gridSpan' => 3]))->addText('ពិន្ទុទទួលបាន', null, $centerPara);

            // និទ្ទេស, ចំណាត់ថ្នាក់ (Merge បញ្ឈរ 2 ជួរ + អក្សរបញ្ឈរ)
            $row1->addCell($colWidths[13], array_merge($vertCell, ['vMerge' => 'restart']))->addText('និទ្ទេស', null, $centerPara);
            $row1->addCell($colWidths[14], array_merge($vertCell, ['vMerge' => 'restart']))->addText('ចំណាត់ថ្នាក់', null, $centerPara);

            // ─── ជួរទី២ (ROW 2 - Sub Header) ───
            // ដាក់កម្ពស់ 1800 twips ដើម្បីឱ្យអក្សរបញ្ឈរមានចន្លោះគ្រប់គ្រាន់
            $row2 = $table->addRow(1800, ['tblHeader' => true, 'cantSplit' => true]);

            // បន្ត Merge បញ្ឈរ (vMerge continue) សម្រាប់ 6 ជួរឈរដំបូង
            $row2->addCell(null, array_merge($baseCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($baseCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($baseCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($vertCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($vertCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($vertCell, ['vMerge' => 'continue']));

            // Sub-header និស្សិត
            $row2->addCell($colWidths[6], $vertCell)->addText('វាយតម្លៃ', null, $centerPara);
            $row2->addCell($colWidths[7], $vertCell)->addText('សរុប', null, $centerPara);

            // Sub-header ថ្នាក់ដឹកនាំ
            $row2->addCell($colWidths[8], $vertCell)->addText('វាយតម្លៃ', null, $centerPara);
            $row2->addCell($colWidths[9], $vertCell)->addText('សរុប', null, $centerPara);

            // Sub-header ពិន្ទុទទួលបាន
            $row2->addCell($colWidths[10], array_merge($vertCell, ['bgColor' => $bgGray]))->addText('និស្សិត', null, $centerPara);
            $row2->addCell($colWidths[11], array_merge($vertCell, ['bgColor' => $bgBlue]))->addText('ថ្នាក់ដឹកនាំ', null, $centerPara);
            $row2->addCell($colWidths[12], array_merge($vertCell, ['bgColor' => $bgRed]))->addText('មធ្យមរួម', null, $centerPara);

            // បន្ត Merge បញ្ឈរ សម្រាប់ 2 ជួរឈរចុងក្រោយ
            $row2->addCell(null, array_merge($vertCell, ['vMerge' => 'continue']));
            $row2->addCell(null, array_merge($vertCell, ['vMerge' => 'continue']));

            // Populate Data
            if ($rankedTeachers->isEmpty()) {
                $row = $table->addRow(null, ['cantSplit' => true]);
                $row->addCell(array_sum($colWidths), $borderStyle)->addText('គ្មានទិន្នន័យ', $tdStyle, $centerPara);
            } else {
                foreach ($rankedTeachers as $index => $teacher) {
                    $row = $table->addRow(null, ['cantSplit' => true]);

                    $cellOpts = $borderStyle;

                    // Col 1: ល.រ
                    $row->addCell($colWidths[0], $cellOpts)->addText($this->toKhmerNumerals($index + 1), $tdStyle, $centerPara);
                    // Col 2: ឈ្មោះគ្រូបង្រៀន
                    $row->addCell($colWidths[1], $cellOpts)->addText($teacher['name'] ?? '', $tdBoldStyle, $leftPara);
                    // Col 3: មុខវិជ្ជា
                    $row->addCell($colWidths[2], $cellOpts)->addText($teacher['subject'] ?? 'N/A', $tdStyle, $leftPara);
                    // Col 4: ជំនាន់
                    $row->addCell($colWidths[3], $cellOpts)->addText($this->toKhmerNumerals($teacher['generation'] ?? 'N/A'), $tdStyle, $centerPara);
                    // Col 5: ឆ្នាំទី
                    $row->addCell($colWidths[4], $cellOpts)->addText($this->toKhmerNumerals($teacher['year_level'] ?? 'N/A'), $tdStyle, $centerPara);
                    // Col 6: ពេលសិក្សា
                    $row->addCell($colWidths[5], $cellOpts)->addText($teacher['study_shift'] ?? 'N/A', $tdStyle, $centerPara);

                    // Col 7: និស្សិតឆ្លើយតប
                    $row->addCell($colWidths[6], $cellOpts)->addText($this->toKhmerNumerals($teacher['student_response_count'] ?? 0), $tdStyle, $centerPara);
                    // Col 8: និស្សិតសរុប
                    $row->addCell($colWidths[7], $cellOpts)->addText($this->toKhmerNumerals($teacher['student_limit'] ?? 0), $tdStyle, $centerPara);
                    // Col 9: ថ្នាក់ដឹកនាំវាយតម្លៃ
                    $row->addCell($colWidths[8], $cellOpts)->addText($this->toKhmerNumerals($teacher['management_response_count'] ?? 0), $tdStyle, $centerPara);
                    // Col 10: ថ្នាក់ដឹកនាំសរុប
                    $row->addCell($colWidths[9], $cellOpts)->addText($this->toKhmerNumerals($teacher['management_limit'] ?? 0), $tdStyle, $centerPara);

                    // Col 11: ពិន្ទុនិស្សិត
                    $row->addCell($colWidths[10], $cellOpts)->addText($this->toKhmerNumerals(number_format($teacher['student_avg'] ?? 0, 2)), $tdStyle, $centerPara);
                    // Col 12: ពិន្ទុថ្នាក់ដឹកនាំ
                    $row->addCell($colWidths[11], $cellOpts)->addText($this->toKhmerNumerals(number_format($teacher['management_avg'] ?? 0, 2)), $tdStyle, $centerPara);
                    // Col 13: ពិន្ទុមធ្យមរួម
                    $row->addCell($colWidths[12], $cellOpts)->addText($this->toKhmerNumerals(number_format($teacher['avg_score'] ?? 0, 2)), $tdBoldBlueStyle, $centerPara);

                    // Col 14: និទ្ទេស
                    $row->addCell($colWidths[13], $cellOpts)->addText($teacher['grade'] ?? '—', $tdBoldStyle, $centerPara);
                    // Col 15: ចំណាត់ថ្នាក់
                    $row->addCell($colWidths[14], $cellOpts)->addText($this->toKhmerNumerals($teacher['rank'] ?? '—'), $tdStyle, $centerPara);
                }
            }

            // Signature Section
            $section->addTextBreak(1);

            $sigTable = $section->addTable(['cellMargin' => 0, 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
            $sigRow = $sigTable->addRow(500, ['cantSplit' => true]);
            $sigRow->addCell(7300)->addText('បានឃើញ និងឯកភាព', $tdBoldStyle, $centerPara);

            $dayText = $this->toKhmerNumerals(now()->format('d'));
            $monthText = $this->toKhmerNumerals(now()->format('m'));
            $yearText = $this->toKhmerNumerals(now()->format('Y'));
            $dateText = 'បន្ទាយមានជ័យ, ថ្ងៃទី '.$dayText.' ខែ '.$monthText.' ឆ្នាំ '.$yearText;
            $sigRow->addCell(7300)->addText($dateText, $tdStyle, $centerPara);

            $sigRow2 = $sigTable->addRow(500, ['cantSplit' => true]);
            $sigRow2->addCell(7300)->addText('សាកលវិទ្យាធិការ', $tdBoldStyle, $centerPara);
            $sigRow2->addCell(7300)->addText('អនុប្រធានទទួលបន្ទុកការិយាល័យ', $tdBoldStyle, $centerPara);

            $sigRow3 = $sigTable->addRow(1200, ['cantSplit' => true]);
            $sigRow3->addCell(7300)->addText('', $tdStyle);
            $sigRow3->addCell(7300)->addText('', $tdStyle);

            $sigRow4 = $sigTable->addRow(500, ['cantSplit' => true]);
            $sigRow4->addCell(7300)->addText('.............................................', $tdStyle, $centerPara);
            $sigRow4->addCell(7300)->addText('.............................................', $tdStyle, $centerPara);

            // Stream Word document
            $filenameWord = 'teacher_rankings_'.date('Ymd_His').'.docx';
            $tempPath = sys_get_temp_dir().'/'.$filenameWord;

            $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tempPath);

            return response()->download($tempPath, $filenameWord, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])->deleteFileAfterSend(true);
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherRankingExport(
                $rankedTeachers,
                $academicYearName,
                $semesterName,
                $facultyName ?? ''
            ),
            $filename.'.'.$format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    private function toKhmerNumerals($number)
    {
        $khmerDigits = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];

        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $khmerDigits, (string) $number);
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
                $sheetNameStr = $safeName.'_'.$teacher->id;

                // Max length for Excel sheet name is 31 characters
                if (mb_strlen($sheetNameStr) > 31) {
                    $idLength = mb_strlen((string) $teacher->id) + 1; // +1 for the underscore
                    $allowedNameLength = 31 - $idLength;
                    $safeName = mb_substr($safeName, 0, $allowedNameLength);
                    $sheetNameStr = $safeName.'_'.$teacher->id;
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
                        if (! empty($r['comments']['good_points']) || ! empty($r['comments']['improvements'])) {
                            $sComments[] = $r['comments'];
                        }
                    }

                    $mComments = [];
                    foreach ($mRows as $r) {
                        if (! empty($r['comments']['good_points']) || ! empty($r['comments']['improvements'])) {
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

                $t['student_avg_cell'] = 'D'.($currentRow + 3);
                $t['management_avg_cell'] = 'D'.($currentRow + 4);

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
