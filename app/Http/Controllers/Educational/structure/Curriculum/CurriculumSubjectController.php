<?php

namespace App\Http\Controllers\Educational\structure\Curriculum;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum\Curriculum;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class CurriculumSubjectController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.curriculums.edit', only: ['addSubject', 'updateSubject', 'removeSubject']),
        ];
    }

    public function addSubject(Request $request, Curriculum $curriculum)
    {
        // Support both multi-select array AND legacy single subject_id
        $request->validate([
            'subjects' => 'nullable|array',
            'subjects.*.id' => 'required|exists:subjects,id',
            'subjects.*.is_required' => 'nullable|boolean',
            'subjects.*.teacher_id' => 'nullable|exists:teachers,id',
            'subjects.*.credit' => 'nullable|integer',
            'subjects.*.hours' => 'nullable|integer',
            'subjects.*.sessions' => 'nullable|integer',
            'is_required' => 'nullable|boolean',     // legacy single
            'subject_id' => 'nullable|exists:subjects,id', // legacy single
            'teacher_id' => 'nullable|exists:teachers,id', // legacy single
            'credit' => 'nullable|integer',
            'hours' => 'nullable|integer',
            'sessions' => 'nullable|integer',
            'order' => 'nullable|integer',
        ]);

        try {
            // --- multi-subject path ---
            if ($request->has('subjects') && is_array($request->subjects)) {
                // Get IDs already attached so we don't duplicate
                $existing = $curriculum->subjects()->pluck('subjects.id')->toArray();
                $order = $curriculum->subjects()->count();

                foreach ($request->subjects as $sub) {
                    if (in_array($sub['id'], $existing)) {
                        continue;
                    }
                    $curriculum->subjects()->attach($sub['id'], [
                        'is_required' => $sub['is_required'] ?? true,
                        'teacher_id' => $sub['teacher_id'] ?? null,
                        'credit' => $sub['credit'] ?? 0,
                        'hours' => $sub['hours'] ?? 0,
                        'sessions' => $sub['sessions'] ?? 0,
                        'order' => ++$order,
                    ]);
                }

                return back()->with('success', 'បានបន្ថែមមុខវិជ្ជាទៅក្នុងកម្មវិធីសិក្សាដោយជោគជ័យ ✅');
            }

            // --- legacy single-subject path ---
            $curriculum->subjects()->attach($request->subject_id, [
                'is_required' => $request->is_required ?? true,
                'teacher_id' => $request->teacher_id,
                'credit' => $request->credit ?? 0,
                'hours' => $request->hours ?? 0,
                'sessions' => $request->sessions ?? 0,
                'order' => $request->order ?? 0,
            ]);

            return back()->with('success', 'បានបន្ថែមមុខវិជ្ជាទៅក្នុងកម្មវិធីសិក្សាដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to add subject to curriculum: '.$e->getMessage(), ['curriculum_id' => $curriculum->id, 'request' => $request->all()]);

            return back()->with('error', 'បរាជ័យក្នុងការបន្ថែមមុខវិជ្ជា ❌');
        }
    }

    public function updateSubject(Request $request, Curriculum $curriculum, $subjectId)
    {
        try {
            $validated = $request->validate([
                'is_required' => 'nullable|boolean',
                'teacher_id' => 'nullable|exists:teachers,id',
                'credit' => 'nullable|integer',
                'hours' => 'nullable|integer',
                'sessions' => 'nullable|integer',
                'order' => 'nullable|integer',
            ]);

            $curriculum->subjects()->updateExistingPivot($subjectId, $validated);

            return back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពមុខវិជ្ជាដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update subject in curriculum: '.$e->getMessage(), ['curriculum_id' => $curriculum->id, 'subject_id' => $subjectId]);

            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function removeSubject(Request $request, Curriculum $curriculum, $subjectId)
    {
        try {
            $curriculum->subjects()->detach($subjectId);

            return back()->with('success', 'បានដកមុខវិជ្ជាចេញពីកម្មវិធីសិក្សាដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to remove subject from curriculum: '.$e->getMessage(), ['curriculum_id' => $curriculum->id, 'subject_id' => $subjectId]);

            return back()->with('error', 'បរាជ័យក្នុងការដកមុខវិជ្ជា ❌');
        }
    }
}
