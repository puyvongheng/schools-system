<?php

namespace App\Imports;

use App\Models\Educational\Structure\Department;
use App\Models\Educational\Teacher\Teacher;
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

class TeachersImport implements SkipsOnError, ToCollection, WithHeadingRow
{
    use SkipsErrors;

    private int $importedCount = 0;

    private int $skippedCount = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            $code = trim($row['code_optional'] ?? '');

            // ── Duplicate check ──────────────────────────────────────────────
            // Skip if email already exists on a User record
            if ($email && User::where('email', $email)->exists()) {
                $this->skippedCount++;

                continue;
            }

            // Skip if teacher code already exists
            if ($code && Teacher::where('code', $code)->exists()) {
                $this->skippedCount++;

                continue;
            }

            // ── Resolve Department ───────────────────────────────────────────
            $deptName = trim($row['department_name'] ?? '');
            $department = null;
            if ($deptName) {
                $department = Department::where('name', $deptName)->first();
            }

            // ── Resolve Position ─────────────────────────────────────────────
            $pos = strtolower(trim($row['position_teacherprincipalhead_of_departmentvice_principal'] ?? 'teacher'));
            if ($pos === 'management' || in_array($pos, ['rector', 'dean', 'head_of_department', 'vice_rector', 'principal', 'vice_principal']) || str_contains($pos, 'ថ្នាក់ដឹកនាំ')) {
                $pos = 'management';
            } else {
                $pos = 'teacher';
            }

            // ── Resolve Role ─────────────────────────────────────────────────
            $roleName = trim($row['role_optional'] ?? $row['role'] ?? $row['user_role'] ?? '');
            $assignedRole = 'Teacher';
            if ($roleName) {
                $roleModel = \Spatie\Permission\Models\Role::whereRaw('LOWER(name) = ?', [strtolower($roleName)])->first();
                if ($roleModel) {
                    $assignedRole = $roleModel->name;
                }
            }

            // ── Resolve Faculty ──────────────────────────────────────────────
            $facultyId = $department?->faculty_id;
            if (! $facultyId && auth()->check() && auth()->user()->faculty_id) {
                $facultyId = auth()->user()->faculty_id;
            }

            try {
                DB::beginTransaction();

                // ── Create User ──────────────────────────────────────────────
                $user = null;
                if ($email) {
                    $user = User::create([
                        'name' => trim(($row['first_name_latin'] ?? '').' '.($row['last_name_latin'] ?? '')),
                        'email' => $email,
                        'password' => Hash::make('password123'), // default password
                        'faculty_id' => $facultyId,
                    ]);
                    $user->assignRole($assignedRole);
                }

                // ── Create UserInformation ──────────────────────────────────
                $userInfo = UserInformation::create([
                    'first_name' => trim($row['first_name_khmer'] ?? ''),
                    'last_name' => trim($row['last_name_khmer'] ?? ''),
                    'latin_first_name' => trim($row['first_name_latin'] ?? ''),
                    'latin_last_name' => trim($row['last_name_latin'] ?? ''),
                    'gender' => strtolower(trim($row['gender_malefemale'] ?? 'male')),
                    'dob' => $row['date_of_birth_yyyy_mm_dd'] ?? null,
                    'phone' => trim($row['phone'] ?? ''),
                    'user_id' => $user?->id,
                ]);

                // ── Create Teacher ───────────────────────────────────────────
                Teacher::create([
                    'code' => $code ?: 'TCH-'.strtoupper(substr(uniqid(), -6)),
                    'user_information_id' => $userInfo->id,
                    'departments_id' => $department?->id,
                    'position' => $pos,
                ]);

                DB::commit();
                $this->importedCount++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Teacher import row error: '.$e->getMessage(), [
                    'row' => ($row instanceof \Illuminate\Support\Collection) ? $row->toArray() : (array) $row,
                ]);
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
}
