<?php

namespace App\Http\Controllers\Educational\structure\Curriculum;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumLeader;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class CurriculumLeaderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.curriculums.edit', only: ['store', 'toggleStatus']),
            new Middleware('permission:academic.curriculums.delete', only: ['destroy']),
        ];
    }

    public function store(Request $request, Curriculum $curriculum)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'role' => 'required|in:monitor,vice_monitor',
        ]);

        try {
            // Check if role already exists for this curriculum
            $exists = CurriculumLeader::where('curriculum_id', $curriculum->id)
                ->where('role', $request->role)
                ->exists();

            if ($exists) {
                $roleName = $request->role === 'monitor' ? 'ប្រធានថ្នាក់' : 'អនុប្រធានថ្នាក់';
                $msg = "ថ្នាក់នេះមាន{$roleName}រួចហើយ!";
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->with('error', $msg);
            }

            // Check if student is already a leader in this class
            $alreadyLeader = CurriculumLeader::where('curriculum_id', $curriculum->id)
                ->where('student_id', $request->student_id)
                ->exists();

            if ($alreadyLeader) {
                $msg = 'សិស្សនេះមានតួនាទីក្នុងថ្នាក់នេះរួចហើយ!';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->with('error', $msg);
            }

            CurriculumLeader::create([
                'curriculum_id' => $curriculum->id,
                'student_id' => $request->student_id,
                'role' => $request->role,
                'is_active' => true,
            ]);

            $msg = 'បានចាត់តាំងមុខតំណែងជោគជ័យ!';
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Failed to assign curriculum leader: '.$e->getMessage(), [
                'curriculum_id' => $curriculum->id,
                'request' => $request->all(),
            ]);
            $msg = 'បរាជ័យក្នុងការចាត់តាំងមុខតំណែង ❌';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }

            return back()->with('error', $msg);
        }
    }

    public function toggleStatus(CurriculumLeader $leader)
    {
        try {
            $leader->update([
                'is_active' => ! $leader->is_active,
            ]);

            $msg = 'ស្ថានភាពត្រូវបានកែប្រែ!';
            if (request()->expectsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Failed to toggle curriculum leader status: '.$e->getMessage(), ['id' => $leader->id]);
            $msg = 'បរាជ័យក្នុងការផ្លាស់ប្តូរស្ថានភាព ❌';
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }

            return back()->with('error', $msg);
        }
    }

    public function destroy(CurriculumLeader $leader)
    {
        try {
            $leader->delete();
            $msg = 'បានដកមុខតំណែងនេះចេញពីថ្នាក់ជោគជ័យ!';
            if (request()->expectsJson()) {
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Failed to remove curriculum leader: '.$e->getMessage(), ['id' => $leader->id]);
            $msg = 'បរាជ័យក្នុងការដកមុខតំណែង ❌';
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }

            return back()->with('error', $msg);
        }
    }
}
