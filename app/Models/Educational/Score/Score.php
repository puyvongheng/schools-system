<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Score\ScoreGradeSetting;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Score extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['score', 'student_enrollment_id', 'subject_id', 'semester_id', 'score_type_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('score')
            ->setDescriptionForEvent(function (string $eventName) {
                $studentName = $this->studentEnrollment?->student?->userInformation ? ($this->studentEnrollment->student->userInformation->first_name . ' ' . $this->studentEnrollment->student->userInformation->last_name) : 'Unknown';
                $subjectName = $this->subject?->name ?? 'Unknown';
                return "score_{$eventName}|{\"name\":\"{$studentName}\", \"subject\":\"{$subjectName}\", \"score\":\"{$this->score}\"}";
            });
    }

    protected $table = 'scores';

    protected $fillable = [
        'student_enrollment_id',
        'semester_id',
        'subject_id',
        'score_type_id',
        'score',
        'is_retake',
        'retake_attempt',
        'replaced_score_id',
        'teacher_id',
        'created_by_id',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'semester_id' => 'integer',
        'subject_id' => 'integer',
        'score_type_id' => 'integer',
        'is_retake' => 'boolean',
        'retake_attempt' => 'integer',
    ];

    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class);
    }


    public function period()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function scoreType()
    {
        return $this->belongsTo(ScoreType::class);
    }


    public function replacedScore()
    {
        return $this->belongsTo(self::class, 'replaced_score_id');
    }

    public function retakeScores()
    {
        return $this->hasMany(self::class, 'replaced_score_id');
    }


    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    // ══════════════════════════════════════════════════════
    // CALCULATIONS & SUMMARIES
    // ══════════════════════════════════════════════════════

    /**
     * Calculate the total score for a specific subject within a semester.
     * @param int $enrollmentId
     * @param int $subjectId
     * @param int $semesterId
     * @return float
     */
    public static function calculateSubjectTotal($enrollmentId, $subjectId, $periodId)
    {
        $scores = self::where('student_enrollment_id', $enrollmentId)
            ->where('subject_id', $subjectId)
            ->where('semester_id', $periodId)
            ->with('scoreType')
            ->get();

        if ($scores->isEmpty()) return 0.0;

        $hasWeights = $scores->contains(fn($s) => ($s->scoreType->weight ?? 0) > 0);

        if ($hasWeights) {
            $total = 0;
            foreach ($scores as $s) {
                $weight = (float)($s->scoreType->weight ?? 0);
                if ($weight > 0) {
                    $total += ($s->score * ($weight / 100));
                }
            }
            return (float)round($total, 2);
        }

        return (float)$scores->sum('score');
    }

    /**
     * Get both the total score and the grade description (និទ្ទេស) for a subject.
     * @param int $enrollmentId
     * @param int $subjectId
     * @param int $semesterId
     * @param int $academicYearId
     * @return array
     */
    public static function getSubjectPerformance($enrollmentId, $subjectId, $periodId, $academicYearId)
    {
        $total = self::calculateSubjectTotal($enrollmentId, $subjectId, $periodId);
        return [
            'total' => $total,
            'grade' => self::resolveGradeDescription($total, $academicYearId)
        ];
    }

    /**
     * Get the GPA/Average for a student in a specific semester.
     * @param int $enrollmentId
     * @param int $semesterId
     * @return float
     */
    public static function calculateSemesterAverage($enrollmentId, $periodId)
    {
        $scores = self::where('student_enrollment_id', $enrollmentId)
            ->where('semester_id', $periodId)
            ->get();

        if ($scores->isEmpty()) return 0.0;

        $subjectIds = $scores->pluck('subject_id')->unique();
        $totalSum = $scores->sum('score');

        return $subjectIds->count() > 0 ? round($totalSum / $subjectIds->count(), 2) : 0.0;
    }

    /**
     * Resolve the grade description (និទ្ទេស) based on a score and academic year.
     * @param float $score
     * @param int $academicYearId
     * @return string
     */
    public static function resolveGradeDescription(float $score, int $academicYearId)
    {
        $grade = ScoreGradeSetting::resolveGrade($score, $academicYearId);
        return $grade->description ?? $grade->grade ?? '—';
    }

    /**
     * Get a comprehensive academic transcript for a student.
     * Includes detailed subject scores, grades, and semester summaries.
     * 
     * @param int $studentId
     * @return \Illuminate\Support\Collection
     */
    public static function getFullTranscript($studentId)
    {
        return StudentEnrollment::where('student_id', $studentId)
            ->with(['curriculum.academicYear', 'curriculum.semester', 'curriculum.majorDegreeLevel.major'])
            ->get()
            ->map(function ($enrollment) {
                $period = $enrollment->scores->first()?->period;
                $academicYear = $enrollment->curriculum->academicYear;
                
                $subjectScores = self::where('student_enrollment_id', $enrollment->id)
                    ->with(['subject', 'scoreType'])
                    ->get()
                    ->groupBy('subject_id')
                    ->map(function ($scores) use ($enrollment) {
                        $subject = $scores->first()->subject;
                        $total = (float) $scores->sum('score');
                        
                        // Resolve grade based on total subject score
                        $grade = ScoreGradeSetting::resolveGrade($total, $enrollment->curriculum->academic_year_id);
                        
                        return [
                            'subject_id'   => $subject->id,
                            'subject_name' => $subject->name,
                            'subject_code' => $subject->code,
                            'credit'       => $subject->credit,
                            'total_score'  => $total,
                            'grade'        => $grade->grade ?? '—',
                            'grade_point'  => (float) ($grade->grade_point ?? 0),
                        ];
                    });

                $avg = self::calculateSemesterAverage($enrollment->id, $period?->id);
                $overallGrade = ScoreGradeSetting::resolveGrade($avg, $academicYear->id);

                return [
                    'academic_year'    => $academicYear->name,
                    'period'           => $period?->name,
                    'year_level'       => $enrollment->curriculum->year_level,
                    'major'            => $enrollment->curriculum->majorDegreeLevel->major->name ?? 'N/A',
                    'subjects'         => $subjectScores->values(),
                    'semester_average' => $avg,
                    'semester_grade'   => $overallGrade->grade ?? '—',
                    'semester_gpa'     => (float) ($overallGrade->grade_point ?? 0),
                ];
            });
    }

    /**
     * Get students and their scores/rankings for a specific subject and semester.
     * Centralizes the logic for student performance overview.
     * 
     * @param array $filters
     * @param \Illuminate\Support\Collection $scoreTypes
     * @return \Illuminate\Support\Collection
     */
    public static function getRanking(array $filters, $scoreTypes)
    {
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->where('c.academic_year_id', $filters['academic_year_id'])
            ->where('c.major_degree_level_id', $filters['major_degree_level_id'])
            ->when($filters['generation_id'] ?? null, fn($q, $id) => $q->where('c.generation_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('c.semester_id', $id))
            ->when($filters['year_level'] ?? null, fn($q, $lvl) => $q->where('c.year_level', $lvl))
            ->when($filters['shift_id'] ?? null, fn($q, $id) => $q->where('c.shift_id', $id))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(fn($sub) =>
                    $sub->where('s.code', 'like', "%{$search}%")
                        ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                        ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                        ->orWhere('ui.first_name', 'like', "%{$search}%")
                        ->orWhere('ui.last_name', 'like', "%{$search}%")
                );
            })
            ->select([
                'se.id as enrollment_id',
                's.id as student_id',
                's.code',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.first_name',
                'ui.last_name',
                'ui.avatar',
                'ui.dob',
                'ui.gender',
            ])
            ->get()
            ->unique('student_id')
            ->values();

        if ($enrollments->isEmpty()) return collect();

        $scores = self::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->where('subject_id', $filters['subject_id'])
            ->where('semester_id', $filters['semester_id'] ?? null)
            ->get()
            ->groupBy('student_enrollment_id');

        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes) {
            $stScores = $scores->get($e->enrollment_id, collect());
            $row = [
                'id'            => $e->student_id,
                'enrollment_id' => $e->enrollment_id,
                'dob'           => $e->dob,
                'gender'        => $e->gender,
                'code'          => $e->code,
                'latin_name'    => "{$e->latin_last_name} {$e->latin_first_name}",
                'khmer_name'    => "{$e->last_name} {$e->first_name}",
                'avatar'        => $e->avatar,
            ];

            $total = 0;
            foreach ($scoreTypes as $type) {
                $val = $stScores->firstWhere('score_type_id', $type->id)?->score ?? 0;
                $row["type_{$type->id}"] = [
                    'value'      => (float) $val,
                    'is_passing' => $val >= ($type->min_score ?? 0)
                ];
                $total += $val;
            }

            $row['total'] = round($total, 2);
            return $row;
        })->sortByDesc('total')->values();

        // Assign Ranks
        $rank = 0;
        $lastTotal = null;
        return $students->map(function ($row, $i) use (&$rank, &$lastTotal) {
            if ($row['total'] !== $lastTotal) {
                $rank = $i + 1;
            }
            $row['rank'] = $rank;
            $lastTotal = $row['total'];
            return $row;
        });
    }
}
