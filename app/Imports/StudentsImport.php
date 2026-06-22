<?php

namespace App\Imports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Structure\Major;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Illuminate\Support\Collection;

class StudentsImport implements ToCollection, WithHeadingRow, SkipsOnError
{
    use SkipsErrors;

    private int $importedCount = 0;
    private int $skippedCount  = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            $code  = trim($row['code_optional'] ?? '');

            // ── Duplicate check ──────────────────────────────────────────────
            // Skip if email already exists on a User record
            if ($email && User::where('email', $email)->exists()) {
                $this->skippedCount++;
                continue;
            }

            // Skip if student code already exists
            if ($code && Student::where('code', $code)->exists()) {
                $this->skippedCount++;
                continue;
            }

            // ── Resolve Academic Year ─────────────────────────────────────────
            $academicYearName = trim($row['academic_year_name'] ?? '');
            $academicYear = AcademicYear::where('name', $academicYearName)->first()
                         ?? AcademicYear::latest('id')->first();

            if (!$academicYear) {
                $this->skippedCount++;
                continue;
            }

            try {
                DB::beginTransaction();

                // ── Create User ──────────────────────────────────────────────
                $user = null;
                if ($email) {
                    $user = User::create([
                        'name'     => trim(($row['first_name_latin'] ?? '') . ' ' . ($row['last_name_latin'] ?? '')),
                        'email'    => $email,
                        'password' => Hash::make('password123'), // default password
                    ]);
                    $user->assignRole('Student');
                }

                // ── Create UserInformation ──────────────────────────────────
                $userInfo = UserInformation::create([
                    'first_name'  => trim($row['first_name_khmer']  ?? ''),
                    'last_name'   => trim($row['last_name_khmer']   ?? ''),
                    'latin_first_name' => trim($row['first_name_latin'] ?? ''),
                    'latin_last_name'  => trim($row['last_name_latin']  ?? ''),
                    'gender'      => strtolower(trim($row['gender_malefemale'] ?? 'male')),
                    'dob'         => $row['date_of_birth_yyyy_mm_dd'] ?? null,
                    'phone'       => trim($row['phone'] ?? ''),
                    'user_id'     => $user?->id,
                ]);

                // ── Create Student ───────────────────────────────────────────
                Student::create([
                    'code'                => $code ?: 'STU-' . strtoupper(substr(uniqid(), -6)),
                    'user_information_id' => $userInfo->id,
                    'academic_year_id'    => $academicYear->id,
                    'verification_status' => 'pending',
                    'status'              => 'active',
                ]);

                DB::commit();
                $this->importedCount++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Student import row error: ' . $e->getMessage(), ['row' => $row->toArray()]);
                $this->skippedCount++;
            }
        }
    }

    public function getImportedCount(): int { return $this->importedCount; }
    public function getSkippedCount(): int  { return $this->skippedCount; }
}
