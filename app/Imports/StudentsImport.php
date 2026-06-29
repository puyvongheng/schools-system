<?php

namespace App\Imports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements SkipsOnError, ToCollection, WithHeadingRow
{
    use SkipsErrors;

    private int $importedCount = 0;

    private int $skippedCount = 0;

    private bool $autoCreateCurriculum;

    public function __construct(bool $autoCreateCurriculum = true)
    {
        $this->autoCreateCurriculum = $autoCreateCurriculum;
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            $code = trim($row['code_optional'] ?? '');
            // We must have at least a name to process
            if (empty($row['first_name_khmer']) && empty($row['last_name_khmer']) && empty($row['first_name_latin']) && empty($row['last_name_latin'])) {
                $this->skippedCount++;

                continue;
            }
            // ── Resolve Academic Year ─────────────────────────────────────────
            $academicYearName = trim($row['academic_year_name'] ?? $row['academic_year'] ?? $row['academic_year_join'] ?? '');
            $normalizedAcademicYearName = $this->normalizeString($academicYearName);
            $academicYear = $this->getAcademicYears()->first(fn ($ay) => $this->normalizeString($ay->name) === $normalizedAcademicYearName)
                         ?? $this->getAcademicYears()->sortByDesc('id')->first();

            if (! $academicYear) {
                $this->skippedCount++;

                continue;
            }
            try {
                DB::beginTransaction();
                // ── Find existing student ──────────────────────────────────────
                $student = null;
                // 1. Search by code
                if ($code) {
                    $student = Student::where('code', $code)->first();
                }
                // 2. Search by email if code not found
                if (! $student && $email) {
                    $user = User::where('email', $email)->first();
                    if ($user) {
                        if ($user->userInformation) {
                            $student = Student::where('user_information_id', $user->userInformation->id)->first();
                        }
                        if (! $student) {
                            $student = Student::whereHas('userInformation', fn ($u) => $u->where('user_id', $user->id))->first();
                        }
                    }
                }

                // ── Find or Create User ────────────────────────────────────────
                $user = null;
                if ($student && $student->userInformation && $student->userInformation->user) {
                    $user = $student->userInformation->user;
                }

                if ($email) {
                    if (! $user) {
                        $user = User::where('email', $email)->first();
                    }

                    if ($user) {

                    } else {
                        // Create new User
                        $user = User::create([
                            'name' => trim(($row['first_name_latin'] ?? '') . ' ' . ($row['last_name_latin'] ?? '')) ?: 'Student',
                            'email' => $email,
                            'password' => Hash::make('password123'), // default password
                        ]);
                        $user->assignRole('Student');
                    }
                }

                // ── Find or Create UserInformation ──────────────────────────────
                $userInfo = null;
                if ($student) {
                    $userInfo = $student->userInformation;
                }
                $userInfoData = [
                    'first_name' => trim($row['first_name_khmer'] ?? ''),
                    'last_name' => trim($row['last_name_khmer'] ?? ''),
                    'latin_first_name' => trim($row['first_name_latin'] ?? ''),
                    'latin_last_name' => trim($row['last_name_latin'] ?? ''),
                    'gender' => strtolower(trim($row['gender_malefemale'] ?? 'male')),
                    'dob' => $row['date_of_birth_yyyy_mm_dd'] ?? null,
                    'phone' => trim($row['phone'] ?? ''),
                ];
                if ($user) {
                    $userInfoData['user_id'] = $user->id;
                }

                if ($userInfo) {
                    $userInfo->update(array_filter($userInfoData, fn ($val) => $val !== '' && $val !== null));
                } else {
                    $userInfo = UserInformation::create($userInfoData);
                }

                // ── Create or Update Student ───────────────────────────────────
                if ($student) {
                    $student->update([
                        'user_information_id' => $userInfo->id,
                        'academic_year_id' => $academicYear->id,
                    ]);
                    if ($code && $student->code !== $code) {
                        $codeExists = Student::where('code', $code)->where('id', '!=', $student->id)->exists();
                        if (! $codeExists) {
                            $student->update(['code' => $code]);
                        }
                    }
                } else {
                    $student = Student::create([
                        'code' => $code ?: 'STU-'.strtoupper(substr(uniqid(), -6)),
                        'user_information_id' => $userInfo->id,
                        'academic_year_id' => $academicYear->id,
                        'verification_status' => 'pending',
                        'status' => 'active',
                    ]);
                }

                // ── Resolve Major and Curriculum Enrollment ──────────────────────
                $majorName = trim($row['major_name'] ?? '');
                $degreeLevelName = trim($row['degree_level'] ?? '');
                $semesterName = trim($row['semester'] ?? '');
                $generationName = trim($row['generation'] ?? '');
                $shiftName = trim($row['shift'] ?? '');
                $yearLevel = trim($row['year_level_1_5'] ?? '');
                //     update when get  majorName  it get id in ui when prinew data it used id to sed for impit this

                if ($majorName && $student) {
                    $normalizedMajorName = $this->normalizeString($majorName);
                    $major = $this->getMajors()->first(fn ($m) => $this->normalizeString($m->name) === $normalizedMajorName);
                    if ($major) {
                        $majorDegreeLevel = null;
                        if ($degreeLevelName) {
                            $normalizedDegreeLevelName = $this->normalizeString($degreeLevelName);
                            $majorDegreeLevel = MajorDegreeLevel::where('major_id', $major->id)
                                ->with('degreeLevel')
                                ->get()
                                ->first(fn ($mdl) => $mdl->degreeLevel && $this->normalizeString($mdl->degreeLevel->name) === $normalizedDegreeLevelName);
                        } else {
                            $majorDegreeLevel = MajorDegreeLevel::where('major_id', $major->id)->first();
                        }

                        if ($majorDegreeLevel) {
                            $classAcademicYear = null;
                            $studyAcademicYearName = trim($row['study_academic_year'] ?? '');
                            if ($studyAcademicYearName) {
                                $normalizedStudyAcademicYearName = $this->normalizeString($studyAcademicYearName);
                                $classAcademicYear = $this->getAcademicYears()->first(fn ($ay) => $this->normalizeString($ay->name) === $normalizedStudyAcademicYearName);
                            }

                            if (!$classAcademicYear) {
                                $classAcademicYear = $academicYear;
                                $numericYearLevel = (int) ($yearLevel ?: 1);
                                if ($numericYearLevel > 1 && $academicYear) {
                                    if (preg_match('/^(\d{4})/', $academicYear->name, $matches)) {
                                        $startYear = (int) $matches[1];
                                        $classStartYear = $startYear + ($numericYearLevel - 1);
                                        $classEndYear = $classStartYear + 1;
                                        $classAcademicYearName = "{$classStartYear}-{$classEndYear}";

                                        $matchedClassAy = $this->getAcademicYears()->first(function ($ay) use ($classAcademicYearName) {
                                            return $this->normalizeString($ay->name) === $this->normalizeString($classAcademicYearName);
                                        });
                                        if ($matchedClassAy) {
                                            $classAcademicYear = $matchedClassAy;
                                        }
                                    }
                                }
                            }

                            $semester = null;
                            if ($semesterName) {
                                $normalizedSemesterName = $this->normalizeString($semesterName);
                                $semester = $this->getSemesters()
                                    ->where('academic_year_id', $classAcademicYear->id)
                                    ->first(fn ($sem) => $this->normalizeString($sem->name) === $normalizedSemesterName);
                            }
                            if (! $semester) {
                                $semester = $this->getSemesters()->where('academic_year_id', $classAcademicYear->id)->first();
                            }

                            // Find or resolve Generation
                            $generation = null;

                            if ($generationName) {
                                $normalizedGenerationName = $this->normalizeString($generationName);

                                $generation = $this->getAcademicYears()
                                    ->whereNotNull('generations')
                                    ->first(fn ($ay) => $this->normalizeString($ay->generations) === $normalizedGenerationName);
                            }

                            if (! $generation) {
                                $generation = $this->getAcademicYears()->whereNotNull('generations')->sortByDesc('id')->first();
                            }

                            // Find or resolve Shift
                            $shift = null;
                            if ($shiftName) {
                                $normalizedShiftName = $this->normalizeString($shiftName);
                                $shift = $this->getStudyShifts()->first(fn ($s) => $this->normalizeString($s->name) === $normalizedShiftName);
                            }
                            if (! $shift) {
                                $shift = $this->getStudyShifts()->first();
                            }

                            // Find or create Curriculum
                            $curriculum = Curriculum::where('major_degree_level_id', $majorDegreeLevel->id)
                                ->where('academic_year_id', $classAcademicYear->id)
                                ->where('year_level', $yearLevel ?: 1)
                                ->where('semester_id', $semester->id ?? null)
                                ->where('generation_id', $generation->id ?? null)
                                ->where('shift_id', $shift->id ?? null)
                                ->first();

                            if (! $curriculum) {
                                if (! $this->autoCreateCurriculum) {
                                    throw new \Exception('ថ្នាក់សិក្សាមិនទាន់បង្កើត (Class curriculum not created)');
                                }

                                $curriculumName = 'Year '.($yearLevel ?: 1).' - '.($semester?->name ?? '1');
                                if ($major) {
                                    $curriculumName .= ' - '.$major->name;
                                }
                                if ($shift) {
                                    $curriculumName .= ' ('.$shift->name.')';
                                }

                                $curriculum = Curriculum::create([
                                    'name' => $curriculumName,
                                    'major_degree_level_id' => $majorDegreeLevel->id,
                                    'academic_year_id' => $classAcademicYear->id,
                                    'semester_id' => $semester->id ?? null,
                                    'generation_id' => $generation->id ?? null,
                                    'shift_id' => $shift->id ?? null,
                                    'year_level' => $yearLevel ?: 1,
                                    'is_active' => true,
                                ]);
                            }

                            // Ensure student is enrolled in this specific class (curriculum), keeping historical enrollments intact
                            if (! $curriculum || ! $curriculum->id) {
                                throw new \Exception('Curriculum ID is required for enrollment.');
                            }
                            if (! $classAcademicYear || ! $classAcademicYear->id) {
                                throw new \Exception('Academic Year ID is required for enrollment.');
                            }
                            if (! $curriculum->semester_id) {
                                throw new \Exception('Semester ID is required for enrollment.');
                            }

                            $enrollment = StudentEnrollment::where('student_id', $student->id)
                                ->where('curriculum_id', $curriculum->id)
                                ->first();

                            if ($enrollment) {
                                if ($enrollment->status !== 'active') {
                                    $enrollment->update(['status' => 'active']);
                                }
                            } else {
                                StudentEnrollment::create([
                                    'student_id' => $student->id,
                                    'curriculum_id' => $curriculum->id,
                                    'academic_year_id' => $classAcademicYear->id,
                                    'semester_id' => $curriculum->semester_id,
                                    'status' => 'active',
                                ]);
                            }
                        }
                    }
                }
                DB::commit();
                $this->importedCount++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Student import row error: '.$e->getMessage(), ['row' => (array) $row]);
                $this->skippedCount++;
            }
        }
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    private ?\Illuminate\Database\Eloquent\Collection $academicYears = null;

    private ?\Illuminate\Database\Eloquent\Collection $majors = null;

    private ?\Illuminate\Database\Eloquent\Collection $studyShifts = null;

    private ?\Illuminate\Database\Eloquent\Collection $semesters = null;

    private function getAcademicYears()
    {
        if ($this->academicYears === null) {
            $this->academicYears = AcademicYear::all();
        }

        return $this->academicYears;
    }

    private function getMajors()
    {
        if ($this->majors === null) {
            $this->majors = Major::all();
        }

        return $this->majors;
    }

    private function getStudyShifts()
    {
        if ($this->studyShifts === null) {
            $this->studyShifts = StudyShift::all();
        }

        return $this->studyShifts;
    }

    private function getSemesters()
    {
        if ($this->semesters === null) {
            $this->semesters = Semester::all();
        }

        return $this->semesters;
    }

    private function normalizeString(?string $str): string
    {
        if ($str === null) {
            return '';
        }
        // Remove zero-width space (ZWSP) \x{200B}, zero-width non-joiner \x{200C}, zero-width joiner \x{200D}, byte order mark \x{FEFF}
        // and all regular and unicode whitespace characters.
        $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);

        return mb_strtolower($normalized, 'UTF-8');
    }
}
