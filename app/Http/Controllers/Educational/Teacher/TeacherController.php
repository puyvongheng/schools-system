<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;

use App\Models\{User};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Timetable\{TimeSlot};
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Support\Facades\{DB, Log, Hash};
use Inertia\Inertia;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = Teacher::filter($request->all())
            ->with([
                'userInformation:id,user_id,first_name,last_name,latin_first_name,latin_last_name,gender,phone,avatar,profession,birth_address_id,current_address_id,cover',
                'userInformation.user:id,email',
                'userInformation.user.roles:id,name',
                'userInformation.birthAddress',
                'userInformation.currentAddress',
            ]);

        $teachers = $query->paginate($request->input('per_page', 10))->withQueryString();

        // Optimize stats: Use database aggregation instead of loading all models
        $statsQuery = Teacher::filter($request->only(['search', 'position', 'subject_id']));

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'male' => (clone $statsQuery)->whereHas('userInformation', fn($q) => $q->where('gender', 'male'))->count(),
            'female' => (clone $statsQuery)->whereHas('userInformation', fn($q) => $q->where('gender', 'female'))->count(),
        ];

        return Inertia::render('Educational/Teacher/Index', [
            'teachers' => $teachers,
            'stats' => $stats,
            'filters' => $request->only(['search', 'position', 'subject_id', 'gender', 'sort_field', 'sort_order']),
        ]);
    }

    public function subjectIndex(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        return Inertia::render('Educational/Teacher/SubjectIndex', [
            'teachers' => $teachers,
            'allSubjects' => Subject::select('id', 'name', 'code')->get(),
            'filters' => $request->only(['search', 'subject_id']),
        ]);
    }

    public function teachingTimeIndex(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'timeSlots.shift'])
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        return Inertia::render('Educational/Teacher/TeachingTimeIndex', [
            'teachers' => $teachers,
            'timeSlots' => TimeSlot::with('shift')->get(),
            'filters' => $request->only(['search']),
        ]);
    }

    public function pdf(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $html = view('Educational.pdf.teachers', [
            'teachers' => $teachers,
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
            'typefile' => 'pdf'
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('teachers_list.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $html = view('Educational.pdf.teachers', [
            'teachers' => $teachers,
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
            'typefile' => 'xls'
        ])->render();

        $filename = 'teachers_' . now()->format('Ymd_His') . '.xls';
        $bom = "\xEF\xBB\xBF";

        return response($bom . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    public function csv(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $filename = 'teachers_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Cache-Control' => 'max-age=0',
        ];

        return response()->stream(function () use ($teachers) {
            $handle = fopen('php://output', 'w');

            // Add BOM for UTF-8 Excel support
            fputs($handle, "\xEF\xBB\xBF");

            // Headers
            fputcsv($handle, ['Teacher Code', 'Full Name', 'Gender', 'Position', 'Phone', 'Subjects']);

            foreach ($teachers as $teacher) {
                $fullName = ($teacher->userInformation->last_name ?? '') . ' ' . ($teacher->userInformation->first_name ?? '');
                $subjects = $teacher->subjects->pluck('name')->implode(', ');

                fputcsv($handle, [
                    $teacher->code,
                    $fullName,
                    $teacher->userInformation->gender ?? '-',
                    $teacher->position,
                    $teacher->userInformation->phone ?? '-',
                    $subjects
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    public function apiTeacherSubjects($teacherId)
    {
        $teacher = Teacher::with('subjects')->findOrFail($teacherId);

        $allSubjects = Subject::get()->map(function ($subject) use ($teacher) {
            return [
                'id' => $subject->id,
                'name' => $subject->name,
                'code' => $subject->code,
                'assigned' => $teacher->subjects->contains($subject->id),
            ];
        });

        return response()->json([
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->userInformation?->first_name,
                'last_name' => $teacher->userInformation?->last_name,
            ],
            'subjects' => $allSubjects,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:50',
            'profession' => 'nullable|string|max:255',
            'position' => 'required|in:teacher,principal,head_of_department,vice_principal',
            'code' => ['required', 'string', 'max:50', Rule::unique('teachers')],
            'avatar' => 'nullable|image|max:2048',
            'cover' => 'nullable|image|max:2048',

            // Addresses
            'current_address' => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune' => 'nullable|string',
            'current_village' => 'nullable|string',
            'birth_address' => 'nullable|string',
            'birth_province' => 'nullable|string',
            'birth_district' => 'nullable|string',
            'birth_commune' => 'nullable|string',
            'birth_village' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $teacherData = [
                    'code' => $validated['code'],
                    'position' => $validated['position'],
                ];

                $userInfoData = array_merge($validated, [
                    'avatar' => request()->file('avatar'),
                    'cover' => request()->file('cover'),
                ]);

                Teacher::createWithUserInformation(null, $teacherData, $userInfoData);
            });

            return redirect()->route('teachers.index')->with('success', 'Teacher created successfully.');
        } catch (\Exception $e) {
            Log::error('Teacher Store Error: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Failed to create teacher. Please try again.']);
        }
    }

    public function show($id)
    {
        $teacher = Teacher::with([
            'userInformation.user',
            'userInformation.currentAddress',
            'userInformation.birthAddress',
            'user',
            'subjects',
            'timeSlots',
        ])->findOrFail($id);

        return Inertia::render('Educational/Teacher/Show', [
            'teacher' => $teacher,
            'timeSlots' => TimeSlot::with('shift')->get(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:50',
            'profession' => 'nullable|string|max:255',
            'position' => 'required',
            'code' => ['required', Rule::unique('teachers')->ignore($teacher->id)],
            'avatar' => 'nullable|image|max:2048',
            'cover' => 'nullable|image|max:2048',

            // Addresses
            'current_address' => 'nullable|string',
            'current_province' => 'nullable|string',
            'current_district' => 'nullable|string',
            'current_commune' => 'nullable|string',
            'current_village' => 'nullable|string',
            'birth_address' => 'nullable|string',
            'birth_province' => 'nullable|string',
            'birth_district' => 'nullable|string',
            'birth_commune' => 'nullable|string',
            'birth_village' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($teacher, $validated) {
                $teacher->update([
                    'code' => $validated['code'],
                    'position' => $validated['position'],
                ]);

                $userInfoData = array_merge($validated, [
                    'avatar' => request()->file('avatar'),
                    'cover' => request()->file('cover'),
                ]);

                $teacher->userInformation->updateForUser($userInfoData);
            });

            return redirect()->back()->with('success', 'Teacher updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Update failed.']);
        }
    }

    public function destroy($id)
    {
        $teacher = Teacher::findOrFail($id);

        try {
            DB::transaction(function () use ($teacher) {
                if ($teacher->userInformation) {
                    $teacher->userInformation->delete();
                }
                $teacher->delete();
            });

            return redirect()->route('teachers.index')->with('success', 'Teacher deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Delete failed.']);
        }
    }

    public function createUserLogin(Request $request, Teacher $teacher)
    {
        if ($teacher->user_id) {
            return redirect()->back()->withErrors(['error' => 'This teacher already has a login account.']);
        }

        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'name' => 'required|string',
            'role_id' => 'required|exists:roles,id',
        ]);
        DB::transaction(function () use ($teacher, $validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $user->roles()->attach($validated['role_id']);
            $teacher->update(['user_id' => $user->id]);
            if ($teacher->userInformation) {
                $teacher->userInformation->update([
                    'user_id' => $user->id,
                    'email' => $validated['email'],
                ]);
            }
        });

        return redirect()->back()->with('success', 'Login account created successfully!');
    }

    public function assignSchedule(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'subject_ids' => 'array',
            'subject_ids.*' => 'exists:subjects,id',
            'time_slot_ids' => 'array',
            'time_slot_ids.*' => 'exists:time_slots,id',
        ]);

        try {
            DB::transaction(function () use ($teacher, $request) {
                $teacher->subjects()->sync($request->input('subject_ids', []));
                $teacher->timeSlots()->sync($request->input('time_slot_ids', []));
            });

            return redirect()->back()->with('success', 'Schedule updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to assign schedule.']);
        }
    }

    public function assignSubjects(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
        ]);

        try {
            $teacher->subjects()->sync($validated['subject_ids'] ?? []);

            return redirect()->back()->with('success', 'Subjects assigned successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to assign subjects.']);
        }
    }
    public function bulkDestroy(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->withErrors(['error' => 'No teachers selected.']);
        }

        try {
            DB::transaction(function () use ($ids) {
                Teacher::whereIn('id', $ids)->each(function ($teacher) {
                    if ($teacher->userInformation) {
                        $teacher->userInformation->delete();
                    }
                    $teacher->delete();
                });
            });

            return redirect()->back()->with('success', 'Selected teachers deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Bulk Delete Error: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Bulk delete failed.']);
        }
    }
}
