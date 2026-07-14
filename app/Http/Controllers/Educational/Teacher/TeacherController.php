<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\TimeSlot;
use App\Models\User;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TeacherController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.teachers.view', only: ['index', 'show', 'subjectIndex', 'teachingTimeIndex', 'pdf', 'excle', 'csv']),
            new Middleware('permission:academic.teachers.create', only: ['store', 'exportTemplate', 'importExcel', 'importPreview', 'importCheck', 'importFinal']),
            new Middleware('permission:academic.teachers.edit', only: ['update', 'assignSchedule']),
            new Middleware('permission:academic.teachers.delete', only: ['destroy', 'bulkDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Teacher::filter($request->all())
            ->with([
                'userInformation:id,user_id,first_name,last_name,latin_first_name,latin_last_name,gender,dob,phone,avatar,profession,birth_address_id,current_address_id',
                'userInformation.user:id,email,faculty_id',
                'userInformation.user.roles:id,name',
                'userInformation.birthAddress',
                'userInformation.currentAddress',
                'department:id,name,faculty_id',
                'department.faculty:id,name',
            ]);

        $teachers = $query->paginate($request->input('per_page', 10))->withQueryString();

        // Optimize stats: Use database aggregation instead of loading all models
        $statsQuery = Teacher::filter($request->only(['search', 'position', 'subject_id', 'departments_id', 'faculty_id']));

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'male' => (clone $statsQuery)->whereHas('userInformation', fn ($q) => $q->where('gender', 'male'))->count(),
            'female' => (clone $statsQuery)->whereHas('userInformation', fn ($q) => $q->where('gender', 'female'))->count(),
        ];

        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'teacher')
            ->when(! auth()->user()->can('system.activitylogs.view'), function ($query) {
                return $query->where('id', 0); // Hide if no permission
            })
            ->with('causer', 'subject') // Load both causer and subject to avoid N+1
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,

                'subject_id' => $a->subject->id ?? null, // Assuming subject is a Teacher and has userInformation

                'subject_avatar' => $a->subject?->userInformation?->avatar ?? null,

                // 👇 user info (causer)
                'causer_id' => $a->causer_id,
                'causer_type' => class_basename($a->causer_type),
                'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar,

                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        $teachers->setCollection(
            collect($teachers->items())->map(function ($teacher) {
                $userId = $teacher->userInformation?->user_id;

                return array_merge($teacher->toArray(), [
                    'last_seen_at' => $userId ? \Illuminate\Support\Facades\Cache::get('user-last-seen-'.$userId) : null,
                ]);
            })
        );

        return Inertia::render('Educational/Teacher/Index', [
            'teachers' => $teachers,
            'stats' => $stats,
            'filters' => $request->only(['search', 'position', 'subject_id', 'gender', 'departments_id', 'faculty_id', 'sort_field', 'sort_order']),
            'departments' => \App\Models\Educational\Structure\Department::getCachedList(),
            'faculties' => \App\Models\Educational\Structure\Faculty::getCachedList(),
            'roles' => \Spatie\Permission\Models\Role::select('id', 'name')->get(),
            'activities' => $activities,
        ]);
    }

    public function subjectIndex(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects', 'department:id,name'])
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        return Inertia::render('Educational/Teacher/Partials/SubjectIndex', [
            'teachers' => $teachers,
            'allSubjects' => Subject::getCachedList(),
            'departments' => \App\Models\Educational\Structure\Department::getCachedList(),
            'filters' => $request->only(['search', 'subject_id', 'departments_id']),
        ]);
    }

    public function teachingTimeIndex(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'timeSlots.shift', 'department:id,name'])
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        return Inertia::render('Educational/Teacher/Partials/TeachingTimeIndex', [
            'teachers' => $teachers,
            'timeSlots' => TimeSlot::with('shift')->get(),
            'departments' => \App\Models\Educational\Structure\Department::select('id', 'name')->get(),
            'filters' => $request->only(['search', 'departments_id']),
        ]);
    }

    public function pdf(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $html = view('Educational.pdf.teacher.teachers', [
            'teachers' => $teachers,
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
            'typefile' => 'pdf',
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('teachers_list.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $filename = 'teachers_'.now()->format('Ymd_His').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeachersExport($teachers),
            $filename
        );
    }

    public function csv(Request $request)
    {
        $teachers = Teacher::filter($request->all())
            ->with(['userInformation', 'subjects'])
            ->get();

        $filename = 'teachers_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Cache-Control' => 'max-age=0',
        ];

        return response()->stream(function () use ($teachers) {
            $handle = fopen('php://output', 'w');

            // Add BOM for UTF-8 Excel support
            fwrite($handle, "\xEF\xBB\xBF");

            // Headers
            fputcsv($handle, ['Teacher Code', 'Full Name', 'Gender', 'Position', 'Phone', 'Subjects']);

            foreach ($teachers as $teacher) {
                $fullName = ($teacher->userInformation->last_name ?? '').' '.($teacher->userInformation->first_name ?? '');
                $subjects = $teacher->subjects->pluck('name')->implode(', ');

                fputcsv($handle, [
                    $teacher->code,
                    $fullName,
                    $teacher->userInformation->gender ?? '-',
                    $teacher->position,
                    $teacher->userInformation->phone ?? '-',
                    $subjects,
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    public function create(Request $request)
    {
        return redirect()->route('teachers.index', ['action' => 'create', 'user_id' => $request->user_id]);
    }

    public function store(Request $request)
    {
        $rules = [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:50',
            'profession' => 'nullable|string|max:255',
            'position' => 'required|in:teacher,management',
            'code' => ['required', 'string', 'max:50', Rule::unique('teachers')],
        ];

        if ($request->user()->can('academic.teachers.bypass_validation')) {
            $rules['gender'] = 'nullable|in:male,female';
        }

        $validated = $request->validate(array_merge($rules, [
            'avatar' => 'nullable|image|max:2048',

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
            'departments_id' => 'nullable|exists:departments,id',
        ]));

        try {
            DB::transaction(function () use ($validated) {
                $teacherData = [
                    'code' => $validated['code'],
                    'position' => $validated['position'],
                    'departments_id' => $validated['departments_id'],
                ];

                $userInfoData = array_merge($validated, [
                    'avatar' => request()->file('avatar'),
                ]);

                Teacher::createWithUserInformation(null, $teacherData, $userInfoData);
            });

            return redirect()->route('teachers.index')->with('success', 'Teacher created successfully.');
        } catch (\Exception $e) {
            Log::error('Teacher Store Error: '.$e->getMessage());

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
            'department',
        ])->findOrFail($id);

        $activities = \Spatie\Activitylog\Models\Activity::where('subject_type', Teacher::class)
            ->where('subject_id', $id)
            ->when(! auth()->user()->can('system.activitylogs.view'), function ($query) {
                return $query->where('id', 0); // Hide if no permission
            })
            ->with('causer', 'subject') // Load both causer and subject to avoid N+1
            ->latest()
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,

                'causer_name' => $a->causer?->userInformation?->full_name ?? $a->causer?->name ?? 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar ?? null,
                'causer_id' => $a->causer_id,
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        // Query criteria group averages for this teacher
        $evaluationGroups = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->join('evaluation_criteria_groups', 'evaluation_criteria.criteria_group_id', '=', 'evaluation_criteria_groups.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                'evaluation_criteria_groups.id as group_id',
                'evaluation_criteria_groups.name as name',
                DB::raw('AVG(evaluation_scores.score) as average_score'),
                DB::raw('COUNT(evaluation_scores.id) as response_count')
            )
            ->groupBy('evaluation_criteria_groups.id', 'evaluation_criteria_groups.name')
            ->orderBy('average_score', 'desc')
            ->get();

        $strengths = [];
        $improvements = [];

        // Sort by average_score descending
        $sortedGroups = collect($evaluationGroups)->sortByDesc('average_score');

        foreach ($sortedGroups as $group) {
            $avg = round((float) $group->average_score, 2);
            if ($avg >= 4.0) {
                $strengths[] = [
                    'group_id' => $group->group_id,
                    'name' => $group->name,
                    'score' => $avg,
                    'feedback' => "គ្រូបង្រៀនបង្ហាញសមត្ថភាពដ៏ល្អប្រសើរ និងមានភាពលេចធ្លោខ្លាំងលើផ្នែក «{$group->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            } else {
                $improvements[] = [
                    'group_id' => $group->group_id,
                    'name' => $group->name,
                    'score' => $avg,
                    'feedback' => "គ្រូបង្រៀនគួរតែពង្រឹង និងកែលម្អបន្ថែមលើផ្នែក «{$group->name}» ដើម្បីបង្កើនគុណភាពបង្រៀន (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
        }

        // If no strengths / improvements are categorized but there are evaluations, assign relative top/bottom
        if ($evaluationGroups->isNotEmpty()) {
            if (empty($strengths)) {
                $topGroup = $sortedGroups->first();
                $avg = round((float) $topGroup->average_score, 2);
                $strengths[] = [
                    'group_id' => $topGroup->group_id,
                    'name' => $topGroup->name,
                    'score' => $avg,
                    'feedback' => "ចំណុចដែលល្អជាងគេបង្គួររបស់គ្រូគឺលើផ្នែក «{$topGroup->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
            if (empty($improvements) && $sortedGroups->count() > 1) {
                $lowestGroup = $sortedGroups->last();
                $avg = round((float) $lowestGroup->average_score, 2);
                $improvements[] = [
                    'group_id' => $lowestGroup->group_id,
                    'name' => $lowestGroup->name,
                    'score' => $avg,
                    'feedback' => "ទោះបីជាទទួលបានពិន្ទុល្អគ្រប់ផ្នែក គ្រូអាចបន្តអភិវឌ្ឍបន្ថែមលើផ្នែក «{$lowestGroup->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
        }

        $totalResponses = DB::table('evaluations')
            ->where('teacher_id', $teacher->id)
            ->count();

        $evaluationData = [
            'has_evaluations' => $evaluationGroups->isNotEmpty(),
            'groups' => $sortedGroups->map(fn ($item) => (array) $item)->values()->all(),
            'strengths' => $strengths,
            'improvements' => $improvements,
            'total_responses' => $totalResponses,
        ];

        return Inertia::render('Educational/Teacher/Show', [
            'teacher' => $teacher,
            'timeSlots' => TimeSlot::with('shift')->get(),
            'departments' => \App\Models\Educational\Structure\Department::select('id', 'name')->get(),
            'activities' => $activities,
            'evaluationData' => $evaluationData,
        ]);
    }

    public function update(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $rules = [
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
        ];

        if ($request->user()->can('academic.teachers.bypass_validation')) {
            $rules['gender'] = 'nullable|in:male,female';
        }

        $validated = $request->validate(array_merge($rules, [
            'avatar' => 'nullable|image|max:2048',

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
            'departments_id' => 'nullable|exists:departments,id',
        ]));

        try {
            DB::transaction(function () use ($teacher, $validated) {
                $teacher->update([
                    'code' => $validated['code'],
                    'position' => $validated['position'],
                    'departments_id' => $validated['departments_id'],
                ]);

                $userInfoData = array_merge($validated, [
                    'avatar' => request()->file('avatar'),
                ]);

                $teacher->userInformation->updateForUser($userInfoData);
            });

            return redirect()->back()->with('success', 'Teacher updated successfully.');
        } catch (\Exception $e) {
            Log::error('Teacher Update Error: '.$e->getMessage());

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

    public function assignSchedule(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'subject_ids' => 'array',
            'subject_ids.*' => 'exists:subjects,id',
            'time_slot_ids' => 'array',
            'time_slot_ids.*' => 'exists:timetables_time_slots,id',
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

    public function updatePosition(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'position' => 'required|in:teacher,management',
        ]);

        try {
            $teacher->update([
                'position' => $request->position,
            ]);

            return redirect()->back()->with('success', 'Position updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to update position.']);
        }
    }

    public function updateFaculty(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'faculty_id' => 'nullable|exists:faculties,id',
        ]);

        try {
            if (! $request->faculty_id) {
                if ($teacher->userInformation && $teacher->userInformation->user) {
                    $teacher->userInformation->user->update([
                        'faculty_id' => null,
                    ]);
                }
            } else {
                $dept = \App\Models\Educational\Structure\Department::where('faculty_id', $request->faculty_id)->first();
                if (! $dept) {
                    return redirect()->back()->withErrors(['error' => 'No department found for this faculty.']);
                }

                $teacher->update([
                    'departments_id' => $dept->id,
                ]);

                if ($teacher->userInformation && $teacher->userInformation->user) {
                    $teacher->userInformation->user->update([
                        'faculty_id' => $request->faculty_id,
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Faculty updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to update faculty.']);
        }
    }

    public function updateDepartment(Request $request, $id)
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'department_id' => 'required|exists:departments,id',
        ]);

        try {
            $teacher->update([
                'departments_id' => $request->department_id,
            ]);

            // if ($teacher->userInformation && $teacher->userInformation->user) {
            //     $facultyId = null;
            //     if ($request->department_id) {
            //         $dept = \App\Models\Educational\Structure\Department::find($request->department_id);
            //         $facultyId = $dept ? $dept->faculty_id : null;
            //     }
            //     $teacher->userInformation->user->update([
            //         'faculty_id' => $facultyId,
            //     ]);
            // }

            return redirect()->back()->with('success', 'Department updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to update department.']);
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
            Log::error('Bulk Delete Error: '.$e->getMessage());

            return redirect()->back()->withErrors(['error' => 'Bulk delete failed.']);
        }
    }

    public function exportTemplate()
    {
        $filename = 'teacher_import_template.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeachersTemplateExport,
            $filename
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $import = new \App\Imports\TeachersImport;
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Teachers imported successfully! Imported: '.$import->getImportedCount().', Skipped: '.$import->getSkippedCount(),
            ]);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = 'Row '.$failure->row().': '.implode(', ', $failure->errors());
            }

            return response()->json([
                'success' => false,
                'message' => 'Validation error: '.implode(' | ', $errors),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Teacher Import failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to import teachers. '.$e->getMessage(),
            ], 500);
        }
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $array = \Maatwebsite\Excel\Facades\Excel::toArray(
                new class implements \Maatwebsite\Excel\Concerns\WithHeadingRow
                {
                    // Empty inline import
                },
                $request->file('file')
            );

            $rows = $array[0] ?? [];

            $formattedRows = array_map(function ($row) {
                $dob = trim($row['date_of_birth_yyyy_mm_dd'] ?? $row['dob'] ?? '');
                if (! empty($dob)) {
                    try {
                        if (is_numeric($dob)) {
                            $dob = \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($dob))->format('Y-m-d');
                        } else {
                            $dob = \Carbon\Carbon::parse($dob)->format('Y-m-d');
                        }
                    } catch (\Exception $e) {
                        $dob = null;
                    }
                } else {
                    $dob = null;
                }

                return [
                    'code' => trim($row['code_optional'] ?? $row['code'] ?? ''),
                    'first_name_khmer' => trim($row['first_name_khmer'] ?? $row['first_name'] ?? ''),
                    'last_name_khmer' => trim($row['last_name_khmer'] ?? $row['last_name'] ?? ''),
                    'first_name_latin' => trim($row['first_name_latin'] ?? ''),
                    'last_name_latin' => trim($row['last_name_latin'] ?? ''),
                    'gender' => trim($row['gender_malefemale'] ?? $row['gender'] ?? 'male'),
                    'dob' => $dob,
                    'phone' => trim($row['phone'] ?? ''),
                    'email' => trim($row['email'] ?? ''),
                    'position' => trim($row['position_teacherprincipalhead_of_departmentvice_principal'] ?? $row['position'] ?? 'teacher'),
                    'department_name' => trim($row['department_name'] ?? $row['department'] ?? ''),
                    'role' => trim($row['role_optional'] ?? $row['role'] ?? $row['user_role'] ?? 'Teacher'),
                ];
            }, $rows);

            // Filter out completely empty rows
            $formattedRows = array_values(array_filter($formattedRows, function ($row) {
                return ! empty($row['first_name_khmer']) || ! empty($row['last_name_khmer']) || ! empty($row['first_name_latin']) || ! empty($row['last_name_latin']);
            }));

            $checkedData = $this->checkImportData($formattedRows);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Teacher import preview failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to parse Excel file: '.$e->getMessage(),
            ], 500);
        }
    }

    public function importCheck(Request $request)
    {
        $request->validate([
            'teachers' => 'required|array',
        ]);

        try {
            $checkedData = $this->checkImportData($request->teachers);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Teacher import check failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to validate teachers: '.$e->getMessage(),
            ], 500);
        }
    }

    private function checkImportData(array $rows): array
    {
        $checkedTeachers = [];
        $departments = \App\Models\Educational\Structure\Department::getCachedList();

        foreach ($rows as $row) {
            $email = trim($row['email'] ?? '');
            $code = trim($row['code'] ?? '');

            // Clean string helper
            $clean = function (?string $str) {
                if ($str === null) {
                    return '';
                }
                $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);

                return mb_strtolower($normalized, 'UTF-8');
            };

            // ── Resolve Department ──────────────────────────────────────────
            $departmentId = $row['departments_id'] ?? null;
            $department = null;
            if ($departmentId) {
                $department = $departments->firstWhere('id', $departmentId);
            }
            if (! $department && ! empty($row['department_name'])) {
                $deptName = $clean($row['department_name']);
                $department = $departments->first(fn ($d) => $clean($d->name) === $deptName);
            }
            $row['departments_id'] = $department ? $department->id : null;
            $row['department_name'] = $department ? $department->name : ($row['department_name'] ?? '');

            // Normalize Position
            $pos = strtolower(trim($row['position'] ?? 'teacher'));
            if ($pos === 'management' || in_array($pos, ['rector', 'dean', 'head_of_department', 'vice_rector', 'principal', 'vice_principal']) || str_contains($pos, 'ថ្នាក់ដឹកនាំ')) {
                $pos = 'management';
            } else {
                $pos = 'teacher';
            }
            $row['position'] = $pos;

            // Check existence of teacher by code or user by email
            $teacher = null;
            if ($code) {
                $teacher = Teacher::where('code', $code)->first();
            }
            if (! $teacher && $email) {
                $user = \App\Models\User::where('email', $email)->first();
                if ($user) {
                    if ($user->userInformation) {
                        $teacher = Teacher::where('user_information_id', $user->userInformation->id)->first();
                    }
                    if (! $teacher) {
                        $teacher = Teacher::whereHas('userInformation', fn ($u) => $u->where('user_id', $user->id))->first();
                    }
                }
            }

            if (! $teacher) {
                $row['status'] = 'គ្រូបង្រៀនថ្មី (នឹងត្រូវបង្កើត)';
                $row['status_color'] = 'success';
                $row['status_code'] = 'new';
            } else {
                $row['status'] = 'គ្រូបង្រៀនមានស្រាប់ (នឹងធ្វើបច្ចុប្បន្នភាព)';
                $row['status_color'] = 'orange';
                $row['status_code'] = 'update';
            }

            $checkedTeachers[] = $row;
        }

        return $checkedTeachers;
    }

    public function importFinal(Request $request)
    {
        $request->validate([
            'teachers' => 'required|array',
        ]);

        try {
            $results = [];
            $importedCount = 0;
            $failedCount = 0;
            $skippedCount = 0;

            foreach ($request->teachers as $row) {
                if (empty($row['first_name_khmer']) && empty($row['last_name_khmer']) && empty($row['first_name_latin']) && empty($row['last_name_latin'])) {
                    $row['import_status'] = 'Skipped (រំលង): No name provided';
                    $row['import_status_code'] = 'skipped';
                    $results[] = $row;
                    $skippedCount++;

                    continue;
                }

                try {
                    DB::beginTransaction();

                    // Normalize Position
                    $pos = strtolower(trim($row['position'] ?? 'teacher'));
                    if ($pos === 'management' || in_array($pos, ['rector', 'dean', 'head_of_department', 'vice_rector', 'principal', 'vice_principal']) || str_contains($pos, 'ថ្នាក់ដឹកនាំ')) {
                        $pos = 'management';
                    } else {
                        $pos = 'teacher';
                    }
                    $row['position'] = $pos;

                    $email = trim($row['email'] ?? '');
                    $code = trim($row['code'] ?? '');

                    // Find existing Teacher by code or email
                    $teacher = null;
                    if ($code) {
                        $teacher = Teacher::where('code', $code)->first();
                    }
                    if (! $teacher && $email) {
                        $user = \App\Models\User::where('email', $email)->first();
                        if ($user) {
                            if ($user->userInformation) {
                                $teacher = Teacher::where('user_information_id', $user->userInformation->id)->first();
                            }
                            if (! $teacher) {
                                $teacher = Teacher::whereHas('userInformation', fn ($u) => $u->where('user_id', $user->id))->first();
                            }
                        }
                    }

                    $user = null;
                    if ($teacher && $teacher->userInformation && $teacher->userInformation->user) {
                        $user = $teacher->userInformation->user;
                    }

                    if ($email) {
                        if (! $user) {
                            $user = \App\Models\User::where('email', $email)->first();
                        }
                        if (! $user) {
                            $user = \App\Models\User::create([
                                'name' => trim(($row['first_name_latin'] ?? '').' '.($row['last_name_latin'] ?? '')) ?: 'Teacher',
                                'email' => $email,
                                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                            ]);
                        } else {
                            // Update name if present
                            $newName = trim(($row['first_name_latin'] ?? '').' '.($row['last_name_latin'] ?? ''));
                            if ($newName) {
                                $user->update(['name' => $newName]);
                            }
                        }

                        // Resolve Role
                        $roleName = trim($row['role'] ?? 'Teacher');
                        $assignedRole = 'Teacher';
                        if ($roleName) {
                            $roleModel = \Spatie\Permission\Models\Role::whereRaw('LOWER(name) = ?', [strtolower($roleName)])->first();
                            if ($roleModel) {
                                $assignedRole = $roleModel->name;
                            }
                        }
                        if (! $user->hasRole($assignedRole)) {
                            $user->assignRole($assignedRole);
                        }
                    }

                    // Resolve faculty_id
                    $facultyId = null;
                    $departments_id = $row['departments_id'] ?? null;
                    if ($departments_id) {
                        $dept = \App\Models\Educational\Structure\Department::find($departments_id);
                        if ($dept) {
                            $facultyId = $dept->faculty_id;
                        }
                    }
                    if (! $facultyId && auth()->check() && auth()->user()->faculty_id) {
                        $facultyId = auth()->user()->faculty_id;
                    }

                    if ($user && $facultyId) {
                        $user->update(['faculty_id' => $facultyId]);
                    }

                    $userInfo = null;
                    if ($teacher) {
                        $userInfo = $teacher->userInformation;
                    }
                    $dob = null;
                    if (! empty($row['dob']) && trim($row['dob']) !== 'Invalid Date') {
                        try {
                            $dob = \Carbon\Carbon::parse($row['dob'])->format('Y-m-d');
                        } catch (\Exception $e) {
                            $dob = null;
                        }
                    }

                    $userInfoData = [
                        'first_name' => trim($row['first_name_khmer'] ?? ''),
                        'last_name' => trim($row['last_name_khmer'] ?? ''),
                        'latin_first_name' => trim($row['first_name_latin'] ?? ''),
                        'latin_last_name' => trim($row['last_name_latin'] ?? ''),
                        'gender' => strtolower(trim($row['gender'] ?? 'male')),
                        'dob' => $dob,
                        'phone' => trim($row['phone'] ?? ''),
                    ];
                    if ($user) {
                        $userInfoData['user_id'] = $user->id;
                    }

                    if ($userInfo) {
                        $userInfo->update(array_filter($userInfoData, fn ($val) => $val !== '' && $val !== null));
                    } else {
                        $userInfo = \App\Models\UserInformation\UserInformation::create($userInfoData);
                    }

                    if ($teacher) {
                        $teacher->update([
                            'user_information_id' => $userInfo->id,
                            'departments_id' => $departments_id,
                            'position' => $row['position'] ?? 'teacher',
                        ]);
                        if ($code && $teacher->code !== $code) {
                            $codeExists = Teacher::where('code', $code)->where('id', '!=', $teacher->id)->exists();
                            if (! $codeExists) {
                                $teacher->update(['code' => $code]);
                            }
                        }
                    } else {
                        $teacher = Teacher::create([
                            'code' => $code ?: 'TCH-'.strtoupper(substr(uniqid(), -6)),
                            'user_information_id' => $userInfo->id,
                            'departments_id' => $departments_id,
                            'position' => $row['position'] ?? 'teacher',
                        ]);
                    }

                    DB::commit();
                    $row['import_status'] = 'Success (ជោគជ័យ)';
                    $row['import_status_code'] = 'success';
                    $importedCount++;
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Teacher single row import failed: '.$e->getMessage());
                    $row['import_status'] = 'Failed (បរាជ័យ): '.$e->getMessage();
                    $row['import_status_code'] = 'failed';
                    $failedCount++;
                }
                $results[] = $row;
            }

            return response()->json([
                'success' => true,
                'message' => "Import complete. Success: $importedCount, Failed: $failedCount, Skipped: $skippedCount",
                'results' => $results,
                'imported_count' => $importedCount,
                'failed_count' => $failedCount,
            ]);
        } catch (\Exception $e) {
            Log::error('Teacher Import final failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to save imported teachers: '.$e->getMessage(),
            ], 500);
        }
    }
}
