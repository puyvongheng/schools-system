<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class SemesterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.semesters.view', only: ['index', 'pdf', 'excle', 'csv']),
            new Middleware('permission:academic.semesters.create', only: ['store', 'import']),
            new Middleware('permission:academic.semesters.edit', only: ['update', 'updateStatus']),
            new Middleware('permission:academic.semesters.delete', only: ['destroy', 'batchDestroy', 'restore']),
        ];
    }

    public function index(Request $request)
    {
        try {
            // 1. Load Dropdown Data (Optimized)
            $academicYears = AcademicYear::select('id', 'name')->orderBy('generations', 'desc')->get();

            // 2. Default to latest Academic Year if none selected and not searching
            $selectedYearId = $request->input('academic_year_id');

            if (! $request->has('academic_year_id') && ! $request->filled('search')) {
                $selectedYearId = $academicYears->first()?->id;
                if ($selectedYearId) {
                    $request->merge(['academic_year_id' => $selectedYearId]);
                }
            }
            $query = Semester::filter($request->all())
                ->with(['academicYear:id,name']);

            if ($request->boolean('trashed')) {
                $query->onlyTrashed();
            }

            $semesters = $query->paginate($request->input('per_page', 10))
                ->withQueryString();

            // Load recent activity logs
            $activities = [];
            if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
                $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'semester')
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

            return Inertia::render('Educational/Calendar/Semester/Index', [
                'semesters' => $semesters,
                'academicYears' => $academicYears,
                'filters' => $request->all(),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading semester index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    public function pdf(Request $request)
    {
        try {
            $semesters = Semester::filter($request->all())->with(['academicYear'])->get();

            $html = view('Educational.pdf.semesters', [
                'semesters' => $semesters,
                'exportedBy' => auth()->user()->name ?? auth()->user()->email,
                'date' => now()->format('d/m/Y'),
                'typefile' => 'pdf',
            ])->render();

            $mpdf = \App\Services\PdfService::createMpdf([
                'format' => 'A4-P',
            ]);
            $mpdf->WriteHTML($html);

            return $mpdf->Output('semesters.pdf', 'I');
        } catch (\Exception $e) {
            Log::error('Failed to generate semester PDF: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក PDF ❌');
        }
    }

    public function excle(Request $request)
    {
        try {
            $semesters = Semester::filter($request->all())->with(['academicYear'])->get();

            $html = view('Educational.pdf.semesters', [
                'semesters' => $semesters,
                'exportedBy' => auth()->user()->name ?? auth()->user()->email,
                'date' => now()->format('d/m/Y'),
                'typefile' => 'xls',
            ])->render();

            $filename = 'semesters_'.now()->format('Ymd_His').'.xls';
            $bom = "\xEF\xBB\xBF";

            return response($bom.$html)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', "attachment; filename=\"$filename\"")
                ->header('Cache-Control', 'max-age=0');
        } catch (\Exception $e) {
            Log::error('Failed to generate semester Excel: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក Excel ❌');
        }
    }

    public function csv(Request $request)
    {
        try {
            $semesters = Semester::filter($request->all())->with(['academicYear'])->get();
            $filename = 'semesters_'.now()->format('Ymd_His').'.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
                'Cache-Control' => 'max-age=0',
            ];

            return response()->stream(function () use ($semesters) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['Semester Name', 'Academic Year', 'Start Date', 'End Date', 'Status']);

                foreach ($semesters as $s) {
                    fputcsv($handle, [
                        $s->name,
                        $s->academicYear->name ?? '',
                        $s->start_date ? $s->start_date->format('Y-m-d') : '',
                        $s->end_date ? $s->end_date->format('Y-m-d') : '',
                        $s->status ? 'Active' : 'Inactive',
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Failed to generate semester CSV: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក CSV ❌');
        }
    }

    public function import(Request $request)
    {
        try {
            $request->validate(['file' => 'required|file|mimes:csv,txt']);
            $file = $request->file('file');
            $handle = fopen($file->getRealPath(), 'r');
            $bom = fread($handle, 3);
            if ($bom != "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $headers = fgetcsv($handle);
            if (! $headers) {
                return redirect()->back()->withErrors(['file' => 'ឯកសារទទេ ❌']);
            }
            $headers = array_map(fn ($h) => strtolower(trim($h)), $headers);

            $count = 0;
            while (($data = fgetcsv($handle)) !== false) {
                if (count($headers) !== count($data)) {
                    continue;
                }
                $row = array_combine($headers, $data);

                $yearName = $row['academic year'] ?? $row['ឆ្នាំសិក្សា'] ?? null;
                $year = AcademicYear::where('name', $yearName)->first();

                if ($year) {
                    Semester::updateOrCreate(
                        [
                            'name' => $row['semester name'] ?? $row['ឆមាស'] ?? $row['name'],
                            'academic_year_id' => $year->id,
                        ],
                        [
                            'start_date' => isset($row['start_date']) ? \Carbon\Carbon::parse($row['start_date']) : null,
                            'end_date' => isset($row['end_date']) ? \Carbon\Carbon::parse($row['end_date']) : null,
                            'status' => true,
                        ]
                    );
                    $count++;
                }
            }
            fclose($handle);

            return redirect()->back()->with('success', "បាននាំចូលឆមាសចំនួន {$count} ដោយជោគជ័យ ✅");
        } catch (\Exception $e) {
            Log::error('Semester import failed: '.$e->getMessage());

            return redirect()->back()->withErrors(['file' => 'ការនាំចូលបរាជ័យ៖ '.$e->getMessage()]);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|integer|min:1',
                'academic_year_id' => 'required|exists:academic_years,id',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]);

            // Check if a semester with the same name and academic_year_id already exists
            $existingSemester = Semester::where('name', $validated['name'])
                ->where('academic_year_id', $validated['academic_year_id'])
                ->first();

            if ($existingSemester) {
                return redirect()->back()->withInput()->withErrors(['name' => 'ឆមាសដែលមានឈ្មោះនេះមានរួចហើយសម្រាប់ឆ្នាំសិក្សានេះ ⚠️']);
            }

            Semester::create($validated);

            return redirect()->back()->with('success', 'ឆមាសត្រូវបានបង្កើតដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to store semester: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->withInput()->withErrors(['error' => 'បរាជ័យក្នុងការបង្កើតឆមាស ❌']);
        }
    }

    public function update(Request $request, Semester $semester)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|integer|min:1',
                'academic_year_id' => 'required|exists:academic_years,id',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]);
            $semester->update($validated);

            return redirect()->back()->with('success', 'ឆមាសត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update semester: '.$e->getMessage(), ['id' => $semester->id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    public function destroy($id)
    {
        try {
            $semester = Semester::withTrashed()->findOrFail($id);

            if ($semester->trashed()) {
                $semester->forceDelete();

                return redirect()->back()->with('success', 'ឆមាសត្រូវបានលុបជាអចិន្ត្រៃយ៍ជោគជ័យ ✅');
            }

            $semester->delete();

            return redirect()->back()->with('success', 'ឆមាសត្រូវបានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to delete semester: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:academic_semesters,id',
        ]);

        try {
            Semester::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', 'បានលុបឆមាសដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to batch delete semesters: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបឆមាស ❌');
        }
    }

    public function restore($id)
    {
        try {
            $semester = Semester::onlyTrashed()->findOrFail($id);
            $semester->restore();

            return redirect()->back()->with('success', 'ឆមាសត្រូវបានសង្គ្រោះឡើងវិញជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to restore semester: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការសង្គ្រោះ ❌');
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|boolean',
            ]);

            $semester = Semester::findOrFail($id);
            $semester->status = $request->status;
            $semester->save();

            return redirect()->back()->with('success', 'ស្ថានភាពឆមាសត្រូវបានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update semester status: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាពស្ថានភាព ❌');
        }
    }
}
