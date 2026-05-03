<?php

namespace App\Services\Educational;

use App\Models\Educational\Student\StudentRegistration;
use App\Models\Educational\TuitionFee\TuitionFee;
use Illuminate\Support\Facades\DB;
use Exception;

class StudentRegistrationService
{
    /**
     * Handle student registration and calculate tuition fee
     *
     * @param array $data containing student_id, major_id, academic_year_id, year_level, etc.
     */
    public function registerStudent(array $data)
    {
        return DB::transaction(function () use ($data) {
            // 1. Find the tuition fee based on major degree level and academic year
            $tuitionFee = TuitionFee::where('major_degree_level_id', $data['major_degree_level_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('year_level', $data['year_level'])
                ->first();

            if (!$tuitionFee) {
                throw new Exception("រកមិនឃើញកម្រៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សានេះទេ!");
            }

            // 2. Apply discount logic
            $baseFee = $tuitionFee->fee_amount ?? 0; 
            $discount = $data['discount_amount'] ?? 0; 
            
            if (isset($data['discount_percentage']) && $data['discount_percentage'] > 0) {
                $discount = $baseFee * ($data['discount_percentage'] / 100);
            }

            $finalFee = max(0, $baseFee - $discount);

            // 3. Create a registration record with status 'pending'
            $registration = StudentRegistration::create([
                'student_id'            => $data['student_id'],
                'academic_year_id'      => $data['academic_year_id'],
                'major_degree_level_id' => $data['major_degree_level_id'],
                'year_level'            => $data['year_level'],
                'total_fee'             => $baseFee,
                'discount_amount'       => $discount,
                'final_fee'             => $finalFee,
                'status'                => 'pending',
            ]);

            return $registration;
        });
    }
}
