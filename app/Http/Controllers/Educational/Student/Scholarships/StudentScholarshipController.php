<?php

namespace App\Http\Controllers\Educational\Student\Scholarships;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Scholarship\StudentScholarship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentScholarshipController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scholarships.create', only: ['store']),
            new Middleware('permission:academic.scholarships.edit', only: ['update']),
            new Middleware('permission:academic.scholarships.delete', only: ['destroy']),
        ];
    }
    public function store(Request $request, Student $student)
    {
        $request->validate([
            'scholarship_id' => 'required|exists:scholarships,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'status' => 'required|in:active,pending,expired,suspended',
            'remark' => 'nullable|string',
        ]);

        // Check if student already has this scholarship for this specific major_degree_level
        $exists = StudentScholarship::where('student_id', $student->id)
            ->where('scholarship_id', $request->scholarship_id)
            ->where('major_degree_level_id', $request->major_degree_level_id)
            ->whereIn('status', ['active', 'pending'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'អាហារូបករណ៍នេះត្រូវបានផ្តល់ឱ្យសិស្សរួចហើយក្នុងជំនាញនេះ! (Student already has this scholarship for this major)');
        }

        StudentScholarship::create([
            'student_id' => $student->id,
            'scholarship_id' => $request->scholarship_id,
            'major_degree_level_id' => $request->major_degree_level_id,
            'status' => $request->status,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'remark' => $request->remark,
        ]);

        return back()->with('success', 'បានផ្តល់អាហារូបករណ៍ដល់សិស្សជោគជ័យ ✅');
    }

    public function update(Request $request, StudentScholarship $studentScholarship)
    {
        $request->validate([
            'status' => 'required|in:active,pending,expired,suspended',
            'remark' => 'nullable|string',
        ]);

        $studentScholarship->update($request->only(['status', 'remark']));

        return back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពអាហារូបករណ៍ជោគជ័យ ✅');
    }

    public function destroy(StudentScholarship $studentScholarship)
    {
        $studentScholarship->delete();
        return back()->with('success', 'បានដកអាហារូបករណ៍ចេញពីសិស្សជោគជ័យ ✅');
    }
}
