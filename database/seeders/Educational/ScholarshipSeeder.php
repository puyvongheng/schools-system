<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Scholarship\ScholarshipCandidate;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Structure\MajorDegreeLevel;
use Carbon\Carbon;

class ScholarshipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed Scholarship Types
        $scholarships = [
            [
                'name' => 'អាហារូបករណ៍ ១០០% (Full Scholarship)',
                'discount_percent' => 100.00,
                'admin_fee' => 50.00,
                'valid_semesters' => 8,
                'min_gpa_required' => 3.50,
                'description' => 'សម្រាប់សិស្សពូកែទូទាំងប្រទេស ឬនិទ្ទេស A',
                'is_active' => true,
            ],
            [
                'name' => 'អាហារូបករណ៍ ៥០% (Half Scholarship)',
                'discount_percent' => 50.00,
                'admin_fee' => 20.00,
                'valid_semesters' => 8,
                'min_gpa_required' => 3.00,
                'description' => 'សម្រាប់សិស្សនិទ្ទេស B ឬ C',
                'is_active' => true,
            ],
            [
                'name' => 'អាហារូបករណ៍ ៣០% (Partial Scholarship)',
                'discount_percent' => 30.00,
                'admin_fee' => 10.00,
                'valid_semesters' => 8,
                'min_gpa_required' => 2.50,
                'description' => 'សម្រាប់សិស្សទូទៅ',
                'is_active' => true,
            ],
            [
                'name' => 'អាហារូបករណ៍ពិសេសសប្បុរសធម៌ (Special Charity)',
                'discount_percent' => 100.00,
                'admin_fee' => 0.00,
                'valid_semesters' => 8,
                'min_gpa_required' => 2.00,
                'description' => 'សម្រាប់សិស្សក្រីក្រ ឬមានបញ្ហាជីវភាពខ្លាំង',
                'is_active' => true,
            ],
        ];

        $scholarshipIds = [];
        foreach ($scholarships as $scholarship) {
            $s = Scholarship::updateOrCreate(
                ['name' => $scholarship['name']],
                $scholarship
            );
            $scholarshipIds[] = $s->id;
        }

        // 2. Seed Scholarship Candidates (Pre-students)
        $mdl = MajorDegreeLevel::first();
        $mdlId = $mdl ? $mdl->id : null;

        $candidates = [
            [
                'first_name' => 'សុខ',
                'last_name' => 'ចាន់ត្រា',
                'latin_first_name' => 'Sok',
                'latin_last_name' => 'Chantra',
                'gender' => 'male',
                'dob' => '2005-05-20',
                'id_number' => '012345678',
                'phone' => '012345678',
                'scholarship_id' => $scholarshipIds[0], // Full
                'major_degree_level_id' => $mdlId,
                'is_claimed' => false,
            ],
            [
                'first_name' => 'មករា',
                'last_name' => 'សីហា',
                'latin_first_name' => 'Makara',
                'latin_last_name' => 'Seyha',
                'gender' => 'female',
                'dob' => '2005-08-15',
                'id_number' => '098765432',
                'phone' => '098765432',
                'scholarship_id' => $scholarshipIds[1], // Half
                'major_degree_level_id' => $mdlId,
                'is_claimed' => false,
            ],
            [
                'first_name' => 'កុម្ភៈ',
                'last_name' => 'វិច្ឆិកា',
                'latin_first_name' => 'Kompheak',
                'latin_last_name' => 'Vicheka',
                'gender' => 'male',
                'dob' => '2005-11-10',
                'id_number' => '112233445',
                'phone' => '011223344',
                'scholarship_id' => $scholarshipIds[2], // Partial
                'major_degree_level_id' => $mdlId,
                'is_claimed' => false,
            ],
        ];

        foreach ($candidates as $candidate) {
            ScholarshipCandidate::updateOrCreate(
                ['id_number' => $candidate['id_number']],
                $candidate
            );
        }

        // 3. Seed Student Scholarships (Actual Claims)
        $student = Student::first();
        if ($student && $mdlId) {
            StudentScholarship::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'scholarship_id' => $scholarshipIds[0], // Give first student a Full Scholarship
                ],
                [
                    'major_degree_level_id' => $mdlId,
                    'status' => 'active',
                    'verified_by' => 1,
                    'verified_at' => Carbon::now(),
                    'remark' => 'ទទួលបានអាហារូបករណ៍តាមរយៈការប្រឡងប្រជែង',
                ]
            );

            // Mark one candidate as claimed if needed (optional logic)
            $claimedCandidate = ScholarshipCandidate::first();
            if ($claimedCandidate) {
                $claimedCandidate->update([
                    'is_claimed' => true,
                    'claimed_at' => Carbon::now(),
                    'claimed_by_student_id' => $student->id
                ]);
            }
        }
    }
}
