<?php

namespace Database\Seeders\Clinic;

use Illuminate\Database\Seeder;
use App\Models\clinic\ClinicDoctor;
use App\Models\clinic\ClinicPatient;
use App\Models\clinic\ClinicMedicineCategory;
use App\Models\clinic\ClinicInventory;
use App\Models\clinic\ClinicInventoryBatch;
use App\Models\clinic\ClinicAppointment;
use App\Models\clinic\ClinicBilling;
use App\Models\clinic\ClinicBillingItem;
use App\Models\clinic\ClinicConsultation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClinicSeeder extends Seeder
{
    public function run()
    {
        // 0. Cleanup
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        ClinicBillingItem::truncate();
        ClinicBilling::truncate();
        ClinicAppointment::truncate();
        ClinicConsultation::truncate();
        ClinicInventoryBatch::truncate();
        ClinicInventory::truncate();
        ClinicMedicineCategory::truncate();
        ClinicPatient::truncate();
        ClinicDoctor::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Doctors - 10 items (Linked to Users)
        $specialtiesKh = ['វេជ្ជសាស្ត្រទូទៅ', 'រោគកុមារ', 'រោគបេះដូង', 'រោគសើស្បែក', 'ទន្តសាស្ត្រ'];
        $lastNames = ['សុខ', 'ចាន់', 'ហេង', 'ជា', 'ម៉ៅ', 'លី', 'ពេជ្រ', 'ស្រី', 'ទូច', 'សីហា'];

        for ($i = 0; $i < 10; $i++) {
            $user = User::create([
                'name' => 'Dr. ' . $lastNames[$i],
                'email' => 'doctor' . ($i + 1) . '@clinic.com',
                'password' => bcrypt('password'),
            ]);

            ClinicDoctor::create([
                'user_id' => $user->id,
                'specialization' => $specialtiesKh[rand(0, 4)],
                'experience_years' => rand(2, 20),
            ]);
        }
        $doctors = ClinicDoctor::all();

        // 2. Medicine Categories
        $medCats = [
            ['name' => 'ថ្នាំផ្សះ (Antibiotics)', 'slug' => 'antibiotics'],
            ['name' => 'ថ្នាំបំបាត់ការឈឺចាប់ (Painkillers)', 'slug' => 'painkillers'],
            ['name' => 'វីតាមីន (Vitamins)', 'slug' => 'vitamins'],
            ['name' => 'ថ្នាំជំនួយ (Supplements)', 'slug' => 'supplements'],
            ['name' => 'វ៉ាក់សាំង (Vaccines)', 'slug' => 'vaccines'],
            ['name' => 'ថ្នាំលាប (Topical Cream)', 'slug' => 'topical'],
        ];
        foreach ($medCats as $cat) {
            ClinicMedicineCategory::create($cat);
        }
        $cats = ClinicMedicineCategory::all();

        // 3. Inventory (Medicine) - 30 items
        $medicines = [
            ['name' => 'Paracetamol (ប៉ារ៉ាសេតាម៉ុល)', 'price' => 2.50, 'cost' => 1.20],
            ['name' => 'Amoxicillin (អាម៉ុកស៊ីស៊ីលីន)', 'price' => 5.00, 'cost' => 3.00],
            ['name' => 'Vitamin C (វីតាមីន សេ)', 'price' => 3.50, 'cost' => 1.50],
            ['name' => 'Ibuprofen (អ៊ីប៊ុយប្រូហ្វេន)', 'price' => 4.00, 'cost' => 2.00],
            ['name' => 'Omeprazole (អូមេប្រាហ្សូល)', 'price' => 6.50, 'cost' => 4.00],
            ['name' => 'Cetirizine (សេទីរីហ្ស៊ីន)', 'price' => 3.00, 'cost' => 1.00],
            ['name' => 'Metformin (មេតហ្វរមីន)', 'price' => 8.00, 'cost' => 5.50],
            ['name' => 'Amlodipine (អាមឡូឌីភីន)', 'price' => 7.00, 'cost' => 4.50],
            ['name' => 'Betadine Solution (បេតាឌីន)', 'price' => 4.50, 'cost' => 2.50],
            ['name' => 'Saline Spray (ទឹកអំបិលបាញ់ច្រមុះ)', 'price' => 3.50, 'cost' => 2.00],
        ];

        for ($j = 1; $j <= 30; $j++) {
            $base = $medicines[rand(0, 9)];
            $inv = ClinicInventory::create([
                'category_id' => $cats->random()->id,
                'medicine_name' => $j > 10 ? $base['name'] . ' ' . $j : $base['name'],
                'unit_name' => 'Box',
                'subunit_name' => 'Tablet',
                'conversion_factor' => 10,
            ]);

            ClinicInventoryBatch::create([
                'inventory_id' => $inv->id,
                'batch_number' => 'BATCH-' . rand(100, 999),
                'supplier_name' => 'ក្រុមហ៊ុនឱសថ ហ្វាម៉ា (Pharma Group)',
                'purchase_date' => now()->subDays(rand(1, 30)),
                'expiry_date' => now()->addYears(2),
                'cost_price' => $base['cost'],
                'selling_price' => $base['price'],
                'qty_units' => rand(10, 50),
                'qty_subunits' => 0,
            ]);
        }
        $invItems = ClinicInventory::all();

        // 4. Patients - 30 items
        $lastNamesKh = ['សុខ', 'ចាន់', 'ហេង', 'ជា', 'ម៉ៅ', 'លី', 'ពេជ្រ', 'ស្រី', 'ទូច', 'សីហា'];
        $firstNamesKh = ['ភក្តី', 'បញ្ញា', 'សុភ័ក្រ', 'រចនា', 'សុជាតា', 'សុវណ្ណ', 'រតនា', 'មរកត', 'ធីតា', 'សេរី'];

        for ($p = 1; $p <= 30; $p++) {
            ClinicPatient::create([
                'full_name' => $lastNamesKh[rand(0, 9)] . ' ' . $firstNamesKh[rand(0, 9)],
                'gender' => rand(0, 1) ? 'male' : 'female',
                'dob' => now()->subYears(rand(1, 60)),
                'phone' => '0' . rand(10, 99) . rand(100000, 999999),
                'address' => 'រាជធានីភ្នំពេញ (Phnom Penh)',
            ]);
        }
        $patients = ClinicPatient::all();

        // 5. Appointments, Consultations & Billing - 30 items
        for ($a = 1; $a <= 30; $a++) {
            $patient = $patients->random();
            $doctor = $doctors->random();
            $status = ['pending', 'completed', 'cancelled'][rand(0, 2)];

            $app = ClinicAppointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_date' => now()->addDays(rand(-5, 5)),
                'status' => $status,
            ]);

            if ($status === 'completed') {
                $con = ClinicConsultation::create([
                    'appointment_id' => $app->id,
                    'symptoms' => 'ក្តៅខ្លួន ឈឺក្បាល (Fever & Headache)',
                    'diagnosis' => 'គ្រុនផ្ដាសាយធំ (Flu Infuenza)',
                    'notes' => 'សម្រាកឱ្យបានច្រើន (Heavy Rest Required)',
                ]);

                $bill = ClinicBilling::create([
                    'patient_id' => $patient->id,
                    'consultation_id' => $con->id,
                    'consultation_fee' => 10,
                    'medicine_fee' => 0,
                    'total' => 10,
                    'status' => 'paid',
                    'payment_method' => 'cash',
                    'paid_at' => now(),
                ]);

                $med = $invItems->random();
                $qty = rand(1, 2);
                ClinicBillingItem::create([
                    'billing_id' => $bill->id,
                    'inventory_id' => $med->id,
                    'qty' => $qty,
                    'price' => $med->batches()->first()?->selling_price ?? 5.00,
                    'subtotal' => ($med->batches()->first()?->selling_price ?? 5.00) * $qty,
                ]);

                $newTotal = 10 + (($med->batches()->first()?->selling_price ?? 5.00) * $qty);
                $bill->update([
                    'medicine_fee' => $newTotal - 10,
                    'total' => $newTotal
                ]);
            }
        }
    }
}
