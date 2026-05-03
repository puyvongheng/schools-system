<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;

class EducationalStructureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Degree Levels (កម្រិតសិក្សា)
        $bachelor = DegreeLevel::updateOrCreate(['code' => 'BD'], ['name' => 'បរិញ្ញាបត្រ', 'duration_years' => 4]);
        $associate = DegreeLevel::updateOrCreate(['code' => 'AD'], ['name' => 'បរិញ្ញាបត្ររង', 'duration_years' => 2]);
        $master = DegreeLevel::updateOrCreate(['code' => 'MD'], ['name' => 'បរិញ្ញាបត្រជាន់ខ្ពស់', 'duration_years' => 2]);

        // 2. Faculties (មហាវិទ្យាល័យទាំង ៥)
        
        // F1: វិទ្យាសាស្ត្រ និងបច្ចេកវិទ្យា
        $f1 = Faculty::updateOrCreate(['name' => 'វិទ្យាសាស្ត្រ និងបច្ចេកវិទ្យា']);
        $d1_1 = Department::updateOrCreate(['name' => 'បច្ចេកវិទ្យាព័ត៌មាន', 'faculty_id' => $f1->id]);
        $m1_1_1 = Major::updateOrCreate(['name' => 'វិទ្យាសាស្ត្រកុំព្យូទ័រ', 'department_id' => $d1_1->id], ['code' => 'CS']);
        $m1_1_2 = Major::updateOrCreate(['name' => 'បណ្តាញកុំព្យូទ័រ', 'department_id' => $d1_1->id], ['code' => 'NET']);

        // F2: គ្រប់គ្រងអាជីវកម្ម និងសេដ្ឋកិច្ច
        $f2 = Faculty::updateOrCreate(['name' => 'គ្រប់គ្រងអាជីវកម្ម និងសេដ្ឋកិច្ច']);
        $d2_1 = Department::updateOrCreate(['name' => 'គណនេយ្យ និងហិរញ្ញវត្ថុ', 'faculty_id' => $f2->id]);
        $m2_1_1 = Major::updateOrCreate(['name' => 'គណនេយ្យ', 'department_id' => $d2_1->id], ['code' => 'ACC']);
        $m2_1_2 = Major::updateOrCreate(['name' => 'គ្រប់គ្រងពាណិជ្ជកម្ម', 'department_id' => $d2_1->id], ['code' => 'BBA']);

        // F3: មនុស្សសាស្ត្រ និងភាសាបរទេស
        $f3 = Faculty::updateOrCreate(['name' => 'មនុស្សសាស្ត្រ និងភាសាបរទេស']);
        $d3_1 = Department::updateOrCreate(['name' => 'ភាសាអង់គ្លេស', 'faculty_id' => $f3->id]);
        $m3_1_1 = Major::updateOrCreate(['name' => 'អក្សរសាស្ត្រអង់គ្លេស', 'department_id' => $d3_1->id], ['code' => 'ELL']);

        // F4: កសិកម្ម និងអភិវឌ្ឍន៍ជនបទ
        $f4 = Faculty::updateOrCreate(['name' => 'កសិកម្ម និងអភិវឌ្ឍន៍ជនបទ']);
        $d4_1 = Department::updateOrCreate(['name' => 'វិទ្យាសាស្ត្រកសិកម្ម', 'faculty_id' => $f4->id]);
        $m4_1_1 = Major::updateOrCreate(['name' => 'កសិកម្មទូទៅ', 'department_id' => $d4_1->id], ['code' => 'AGRI']);

        // F5: វិទ្យាសាស្ត្រសង្គម និងច្បាប់
        $f5 = Faculty::updateOrCreate(['name' => 'វិទ្យាសាស្ត្រសង្គម និងច្បាប់']);
        $d5_1 = Department::updateOrCreate(['name' => 'ច្បាប់', 'faculty_id' => $f5->id]);
        $m5_1_1 = Major::updateOrCreate(['name' => 'នីតិសាស្ត្រ', 'department_id' => $d5_1->id], ['code' => 'LAW']);

        // 3. Link Major Degree Levels (តម្លៃសិក្សា និងកម្រិត)
        $majors_all = [$m1_1_1, $m1_1_2, $m2_1_1, $m2_1_2, $m3_1_1, $m4_1_1, $m5_1_1];
        foreach ($majors_all as $m) {
            MajorDegreeLevel::updateOrCreate(
                ['major_id' => $m->id, 'degree_level_id' => $bachelor->id],
                ['tuition_fee' => 500.00, 'duration_years' => 4, 'is_active' => true]
            );
        }

        // 4. Subjects (មុខវិជ្ជាសរុបជាង ២០)
        
        // --- IT Subjects ---
        $it_subs = [
            ['IT101', 'មូលដ្ឋានគ្រឹះនៃការសរសេរកម្មវិធី'],
            ['IT102', 'ប្រព័ន្ធមូលដ្ឋានទិន្នន័យ'],
            ['IT103', 'បណ្តាញកុំព្យូទ័រ'],
            ['IT104', 'រចនាសម្ព័ន្ធទិន្នន័យ'],
            ['IT105', 'សន្តិសុខបណ្តាញ'],
            ['IT106', 'ការអភិវឌ្ឍគេហទំព័រ'],
            ['IT107', 'ប្រព័ន្ធប្រតិបត្តិការ'],
        ];
        foreach ($it_subs as $s) {
            Subject::updateOrCreate(['code' => $s[0], 'major_id' => $m1_1_1->id], ['name' => $s[1], 'credit' => 3]);
        }

        // --- Business Subjects ---
        $bus_subs = [
            ['ACC101', 'គណនេយ្យហិរញ្ញវត្ថុ ១'],
            ['ACC102', 'គណនេយ្យថ្លៃដើម'],
            ['MGT101', 'គោលការណ៍គ្រប់គ្រង'],
            ['MKT101', 'គោលការណ៍ទីផ្សារ'],
            ['ECO101', 'សេដ្ឋកិច្ចមីក្រូ'],
            ['FIN101', 'គ្រប់គ្រងហិរញ្ញវត្ថុ'],
        ];
        foreach ($bus_subs as $s) {
            Subject::updateOrCreate(['code' => $s[0], 'major_id' => $m2_1_1->id], ['name' => $s[1], 'credit' => 3]);
        }

        // --- English Subjects ---
        $eng_subs = [
            ['ENG101', 'វេយ្យាករណ៍អង់គ្លេស'],
            ['ENG102', 'ការសរសេរតែងសេចក្តី'],
            ['ENG103', 'អក្សរសាស្ត្រពិភពលោក'],
            ['ENG104', 'ជំនាញនិយាយ'],
        ];
        foreach ($eng_subs as $s) {
            Subject::updateOrCreate(['code' => $s[0], 'major_id' => $m3_1_1->id], ['name' => $s[1], 'credit' => 3]);
        }

        // --- Agriculture Subjects ---
        $ag_subs = [
            ['AGR101', 'វិទ្យាសាស្ត្រដី'],
            ['AGR102', 'ការដាំដុះដំណាំ'],
            ['AGR103', 'បសុព្យាបាល'],
        ];
        foreach ($ag_subs as $s) {
            Subject::updateOrCreate(['code' => $s[0], 'major_id' => $m4_1_1->id], ['name' => $s[1], 'credit' => 3]);
        }

        // --- Law Subjects ---
        $law_subs = [
            ['LAW101', 'ច្បាប់រដ្ឋប្បវេណី'],
            ['LAW102', 'ច្បាប់ព្រហ្មទណ្ឌ'],
            ['LAW103', 'ច្បាប់រដ្ឋធម្មនុញ្ញ'],
            ['LAW104', 'នីតិរដ្ឋបាល'],
        ];
        foreach ($law_subs as $s) {
            Subject::updateOrCreate(['code' => $s[0], 'major_id' => $m5_1_1->id], ['name' => $s[1], 'credit' => 3]);
        }
    }
}
