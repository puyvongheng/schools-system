<?php

namespace App\Imports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CurriculumsImport implements WithMultipleSheets
{
    private int $importedCurriculums = 0;
    private int $importedSubjects    = 0;
    private int $skippedRows         = 0;
    private array $errors            = [];

    public function sheets(): array
    {
        return [
            0 => new CurriculumsMainSheet($this),
            1 => new CurriculumSubjectsSheetImport($this),
        ];
    }

    public function incrementCurriculums(): void  { $this->importedCurriculums++; }
    public function incrementSubjects(): void      { $this->importedSubjects++;    }
    public function incrementSkipped(): void       { $this->skippedRows++;         }
    public function addError(string $msg): void    { $this->errors[] = $msg;       }

    public function getImportedCurriculums(): int  { return $this->importedCurriculums; }
    public function getImportedSubjects(): int      { return $this->importedSubjects;    }
    public function getSkippedRows(): int           { return $this->skippedRows;         }
    public function getErrors(): array              { return $this->errors;              }
}

// ─────────────────────────────────────────────────────────────────────────────
// Sheet 1: Curriculums (create / update curriculum rows)
// ─────────────────────────────────────────────────────────────────────────────
class CurriculumsMainSheet implements SkipsOnError, ToCollection, WithHeadingRow
{
    use SkipsErrors;

    public function __construct(protected CurriculumsImport $parent) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            // Required: class name + academic year name
            $className    = trim($row['class_name']     ?? '');
            $ayName       = trim($row['academic_year']  ?? '');
            $majorName    = trim($row['major']          ?? '');
            $degreeName   = trim($row['degree_level']   ?? '');
            $semesterName = trim($row['semester']       ?? '');
            $shiftName    = trim($row['study_shift']    ?? '');
            $yearLevel    = (int) ($row['year_level']   ?? 1);
            $maxStudents  = (int) ($row['max_students'] ?? 50);

            if (! $className || ! $ayName) {
                $this->parent->incrementSkipped();
                continue;
            }

            try {
                // Resolve AcademicYear by name
                $ay = AcademicYear::where('name', $ayName)->first();
                if (! $ay) {
                    $this->parent->addError("Academic year not found: $ayName");
                    $this->parent->incrementSkipped();
                    continue;
                }

                // Resolve MajorDegreeLevel
                $mdl = null;
                if ($majorName) {
                    $mdlQuery = MajorDegreeLevel::whereHas('major', fn ($q) => $q->where('name', $majorName));
                    if ($degreeName) {
                        $mdlQuery->whereHas('degreeLevel', fn ($q) => $q->where('name', $degreeName));
                    }
                    $mdl = $mdlQuery->first();
                }

                // Resolve Semester
                $semester = null;
                if ($semesterName) {
                    $semester = Semester::where('name', $semesterName)
                        ->where('academic_year_id', $ay->id)
                        ->first();
                }

                // Resolve StudyShift
                $shift = null;
                if ($shiftName) {
                    $shift = StudyShift::where('name', $shiftName)->first();
                }

                DB::beginTransaction();

                Curriculum::firstOrCreate(
                    [
                        'name'                  => $className,
                        'academic_year_id'      => $ay->id,
                        'major_degree_level_id' => $mdl?->id,
                        'semester_id'           => $semester?->id,
                        'shift_id'              => $shift?->id,
                        'year_level'            => $yearLevel ?: null,
                    ],
                    [
                        'max_students' => $maxStudents ?: 50,
                        'is_active'    => true,
                    ]
                );

                DB::commit();
                $this->parent->incrementCurriculums();

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('CurriculumsImport sheet1 error: ' . $e->getMessage());
                $this->parent->addError($e->getMessage());
                $this->parent->incrementSkipped();
            }
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Sheet 2: Subjects & Teachers (attach subjects/teachers to existing curriculums)
// ─────────────────────────────────────────────────────────────────────────────
class CurriculumSubjectsSheetImport implements SkipsOnError, ToCollection, WithHeadingRow
{
    use SkipsErrors;

    public function __construct(protected CurriculumsImport $parent) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $curriculumId  = (int) ($row['curriculum_id']  ?? 0);
            $subjectCode   = trim($row['subject_code']     ?? '');
            $subjectName   = trim($row['subject_name']     ?? '');
            $teacherCode   = trim($row['teacher_code']     ?? '');
            $hours         = (int) ($row['hours']          ?? 0);
            $sessions      = (int) ($row['sessions']       ?? 0);

            // Need at least curriculum_id and one subject identifier
            if (! $curriculumId || (! $subjectCode && ! $subjectName)) {
                $this->parent->incrementSkipped();
                continue;
            }

            try {
                // Resolve Curriculum
                $curriculum = Curriculum::find($curriculumId);
                if (! $curriculum) {
                    $this->parent->addError("Curriculum ID $curriculumId not found.");
                    $this->parent->incrementSkipped();
                    continue;
                }

                // Resolve Subject — prefer code if provided, fallback to name
                $subject = null;
                if ($subjectCode) {
                    $subject = Subject::where('code', $subjectCode)->first();
                }
                if (! $subject && $subjectName) {
                    $subject = Subject::where('name', $subjectName)->first();
                }
                if (! $subject) {
                    $this->parent->addError("Subject not found: code=$subjectCode name=$subjectName");
                    $this->parent->incrementSkipped();
                    continue;
                }

                // Resolve Teacher — prefer code if provided
                $teacher = null;
                if ($teacherCode) {
                    $teacher = Teacher::where('code', $teacherCode)->first();
                }

                DB::beginTransaction();

                // Attach or update the subject pivot on this curriculum
                CurriculumSubject::updateOrCreate(
                    [
                        'curriculum_id' => $curriculum->id,
                        'subject_id'    => $subject->id,
                    ],
                    [
                        'teacher_id' => $teacher?->id,
                        'credit'     => $subject->credit ?? 3,
                        'hours'      => $hours ?: null,
                        'sessions'   => $sessions ?: null,
                    ]
                );

                DB::commit();
                $this->parent->incrementSubjects();

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('CurriculumsImport sheet2 error: ' . $e->getMessage());
                $this->parent->addError($e->getMessage());
                $this->parent->incrementSkipped();
            }
        }
    }
}
