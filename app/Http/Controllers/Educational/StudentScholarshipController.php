<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\StudentScholarship;
use App\Models\Educational\Scholarship;
use App\Models\Educational\Student\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentScholarshipController extends Controller
{
    public function index(Request $request)
    {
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
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'scholarship_id' => 'required|exists:scholarships,id',
            'claim_document_url' => 'nullable|string',
            'remark' => 'nullable|string'
        ]);

        StudentScholarship::create($validated + ['status' => 'pending']);
        return redirect()->back()->with('success', 'បានស្នើសុំអាហារូបករណ៍ដោយជោគជ័យ ✅');
    }

    public function verify(Request $request, StudentScholarship $studentScholarship)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,revoked,expired',
            'remark' => 'nullable|string'
        ]);

        $studentScholarship->update([
            'status' => $validated['status'],
            'remark' => $validated['remark'],
            'verified_by' => auth()->id(),
            'verified_at' => now()
        ]);

        return redirect()->back()->with('success', 'បាន Verify ជោគជ័យ ✅');
    }

    public function destroy(StudentScholarship $studentScholarship)
    {
        $studentScholarship->delete();
        return redirect()->back()->with('success', 'បានលុបជោគជ័យ ✅');
    }
}
