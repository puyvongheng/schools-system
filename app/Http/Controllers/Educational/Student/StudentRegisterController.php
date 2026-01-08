<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

use App\Models\Educational\StudentRegister;
use App\Models\Educational\StudentEnrollment;
use App\Models\Educational\MajorPricing;
use App\Models\Educational\Student;

class StudentRegisterController extends Controller
{
    /**
     * 🧾 Fetch all student registrations (with relations)
     */
    public function index0(Request $request)
    {
        try {

            // $query = StudentRegister::with([
            //     'student.userInformation',
            //     'studentEnrollment.academicYear',
            //     'studentEnrollment.major',
            //     'majorPricing.majorDegreeLevel.major.department.faculty',
            // ]);

            // // Optional filters
            // if ($request->student_id) {
            //     $query->where('student_id', $request->student_id);
            // }

            // if ($request->academic_year_id) {
            //     $query->whereHas('studentEnrollment', function ($q) use ($request) {
            //         $q->where('academic_year_id', $request->academic_year_id);
            //     });
            // }

            // $data = $query->orderBy('id', 'desc')->get();

            $data = StudentRegister::all();

            return response()->json([
                'success' => true,
                'message' => 'ទាញយកព័ត៌មានការចុះឈ្មោះវគ្គសិក្សាបានជោគជ័យ ✅',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to fetch student registers', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'បរាជ័យក្នុងការទាញយកទិន្នន័យdddss ❌'], 500);
        }
    }







    





    /**
     * ➕ Register student into course (with pricing)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'major_pricing_id' => 'nullable|exists:major_pricings,id',
        ]);

        try {
            DB::beginTransaction();

            $student = Student::findOrFail($validated['student_id']);
            $pricing = !empty($validated['major_pricing_id'])
                ? MajorPricing::find($validated['major_pricing_id'])
                : null;

            $tuitionFee = $pricing ? $pricing->final_fee : 0;

            $register = StudentRegister::create([
                'student_id' => $student->id,
                'student_enrollment_id' => $validated['student_enrollment_id'],
                'major_pricing_id' => $validated['major_pricing_id'] ?? null,
                'tuition_fee' => $tuitionFee,
                'status' => 'registered',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'ការចុះឈ្មោះវគ្គសិក្សាត្រូវបានបញ្ចប់ដោយជោគជ័យ ✅',
                'data' => $register->load([
                    'student.userInformation',
                    'studentEnrollment.academicYear',
                    'majorPricing.majorDegreeLevel.major',
                ]),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Failed to register student', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'បរាជ័យក្នុងការចុះឈ្មោះ ❌'], 500);
        }
    }

    /**
     * 📋 Show one student registration
     */
    public function show($id)
    {
        try {
            $register = StudentRegister::with([
                'student.userInformation',
                'studentEnrollment.academicYear',
                'majorPricing.majorDegreeLevel.major.department.faculty',
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $register,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to fetch registration detail', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញការចុះឈ្មោះនេះ ❌'], 404);
        }
    }

    /**
     * ✏️ Update status or fee
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:registered,ongoing,completed,dropped,failed',
            'tuition_fee' => 'nullable|numeric|min:0',
        ]);

        try {
            $register = StudentRegister::findOrFail($id);
            $register->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'បានធ្វើបច្ចុប្បន្នភាពការចុះឈ្មោះ ✅',
                'data' => $register,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Failed to update register', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌'], 500);
        }
    }

    /**
     * 🗑️ Delete registration record
     */
    public function destroy($id)
    {
        try {
            $register = StudentRegister::findOrFail($id);
            $register->delete();

            return response()->json(['success' => true, 'message' => 'បានលុបការចុះឈ្មោះដោយជោគជ័យ ✅']);
        } catch (\Exception $e) {
            Log::error('❌ Failed to delete register', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'បរាជ័យក្នុងការលុប ❌'], 500);
        }
    }
}
