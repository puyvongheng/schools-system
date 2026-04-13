<?php

namespace App\Http\Controllers\Educational\Structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum;
use App\Models\Educational\CurriculumLeader;
use Illuminate\Http\Request;

class CurriculumLeaderController extends Controller
{
    public function store(Request $request, Curriculum $curriculum)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'role' => 'required|in:monitor,vice_monitor',
        ]);

        // Check if role already exists for this curriculum
        $exists = CurriculumLeader::where('curriculum_id', $curriculum->id)
            ->where('role', $request->role)
            ->exists();
        
        if ($exists) {
            $roleName = $request->role === 'monitor' ? 'ប្រធានថ្នាក់' : 'អនុប្រធានថ្នាក់';
            return back()->with('error', "ថ្នាក់នេះមាន{$roleName}រួចហើយ!");
        }

        // Check if student is already a leader in this class
        $alreadyLeader = CurriculumLeader::where('curriculum_id', $curriculum->id)
            ->where('student_id', $request->student_id)
            ->exists();

        if ($alreadyLeader) {
            return back()->with('error', 'សិស្សនេះមានតួនាទីក្នុងថ្នាក់នេះរួចហើយ!');
        }

        CurriculumLeader::create([
            'curriculum_id' => $curriculum->id,
            'student_id' => $request->student_id,
            'role' => $request->role,
            'is_active' => true,
        ]);

        return back()->with('success', 'បានចាត់តាំងមុខតំណែងជោគជ័យ!');
    }

    public function toggleStatus(CurriculumLeader $leader)
    {
        $leader->update([
            'is_active' => !$leader->is_active
        ]);

        return back()->with('success', 'ស្ថានភាពត្រូវបានកែប្រែ!');
    }

    public function destroy(CurriculumLeader $leader)
    {
        $leader->delete();
        return back()->with('success', 'បានដកមុខតំណែងនេះចេញពីថ្នាក់ជោគជ័យ!');
    }
}
