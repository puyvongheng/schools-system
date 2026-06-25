<?php

namespace App\Imports;

use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SubjectsImport implements SkipsOnError, ToCollection, WithHeadingRow
{
    use SkipsErrors;

    private int $importedCount = 0;

    private int $skippedCount = 0;

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $name = trim($row['subject_name'] ?? '');
            $code = trim($row['code_optional'] ?? '');
            $credit = (isset($row['credit_optional']) && trim($row['credit_optional']) !== '') ? (int) $row['credit_optional'] : 3;

            if (! $name) {
                $this->skippedCount++;

                continue;
            }

            // ── Resolve Faculty ──────────────────────────────────────────────
            $facName = trim($row['faculty_name'] ?? '');
            $faculty = null;

            if (auth()->check() && auth()->user()->faculty_id) {
                // Multi-tenancy: restrict to administrator's faculty
                $faculty = Faculty::find(auth()->user()->faculty_id);
            } elseif ($facName) {
                $faculty = Faculty::where('name', $facName)->first();
            }

            if (! $faculty) {
                $this->skippedCount++;

                continue;
            }

            // ── Duplicate Check ──────────────────────────────────────────────
            // Skip if name already exists in this faculty
            if (Subject::where('name', $name)->where('faculty_id', $faculty->id)->exists()) {
                $this->skippedCount++;

                continue;
            }

            // Skip if code already exists in this faculty
            if ($code && Subject::where('code', $code)->where('faculty_id', $faculty->id)->exists()) {
                $this->skippedCount++;

                continue;
            }

            try {
                DB::beginTransaction();

                Subject::create([
                    'name' => $name,
                    'code' => $code ?: 'SUB-'.strtoupper(substr(uniqid(), -6)),
                    'faculty_id' => $faculty->id,
                    'credit' => $credit,
                ]);

                DB::commit();
                $this->importedCount++;
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Subject import row error: '.$e->getMessage(), [
                    'row' => ($row instanceof Collection) ? $row->toArray() : (array) $row,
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
