<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class AcademicYearController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.academic_years.view', only: ['index', 'show', 'pdf', 'excle', 'csv']),
            new Middleware('permission:academic.academic_years.create', only: ['create', 'store', 'import']),
            new Middleware('permission:academic.academic_years.edit', only: ['edit', 'update', 'updateStatus']),
            new Middleware('permission:academic.academic_years.delete', only: ['destroy', 'batchDestroy', 'restore']),
        ];
    }

    // ══════════════════════════════════════════════════════
    // INDEX
    // ══════════════════════════════════════════════════════

    public function index(Request $request)
    {
        $query = AcademicYear::filter($request->all());

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }

        $academicYears = $query->paginate($request->input('per_page', 10))
            ->withQueryString();

        // Load recent activity logs for this model
        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'academic_year')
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

        try {
            return Inertia::render('Educational/Calendar/academicyears/Index', [
                'academicYears' => $academicYears,
                'filters' => $request->all(),
                'activities' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Error loading academic year index: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: PDF
    // ══════════════════════════════════════════════════════

    public function pdf(Request $request)
    {
        try {
            $academicYears = AcademicYear::filter($request->all())->get();

            $html = view('Educational.pdf.academic_years', [
                'academicYears' => $academicYears,
                'exportedBy' => auth()->user()->name ?? auth()->user()->email,
                'date' => now()->format('d/m/Y'),
                'typefile' => 'pdf',
            ])->render();

            $mpdf = \App\Services\PdfService::createMpdf([
                'format' => 'A4-P',
            ]);
            $mpdf->WriteHTML($html);

            // Log export activity
            activity('academic_year')
                ->causedBy(auth()->user())
                ->log('Exported Academic Years as PDF by '.(auth()->user()->name ?? auth()->user()->email));

            return $mpdf->Output('academic_years.pdf', 'I');
        } catch (\Exception $e) {
            Log::error('Failed to generate academic year PDF: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក PDF ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: Excel
    // ══════════════════════════════════════════════════════

    public function excle(Request $request)
    {
        try {
            $academicYears = AcademicYear::filter($request->all())->get();

            $html = view('Educational.pdf.academic_years', [
                'academicYears' => $academicYears,
                'exportedBy' => auth()->user()->name ?? auth()->user()->email,
                'date' => now()->format('d/m/Y'),
                'typefile' => 'xls',
            ])->render();

            $filename = 'academic_years_'.now()->format('Ymd_His').'.xls';
            $bom = "\xEF\xBB\xBF";

            activity('academic_year')
                ->causedBy(auth()->user())
                ->log('Exported Academic Years as Excel by '.(auth()->user()->name ?? auth()->user()->email));

            return response($bom.$html)
                ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
                ->header('Content-Disposition', "attachment; filename=\"$filename\"")
                ->header('Cache-Control', 'max-age=0');
        } catch (\Exception $e) {
            Log::error('Failed to generate academic year Excel: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក Excel ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: CSV
    // ══════════════════════════════════════════════════════

    public function csv(Request $request)
    {
        try {
            $academicYears = AcademicYear::filter($request->all())->get();

            $filename = 'academic_years_'.now()->format('Ymd_His').'.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
                'Cache-Control' => 'max-age=0',
            ];

            activity('academic_year')
                ->causedBy(auth()->user())
                ->log('Exported Academic Years as CSV by '.(auth()->user()->name ?? auth()->user()->email));

            return response()->stream(function () use ($academicYears) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, ['Name', 'Generations', 'Start Date', 'End Date', 'Status']);

                foreach ($academicYears as $year) {
                    fputcsv($handle, [
                        $year->name,
                        $year->generations,
                        $year->start_date ? $year->start_date->format('Y-m-d') : '',
                        $year->end_date ? $year->end_date->format('Y-m-d') : '',
                        $year->status ? 'Active' : 'Inactive',
                    ]);
                }
                fclose($handle);
            }, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Failed to generate academic year CSV: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការទាញយក CSV ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // IMPORT: CSV
    // ══════════════════════════════════════════════════════

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $extension = $file->getClientOriginalExtension();
        $count = 0;
        $errors = [];

        try {
            if (in_array($extension, ['csv', 'txt'])) {
                $handle = fopen($path, 'r');
                $bom = fread($handle, 3);
                if ($bom != "\xEF\xBB\xBF") {
                    rewind($handle);
                }

                $headers = fgetcsv($handle);
                if (! $headers) {
                    fclose($handle);

                    return redirect()->back()->withErrors(['file' => 'ឯកសារទទេ ❌']);
                }

                $headers = array_map(fn ($h) => strtolower(trim($h)), $headers);

                while (($data = fgetcsv($handle)) !== false) {
                    if (count($headers) !== count($data)) {
                        $errors[] = 'រំលងជួរទី '.($count + count($errors) + 2).' ដោយសារចំនួនជួរឈរមិនត្រូវគ្នា។';

                        continue;
                    }
                    $row = array_combine($headers, $data);
                    $this->processImportRow($row, $count, $errors);
                }
                fclose($handle);
            } else {
                return redirect()->back()->withErrors(['file' => 'បច្ចុប្បន្នគាំទ្រតែឯកសារ CSV ប៉ុណ្ណោះ។ សូមរក្សាទុកជា CSV។']);
            }

            activity('academic_year')
                ->causedBy(auth()->user())
                ->withProperties(['imported_count' => $count, 'errors' => $errors])
                ->log("Imported {$count} Academic Years via CSV.");

            if (! empty($errors)) {
                return redirect()->back()->with('warning', "បាននាំចូល {$count} កំណត់ត្រា ប៉ុន្តែមានកំហុសខ្លះ៖ ".implode(', ', $errors));
            }

            return redirect()->back()->with('success', "បាននាំចូលឆ្នាំសិក្សាចំនួន {$count} ដោយជោគជ័យ ✅");

        } catch (\Exception $e) {
            Log::error('Academic year import failed: '.$e->getMessage());

            return redirect()->back()->withErrors(['file' => 'ការនាំចូលបរាជ័យ៖ '.$e->getMessage()]);
        }
    }

    protected function processImportRow($row, &$count, &$errors)
    {
        $name = $row['name'] ?? $row['année académique'] ?? $row['ឆ្នាំសិក្សា'] ?? null;
        $gen = $row['generations'] ?? $row['generation'] ?? $row['ជំនាន់'] ?? null;
        $start = $row['start_date'] ?? $row['start date'] ?? $row['ថ្ងៃចាប់ផ្ដើម'] ?? null;
        $end = $row['end_date'] ?? $row['end date'] ?? $row['ថ្ងៃបញ្ចប់'] ?? null;

        if ($name) {
            try {
                AcademicYear::updateOrCreate(
                    ['name' => $name],
                    [
                        'generations' => (int) $gen,
                        'start_date' => $start ? Carbon::parse($start) : null,
                        'end_date' => $end ? Carbon::parse($end) : null,
                        'status' => true,
                    ]
                );
                $count++;
            } catch (\Exception $e) {
                $errors[] = "Error at '{$name}': ".$e->getMessage();
            }
        }
    }

    // ══════════════════════════════════════════════════════
    // STORE
    // ══════════════════════════════════════════════════════

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:academic_years,name',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'generations' => 'required|integer|min:1|unique:academic_years,generations',
        ]);

        try {
            DB::beginTransaction();
            $academicYear = AcademicYear::create([
                'name' => $validated['name'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'generations' => $validated['generations'],
                'status' => true,
            ]);

            // Auto-create 3 Semesters (Semester 1, Semester 2, and Summer)
            foreach ([1, 2, 3] as $semesterName) {
                Semester::create([
                    'name' => $semesterName,
                    'academic_year_id' => $academicYear->id,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                ]);
            }

            // Log: activity is auto-logged by LogsActivity trait on the model
            activity('academic_year')
                ->causedBy(auth()->user())
                ->performedOn($academicYear)
                ->withProperties([
                    'name' => $academicYear->name,
                    'generations' => $academicYear->generations,
                ])
                ->log("Created Academic Year \"{$academicYear->name}\" with 3 semesters (including Summer).");

            DB::commit();

            return redirect()->back()->with('success', 'ឆ្នាំសិក្សា និងឆមាសទាំង ៣ ត្រូវបានបង្កើតដោយជោគជ័យ ✅');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to store academic year: '.$e->getMessage(), ['request' => $request->all()]);

            return redirect()->back()->withInput()->withErrors(['error' => 'មានបញ្ហាមួយចំនួន៖ '.$e->getMessage()]);
        }
    }

    // ══════════════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════════════

    public function update(Request $request, $id)
    {
        try {
            $academicYear = AcademicYear::findOrFail($id);

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'generations' => 'required|integer|min:1',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            $existingAcademicYear = AcademicYear::where(function ($q) use ($validated) {
                $q->where('name', $validated['name'])
                    ->orWhere('generations', $validated['generations']);
            })
                ->where('id', '!=', $academicYear->id)
                ->first();

            if ($existingAcademicYear) {
                $errorField = $existingAcademicYear->name === $validated['name'] ? 'name' : 'generations';
                $errorMessage = $errorField === 'name' ? 'ឆ្នាំសិក្សាដែលមានឈ្មោះនេះមានរួចហើយ ⚠️' : 'ជំនាន់នេះមានរួចហើយ មិនអាចបង្កើតស្ទួនបានទេ ⚠️';

                return redirect()->back()->withInput()->withErrors([$errorField => $errorMessage]);
            }

            $academicYear->update($validated);

            return redirect()->back()->with('success', 'ឆ្នាំសិក្សាត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update academic year: '.$e->getMessage(), ['id' => $id, 'request' => $request->all()]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // DESTROY (Soft Delete / Force Delete)
    // ══════════════════════════════════════════════════════

    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            $academicYear = AcademicYear::withTrashed()->findOrFail($id);

            if ($academicYear->trashed()) {
                $name = $academicYear->name;

                $academicYear->semesters()->forceDelete();
                $academicYear->forceDelete();

                activity('academic_year')
                    ->causedBy(auth()->user())
                    ->withProperties(['academic_year_id' => $id, 'name' => $name])
                    ->log("Permanently deleted Academic Year \"{$name}\".");

                DB::commit();

                return redirect()->back()->with('success', 'ឆ្នាំសិក្សា និងឆមាសត្រូវបានលុបជាអចិន្ត្រៃយ៍ជោគជ័យ ✅');
            }

            // Soft delete semesters & the academic year (trait auto-logs deleted)
            $academicYear->semesters()->each(fn ($s) => $s->delete());
            $academicYear->delete();

            DB::commit();

            return redirect()->back()->with('success', 'ឆ្នាំសិក្សាត្រូវបានដាក់ក្នុងធុងសំរាម ✅');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete academic year: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'ការលុបបរាជ័យ៖ '.$e->getMessage());
        }
    }

    public function batchDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:academic_years,id',
        ]);

        try {
            DB::beginTransaction();
            AcademicYear::whereIn('id', $validated['ids'])->each(function ($year) {
                $year->semesters()->each(fn ($s) => $s->delete());
                $year->delete();
            });
            DB::commit();

            return back()->with('success', 'បានលុបឆ្នាំសិក្សាដែលបានជ្រើសរើសដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to batch delete academic years: '.$e->getMessage());

            return back()->with('error', 'បរាជ័យក្នុងការលុបឆ្នាំសិក្សា ❌');
        }
    }

    // ══════════════════════════════════════════════════════
    // RESTORE
    // ══════════════════════════════════════════════════════

    public function restore($id)
    {
        try {
            DB::beginTransaction();
            $academicYear = AcademicYear::onlyTrashed()->findOrFail($id);

            $academicYear->restore();

            $academicYear->semesters()->withTrashed()->each(fn ($s) => $s->restore());

            // Log restore manually (trait auto-logs 'restored' event)
            activity('academic_year')
                ->causedBy(auth()->user())
                ->performedOn($academicYear)
                ->log("Restored Academic Year \"{$academicYear->name}\".");

            DB::commit();

            return redirect()->back()->with('success', 'ឆ្នាំសិក្សា និងឆមាសត្រូវបានសង្គ្រោះឡើងវិញជោគជ័យ ✅');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to restore academic year: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'ការសង្គ្រោះបរាជ័យ៖ '.$e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════
    // UPDATE STATUS
    // ══════════════════════════════════════════════════════

    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|boolean',
            ]);

            $academicYear = AcademicYear::findOrFail($id);
            $oldStatus = $academicYear->status;
            $academicYear->status = $request->status;
            $academicYear->save();

            // Activity auto-logged via trait; add custom context log
            activity('academic_year')
                ->causedBy(auth()->user())
                ->performedOn($academicYear)
                ->withProperties([
                    'old_status' => $oldStatus ? 'Active' : 'Inactive',
                    'new_status' => $request->status ? 'Active' : 'Inactive',
                ])
                ->log("Status of Academic Year \"{$academicYear->name}\" changed to ".($request->status ? 'Active' : 'Inactive').'.');

            return redirect()->back()->with('success', 'ស្ថានភាពត្រូវបានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error('Failed to update academic year status: '.$e->getMessage(), ['id' => $id]);

            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាពស្ថានភាព ❌');
        }
    }
}
