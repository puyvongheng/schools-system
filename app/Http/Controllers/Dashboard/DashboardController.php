<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\RoomManagement\Room;
use Inertia\Inertia;
use Carbon\Carbon;

use App\Models\Educational\Student;
use App\Models\Educational\StudentEnrollment;
use App\Models\Educational\StudentPayment;
use App\Models\Educational\Teacher;




use App\Models\Educational\PublicRegister\Applicant;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{
    public function index()
    {

        $totalNewApplicants = Applicant::where('status', 'pending')
            // ->whereYear('created_at', now()->year)
            ->count();

        $totalRoom = Room::count();

        
        $totalMajorDegreeLevel = MajorDegreeLevel::count();

        $totalTeacher = Teacher::count();

        $applicantsByMonth = Applicant::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->whereYear('created_at', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();




        $topMajors = Applicant::selectRaw('major_pricing_id, COUNT(*) as total')
            ->whereNotNull('major_pricing_id')
            ->groupBy('major_pricing_id')
            ->orderByDesc('total')
            ->with([
                'majorPricing.majorDegreeLevel.major',
                'majorPricing.majorDegreeLevel.degreeLevel',
            ])
            ->take(5)
            ->get();

            










                   // 1️⃣ Total students
        $totalStudents = Student::count();

        $studentsByAcademicYearGender = Student::join(
            'user_information',
            'students.user_information_id',
            '=',
            'user_information.id'
        )
            ->join(
                'academic_years',
                'students.academic_year_id',
                '=',
                'academic_years.id'
            )

             ->selectRaw("
                academic_years.name AS academic_year,
                COUNT(students.id) AS total_students,
                SUM(CASE WHEN user_information.gender = 'male' THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN user_information.gender = 'female' THEN 1 ELSE 0 END) AS female
            ")
            ->groupBy('academic_years.name')
            ->orderBy('academic_years.name')
            ->get();


        $totalStudentPaymentVerifiedThisYear = StudentPayment::where('verify_status', 'verified')
            ->whereYear('created_at', now()->year)
            ->sum('amount_paid');


        $totalStudentPaymentpendingThisYear = StudentPayment::where('verify_status', 'pending')
            ->whereYear('created_at', now()->year)
            ->count();

            

        // 2️⃣ Total students by Major (LATEST enrollment only)
        $studentsByMajor = StudentEnrollment::selectRaw('major_id, COUNT(*) as total')
            ->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')
                  ->from('student_enrollments')
                  ->groupBy('student_id');
            })
            ->groupBy('major_id')
            ->with('major:id,name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'major' => $row->major->name ?? '-',
                'total' => $row->total,
            ]);


        // 3️⃣ Total students by Major + Year Level (LATEST only)
        $studentsByMajorYear = StudentEnrollment::selectRaw(
                'major_id, year_level, COUNT(*) as total'
            )
            ->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')
                  ->from('student_enrollments')
                  ->groupBy('student_id');
            })
            ->groupBy('major_id', 'year_level')
            ->with([
                'major:id,name',
                'major.majorDegreeLevel.degreeLevel:id,name',
            ])
          ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'major'      => $row->major->name ?? '-',
            'degree'     => $row->major
                ?->majorDegreeLevel
                ?->degreeLevel
                ?->name ?? '-',
                'year_level' => $row->year_level,
                'total'      => $row->total,
            ]);






        $applicantsByProvince = Applicant::selectRaw(
            'tb_province.khmer as province, COUNT(*) as total'
        )
            ->join('applicant_details', 'applicants.id', '=', 'applicant_details.applicant_id')
            ->join(
                'tb_province',
                DB::raw('tb_province.code COLLATE utf8mb4_unicode_ci'),
                '=',
                DB::raw('applicant_details.current_province COLLATE utf8mb4_unicode_ci')
            )
            ->groupBy('tb_province.khmer')
            ->orderByDesc('total')
            ->get();



        $applicantsByDistrict = Applicant::selectRaw(
            'tb_district.khmer as district, COUNT(*) as total'
        )
            ->join('applicant_details', 'applicants.id', '=', 'applicant_details.applicant_id')
            ->join(
                'tb_district',
                DB::raw('tb_district.code COLLATE utf8mb4_unicode_ci'),
                '=',
                DB::raw('applicant_details.current_district COLLATE utf8mb4_unicode_ci')
            )
            ->groupBy('tb_district.khmer')
            ->orderByDesc('total')
            ->get();


      


        return Inertia::render('Dashboard/Index', [
            'totalNewApplicants' => $totalNewApplicants,

            'totalStudentPaymentVerifiedThisYear' => $totalStudentPaymentVerifiedThisYear,
            'totalStudentPaymentpendingThisYear' => $totalStudentPaymentpendingThisYear,

            
            'totalRoom' => $totalRoom,



            
            'totalMajorDegreeLevel' => $totalMajorDegreeLevel,
            'totalTeacher' => $totalTeacher,
            'studentsByAcademicYearGender'=> $studentsByAcademicYearGender,

            
            

            'chart' => [
                'categories' => $applicantsByMonth->map(
                    fn($i) =>
                    Carbon::create()->month($i->month)->format('M')
                ),
                'data' => $applicantsByMonth->pluck('total'),
            ],


            'topMajors' => $topMajors->map(function ($row) {
                return [
                    'major'  => $row->majorPricing->majorDegreeLevel->major->name ?? '-',
                    'degree' => $row->majorPricing->majorDegreeLevel->degreeLevel->name ?? '-',
                    'total'  => $row->total,
                ];
            }),


            'studentsByLocation' => [
                'province' => $applicantsByProvince,
                'district' => $applicantsByDistrict,
            ],



            'totalStudents'          => $totalStudents,
            'studentsByMajor'        => $studentsByMajor,
            'studentsByMajorYear'    => $studentsByMajorYear,


        ]);







        
    
    }
    




}
