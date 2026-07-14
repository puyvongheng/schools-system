<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Subject;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SubjectController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.subjects.view', only: ['index', 'pdf']),
            new Middleware('permission:academic.subjects.create', only: ['store', 'assignTeachers', 'exportTemplate', 'importExcel', 'importPreview', 'importCheck', 'importFinal']),
            new Middleware('permission:academic.subjects.edit', only: ['update']),
            new Middleware('permission:academic.subjects.delete', only: ['destroy', 'batchDestroy']),
        ];
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        $subjects = $this->filterSubjects($request)->paginate($perPage)->withQueryString();

        // Load recent activity logs
        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'subject')
                ->with('causer')
                ->latest()
                ->take(10)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,
                    // 👇 user info (causer)
                    'causer_id' => $a->causer_id,
                    'causer_type' => class_basename($a->causer_type),
                    'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                    'causer_avatar' => $a->causer?->userInformation?->avatar,

                    'subject_id' => $a->subject_id,
                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);
        }

        $user = \Illuminate\Support\Facades\Auth::user();

        // $user_faculies_id = $user->faculty_id;
        // $teacher_department_id = $user->teachers->departments_id;

        // 💡 Logic ថ្មីសម្រាប់ទាញយក Faculty ទៅតាមសិទ្ធិ និងតួនាទីរបស់ User
        // 💡 Logic ថ្មីសម្រាប់ទាញយក Faculty ទៅតាមសិទ្ធិ និងតួនាទីរបស់ User
        if ($user && $user->can('system.users.bypass_faculty_filter')) {
            // 1. ប្រសិនបើមានសិទ្ធិ Bypass គឺអាចមើលឃើញមហាវិទ្យាល័យទាំងអស់
            $faculties = Faculty::get();

        } elseif ($user && $user->hasRole('Teacher') && $user->teachers && $user->teachers->isNotEmpty()) {
            // 2. ប្រសិនបើជាគ្រូ (Teacher)
            $teacher = $user->teachers->first();

            if ($teacher && $teacher->departments) {
                $facultyId = $teacher->departments->faculty_id;
                $faculties = Faculty::where('id', $facultyId)->get();
            } else {
                $faculties = Faculty::get();
            }

        } elseif ($user && $user->faculty_id) {
            // 3. ប្រសិនបើមិនមែនជាគ្រូ ប៉ុន្តែមាន faculty_id ផ្ទាល់ខ្លួន
            $faculties = Faculty::where('id', $user->faculty_id)->get();

        } else {
            // 4. ករណីផ្សេងពីនេះ (Fallback)
            $faculties = Faculty::get();
        }

        // if (!$user->hasPermissionTo($permission))

        // $faculties = ($user && $user->hasRole('Teacher') && $user->teacher) ? Faculty::getMyFaculty($user->teacher->id) : Faculty::get();
        try {
            return Inertia::render('Educational/Structure/Subject/Index', [
                'subjects' => $subjects,
                'faculties' => $faculties,
                'filters' => $request->only(['search', 'faculty_id', 'teacher_id', 'sort_field', 'sort_order', 'per_page']),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading subject index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    private function filterSubjects(Request $request)
    {
        $query = Subject::with(['faculty', 'teachers.userInformation']);

        $user = \Illuminate\Support\Facades\Auth::user();

        // 💡 1. ពិនិត្យមើលកម្រិតសិទ្ធិមហាវិទ្យាល័យរបស់ User សិន (Scope Data Access)
        if ($user && ! $user->can('system.users.bypass_faculty_filter')) {

            if ($user->hasRole('Teacher') && $user->teachers && $user->teachers->isNotEmpty()) {
                // បើជាគ្រូ ឱ្យឃើញតែមុខវិជ្ជាណាដែលស្ថិតក្នុង Faculty នៃដេប៉ាតឺម៉ង់របស់គាត់
                $teacher = $user->teachers->first();
                if ($teacher && $teacher->departments) {
                    $query->where('faculty_id', $teacher->departments->faculty_id);
                }
            } elseif ($user->faculty_id) {
                // បើមិនមែនជាគ្រូ ប៉ុន្តែមាន faculty_id ផ្ទាល់ខ្លួន ឱ្យឃើញតែក្នុង Faculty របស់គាត់
                $query->where('faculty_id', $user->faculty_id);
            } else {
                // ករណីផ្សេងពីនេះ (បើគ្មានសិទ្ធិអ្វីសោះ ហើយគ្មាន faculty_id មិនឱ្យឃើញទិន្នន័យ ឬចងលក្ខខណ្ឌណាមួយ)
                $query->whereNull('faculty_id');
            }
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->faculty_id);
        }

        if ($request->filled('teacher_id')) {
            $query->whereHas('teachers', function ($q) use ($request) {
                $q->where('teachers.id', $request->teacher_id);
            });
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'code', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    public function pdf(Request $request)
    {
        $subjects = $this->filterSubjects($request)->get();

        $html = view('Educational.pdf.structure.subjects', [
            'subjects' => $subjects,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីមុខវិជ្ជា');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('subjects_report.pdf', 'I');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                }),
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    if ($request->faculty_id) {
                        return $query->where('faculty_id', $request->faculty_id);
                    }

                    return $query->whereNotNull('code');
                }),
            ],
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        try {
            $exists = Subject::where('name', $request->name)
                ->where('faculty_id', $request->faculty_id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'មុខវិជ្ជានេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
            }

            if ($request->code) {
                $codeExists = Subject::where('code', $request->code)
                    ->where('faculty_id', $request->faculty_id)
                    ->exists();
                if ($codeExists) {
                    return back()->with('error', 'កូដមុខវិជ្ជានេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
                }
            }

            Subject::create($request->all());

            return back()->with('success', 'មុខវិជ្ជាត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to create subject: '.$e->getMessage(), ['request' => $request->all()]);

            return back()->with('error', 'បរាជ័យក្នុងការបង្កើតមុខវិជ្ជា ❌');
        }
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                })->ignore($subject->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('subjects')->where(function ($query) use ($request) {
                    if ($request->faculty_id) {
                        return $query->where('faculty_id', $request->faculty_id);
                    }

                    return $query->whereNotNull('code');
                })->ignore($subject->id),
            ],
            'faculty_id' => 'required|exists:faculties,id',
            'credit' => 'nullable|integer|min:0|max:10',
            'description' => 'nullable|string',
        ]);

        try {
            $exists = Subject::where('name', $validated['name'])
                ->where('faculty_id', $request->faculty_id)
                ->where('id', '!=', $subject->id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'ឈ្មោះមុខវិជ្ជានេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
            }

            if (isset($validated['code']) && $validated['code']) {
                $codeExists = Subject::where('code', $validated['code'])
                    ->where('faculty_id', $request->faculty_id)
                    ->where('id', '!=', $subject->id)
                    ->exists();
                if ($codeExists) {
                    return back()->with('error', 'កូដមុខវិជ្ជានេះមានរួចហើយនៅក្នុងមហាវិទ្យាល័យនេះ ⚠️');
                }
            }

            $subject->update($validated);

            return back()->with('success', 'មុខវិជ្ជាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update subject: '.$e->getMessage(), ['subject_id' => $subject->id, 'request' => $request->all()]);

            return back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាពមុខវិជ្ជា ❌');
        }
    }

    public function destroy(Subject $subject)
    {
        try {
            $subject->delete();

            return back()->with('success', 'មុខវិជ្ជាត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete subject: '.$e->getMessage(), ['subject_id' => $subject->id]);

            return back()->with('error', 'បរាជ័យក្នុងការលុបមុខវិជ្ជា ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:subjects,id',
        ]);

        try {
            Subject::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបមុខវិជ្ជាដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete subjects: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបមុខវិជ្ជា ❌');
        }
    }

    public function exportTemplate()
    {
        $filename = 'subject_import_template.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\SubjectsTemplateExport,
            $filename
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            $import = new \App\Imports\SubjectsImport;
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Subjects imported successfully! Imported: '.$import->getImportedCount().', Skipped: '.$import->getSkippedCount(),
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
            Log::error('Subject Import failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to import subjects. '.$e->getMessage(),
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
                return [
                    'code' => trim($row['code_optional'] ?? $row['code'] ?? ''),
                    'name' => trim($row['subject_name'] ?? $row['name'] ?? ''),
                    'faculty_name' => trim($row['faculty_name'] ?? $row['faculty'] ?? ''),
                    'credit' => (isset($row['credit_optional']) && trim($row['credit_optional']) !== '') ? (int) $row['credit_optional'] : 3,
                ];
            }, $rows);

            // Filter out completely empty rows
            $formattedRows = array_values(array_filter($formattedRows, function ($row) {
                return ! empty($row['name']);
            }));

            $checkedData = $this->checkImportData($formattedRows);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Subject import preview failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to parse Excel file: '.$e->getMessage(),
            ], 500);
        }
    }

    public function importCheck(Request $request)
    {
        $request->validate([
            'subjects' => 'required|array',
        ]);

        try {
            $checkedData = $this->checkImportData($request->subjects);

            return response()->json([
                'success' => true,
                'data' => $checkedData,
            ]);
        } catch (\Exception $e) {
            Log::error('Subject import check failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to validate subjects: '.$e->getMessage(),
            ], 500);
        }
    }

    private function checkImportData(array $rows): array
    {
        $checkedSubjects = [];
        $faculties = Faculty::all();

        foreach ($rows as $row) {
            $name = trim($row['name'] ?? '');
            $code = trim($row['code'] ?? '');

            // Clean string helper
            $clean = function (?string $str) {
                if ($str === null) {
                    return '';
                }
                $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);

                return mb_strtolower($normalized, 'UTF-8');
            };

            // Resolve Faculty
            $facultyId = $row['faculty_id'] ?? null;
            $faculty = null;
            if ($facultyId) {
                $faculty = $faculties->firstWhere('id', $facultyId);
            }

            if (! $faculty && auth()->check() && auth()->user()->faculty_id) {
                $faculty = $faculties->firstWhere('id', auth()->user()->faculty_id);
            } elseif (! $faculty && ! empty($row['faculty_name'])) {
                $facName = $clean($row['faculty_name']);
                $faculty = $faculties->first(fn ($f) => $clean($f->name) === $facName);
            }

            $row['faculty_id'] = $faculty ? $faculty->id : null;
            $row['faculty_name'] = $faculty ? $faculty->name : ($row['faculty_name'] ?? '');

            // Check duplicate by name or code inside resolved faculty
            $subject = null;
            if ($faculty) {
                if ($name) {
                    $subject = Subject::where('name', $name)->where('faculty_id', $faculty->id)->first();
                }
                if (! $subject && $code) {
                    $subject = Subject::where('code', $code)->where('faculty_id', $faculty->id)->first();
                }
            }

            if (! $subject) {
                $row['status'] = 'មុខវិជ្ជាថ្មី (នឹងត្រូវបង្កើត)';
                $row['status_color'] = 'success';
                $row['status_code'] = 'new';
            } else {
                $row['status'] = 'មុខវិជ្ជាមានរួចហើយ (នឹងធ្វើបច្ចុប្បន្នភាព)';
                $row['status_color'] = 'orange';
                $row['status_code'] = 'update';
            }

            $checkedSubjects[] = $row;
        }

        return $checkedSubjects;
    }

    public function importFinal(Request $request)
    {
        $request->validate([
            'subjects' => 'required|array',
        ]);

        try {
            $results = [];
            $importedCount = 0;
            $failedCount = 0;
            $skippedCount = 0;

            foreach ($request->subjects as $row) {
                $name = trim($row['name'] ?? '');
                $code = trim($row['code'] ?? '');
                $credit = isset($row['credit']) ? (int) $row['credit'] : 3;

                if (empty($name)) {
                    $row['import_status'] = 'Skipped (រំលង): No name provided';
                    $row['import_status_code'] = 'skipped';
                    $results[] = $row;
                    $skippedCount++;

                    continue;
                }

                $facultyId = $row['faculty_id'] ?? null;
                if (! $facultyId && auth()->check() && auth()->user()->faculty_id) {
                    $facultyId = auth()->user()->faculty_id;
                }

                if (! $facultyId) {
                    $row['import_status'] = 'Failed (បរាជ័យ): Faculty name could not be resolved';
                    $row['import_status_code'] = 'failed';
                    $results[] = $row;
                    $failedCount++;

                    continue;
                }

                try {
                    \Illuminate\Support\Facades\DB::beginTransaction();

                    // Find duplicate in that faculty
                    $subject = Subject::where('name', $name)->where('faculty_id', $facultyId)->first();
                    if (! $subject && $code) {
                        $subject = Subject::where('code', $code)->where('faculty_id', $facultyId)->first();
                    }

                    if ($subject) {
                        $subject->update([
                            'name' => $name,
                            'code' => $code ?: $subject->code,
                            'credit' => $credit,
                        ]);
                    } else {
                        Subject::create([
                            'name' => $name,
                            'code' => $code ?: 'SUB-'.strtoupper(substr(uniqid(), -6)),
                            'faculty_id' => $facultyId,
                            'credit' => $credit,
                        ]);
                    }

                    \Illuminate\Support\Facades\DB::commit();
                    $row['import_status'] = 'Success (ជោគជ័យ)';
                    $row['import_status_code'] = 'success';
                    $importedCount++;
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\DB::rollBack();
                    Log::error('Subject single row import failed: '.$e->getMessage());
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
            Log::error('Subject Import final failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to save imported subjects: '.$e->getMessage(),
            ], 500);
        }
    }
}
