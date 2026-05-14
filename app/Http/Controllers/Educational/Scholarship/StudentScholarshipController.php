<?php

namespace App\Http\Controllers\Educational\Scholarship;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Student\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\{Log, DB};
use App\Models\Educational\Scholarship\ScholarshipCandidate;
use App\Services\PdfService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentScholarshipController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scholarships.view', only: ['index', 'exportPdf']),
            new Middleware('permission:academic.scholarships.create', only: ['store']),
            new Middleware('permission:academic.scholarships.edit', only: ['verify']),
            new Middleware('permission:academic.scholarships.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        try {
            $query = StudentScholarship::with(['student.userInformation', 'scholarship', 'verifier']);

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            return Inertia::render('Educational/Scholarship/Claims', [
                'claims' => $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString(),
                'scholarships' => Scholarship::where('is_active', true)->get(),
                'students' => Student::with('userInformation')->get(),
                'filters' => $request->all(['status'])
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading student scholarship index: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'scholarship_id' => 'required|exists:scholarships,id',
            'claim_document_url' => 'nullable|string',
            'remark' => 'nullable|string'
        ]);
        try {
            $student = Student::with(['userInformation', 'latestEnrollment.curriculum'])->findOrFail($validated['student_id']);
            $userInfo = $student->userInformation;
            $studentMajorId = $student->latestEnrollment?->curriculum?->major_degree_level_id;
            if (!$userInfo) {
                return redirect()->back()->with('error', 'រកមិនឃើញព័ត៌មាននិស្សិត ❌');
            }
            // Verify against ScholarshipCandidate
            $candidate = ScholarshipCandidate::where('first_name', $userInfo->first_name)
                ->where('last_name', $userInfo->last_name)
                ->where('latin_first_name', $userInfo->latin_first_name)
                ->where('latin_last_name', $userInfo->latin_last_name)
                ->where('gender', $userInfo->gender)
                ->whereDate('dob', $userInfo->dob)
                ->where('scholarship_id', $validated['scholarship_id'])
                ->where('major_degree_level_id', $studentMajorId)
                ->where('is_claimed', false)
                ->first();

            if (!$candidate) {
                return redirect()->back()->with('error', 'និស្សិតនេះមិនស្ថិតក្នុងបញ្ជីបេក្ខភាពអាហារូបករណ៍ ឬព័ត៌មាន/ជំនាញមិនត្រូវគ្នា ⚠️');
            }



            $exists = StudentScholarship::where('student_id', $validated['student_id'])
                ->where('scholarship_id', $validated['scholarship_id'])
                ->whereIn('status', ['pending', 'active'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'និស្សិតនេះមានការស្នើសុំ ឬកំពុងប្រើប្រាស់អាហារូបករណ៍នេះរួចហើយ ⚠️');
            }

            DB::beginTransaction();

            StudentScholarship::create($validated + ['status' => 'pending']);

            // Mark candidate as claimed
            $candidate->update([
                'is_claimed' => true,
                'claimed_at' => now(),
                'claimed_by_student_id' => $student->id
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'បានស្នើសុំអាហារូបករណ៍ដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            if (isset($candidate))
                DB::rollBack();
            Log::error("Failed to store student scholarship: " . $e->getMessage(), ['request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការស្នើសុំ ❌');
        }
    }

    public function verify(Request $request, StudentScholarship $studentScholarship)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,revoked,expired',
            'remark' => 'nullable|string'
        ]);

        try {
            $studentScholarship->update([
                'status' => $validated['status'],
                'remark' => $validated['remark'],
                'verified_by' => auth()->id(),
                'verified_at' => now()
            ]);
            return redirect()->back()->with('success', 'បាន Verify ជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to verify student scholarship: " . $e->getMessage(), ['id' => $studentScholarship->id]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការ Verify ❌');
        }
    }

    public function exportPdf(Request $request)
    {
        $query = StudentScholarship::with(['student.userInformation', 'scholarship', 'verifier']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $claims = $query->orderBy('created_at', 'desc')->get();

        $html = view('Educational.pdf.scholarship.claims', [
            'claims' => $claims,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
        $mpdf->SetTitle('បញ្ជីការស្នើសុំអាហារូបករណ៍');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('scholarship_claims.pdf', 'I');
    }

    public function destroy(StudentScholarship $studentScholarship)
    {
        try {
            $studentScholarship->delete();
            return redirect()->back()->with('success', 'បានលុបជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete student scholarship: " . $e->getMessage(), ['id' => $studentScholarship->id]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
