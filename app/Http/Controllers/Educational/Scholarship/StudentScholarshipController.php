<?php

namespace App\Http\Controllers\Educational\Scholarship;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Student\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class StudentScholarshipController extends Controller
{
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
            $exists = StudentScholarship::where('student_id', $validated['student_id'])
                ->where('scholarship_id', $validated['scholarship_id'])
                ->whereIn('status', ['pending', 'active'])
                ->exists();

            if ($exists) {
                return redirect()->back()->with('error', 'និស្សិតនេះមានការស្នើសុំ ឬកំពុងប្រើប្រាស់អាហារូបករណ៍នេះរួចហើយ ⚠️');
            }

            StudentScholarship::create($validated + ['status' => 'pending']);
            return redirect()->back()->with('success', 'បានស្នើសុំអាហារូបករណ៍ដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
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
