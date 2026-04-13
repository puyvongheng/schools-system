<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use Inertia\Inertia;
use Illuminate\Support\Facades\{DB, Log};
use Carbon\Carbon;

class AcademicYearController extends Controller
{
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
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'academic_year')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'description' => $a->description,
                'event'       => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id'  => $a->subject_id,
                'properties'  => $a->properties,
                'created_at'  => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Calendar/academicyears/Index', [
            'academicYears' => $academicYears,
            'filters'       => $request->all(),
            'activities'    => $activities,
        ]);
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: PDF
    // ══════════════════════════════════════════════════════

    public function pdf(Request $request)
    {
        $academicYears = AcademicYear::filter($request->all())->get();

        $html = view('Educational.pdf.academic_years', [
            'academicYears' => $academicYears,
            'exportedBy'    => auth()->user()->name ?? auth()->user()->email,
            'date'          => now()->format('d/m/Y'),
            'typefile'      => 'pdf'
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode'             => 'utf-8',
            'format'           => 'A4-P',
            'margin_top'       => 15,
            'margin_bottom'    => 15,
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'fontDir'          => [public_path('fonts')],
            'fontdata'         => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol'       => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'tacteng'    => ['R' => 'TACTENG.TTF'],
            ]
        ]);
        $mpdf->WriteHTML($html);

        // Log export activity
        activity('academic_year')
            ->causedBy(auth()->user())
            ->log('Exported Academic Years as PDF by ' . (auth()->user()->name ?? auth()->user()->email));

        return $mpdf->Output('academic_years.pdf', 'I');
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: Excel
    // ══════════════════════════════════════════════════════

    public function excle(Request $request)
    {
        $academicYears = AcademicYear::filter($request->all())->get();

        $html = view('Educational.pdf.academic_years', [
            'academicYears' => $academicYears,
            'exportedBy'    => auth()->user()->name ?? auth()->user()->email,
            'date'          => now()->format('d/m/Y'),
            'typefile'      => 'xls'
        ])->render();

        $filename = 'academic_years_' . now()->format('Ymd_His') . '.xls';
        $bom = "\xEF\xBB\xBF";

        activity('academic_year')
            ->causedBy(auth()->user())
            ->log('Exported Academic Years as Excel by ' . (auth()->user()->name ?? auth()->user()->email));

        return response($bom . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    // ══════════════════════════════════════════════════════
    // EXPORT: CSV
    // ══════════════════════════════════════════════════════

    public function csv(Request $request)
    {
        $academicYears = AcademicYear::filter($request->all())->get();

        $filename = 'academic_years_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Cache-Control'       => 'max-age=0',
        ];

        activity('academic_year')
            ->causedBy(auth()->user())
            ->log('Exported Academic Years as CSV by ' . (auth()->user()->name ?? auth()->user()->email));

        return response()->stream(function () use ($academicYears) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Name', 'Generations', 'Start Date', 'End Date', 'Status']);

            foreach ($academicYears as $year) {
                fputcsv($handle, [
                    $year->name,
                    $year->generations,
                    $year->start_date ? $year->start_date->format('Y-m-d') : '',
                    $year->end_date ? $year->end_date->format('Y-m-d') : '',
                    $year->status ? 'Active' : 'Inactive'
                ]);
            }
            fclose($handle);
        }, 200, $headers);
    }

    // ══════════════════════════════════════════════════════
    // IMPORT: CSV
    // ══════════════════════════════════════════════════════

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls'
        ]);

        $file      = $request->file('file');
        $path      = $file->getRealPath();
        $extension = $file->getClientOriginalExtension();
        $count     = 0;
        $errors    = [];

        try {
            if (in_array($extension, ['csv', 'txt'])) {
                $handle = fopen($path, 'r');
                $bom    = fread($handle, 3);
                if ($bom != "\xEF\xBB\xBF") rewind($handle);

                $headers = fgetcsv($handle);
                if (!$headers) {
                    fclose($handle);
                    return redirect()->back()->withErrors(['file' => 'File is empty.']);
                }

                $headers = array_map(fn($h) => strtolower(trim($h)), $headers);

                while (($data = fgetcsv($handle)) !== FALSE) {
                    if (count($headers) !== count($data)) {
                        $errors[] = "Skipped row " . ($count + count($errors) + 2) . " due to column mismatch.";
                        continue;
                    }
                    $row = array_combine($headers, $data);
                    $this->processImportRow($row, $count, $errors);
                }
                fclose($handle);
            } else {
                return redirect()->back()->withErrors(['file' => 'Currently only CSV files are supported. Please save as CSV.']);
            }

            activity('academic_year')
                ->causedBy(auth()->user())
                ->withProperties(['imported_count' => $count, 'errors' => $errors])
                ->log("Imported {$count} Academic Years via CSV.");

            if (!empty($errors)) {
                return redirect()->back()->with('warning', "Imported {$count} records with some errors: " . implode(', ', $errors));
            }

            return redirect()->back()->with('success', "Successfully imported {$count} academic years.");

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['file' => 'Import failed: ' . $e->getMessage()]);
        }
    }

    protected function processImportRow($row, &$count, &$errors)
    {
        $name  = $row['name'] ?? $row['année académique'] ?? $row['ឆ្នាំសិក្សា'] ?? null;
        $gen   = $row['generations'] ?? $row['generation'] ?? $row['ជំនាន់'] ?? null;
        $start = $row['start_date'] ?? $row['start date'] ?? $row['ថ្ងៃចាប់ផ្ដើម'] ?? null;
        $end   = $row['end_date'] ?? $row['end date'] ?? $row['ថ្ងៃបញ្ចប់'] ?? null;

        if ($name) {
            try {
                AcademicYear::updateOrCreate(
                    ['name' => $name],
                    [
                        'generations' => (int)$gen,
                        'start_date'  => $start ? Carbon::parse($start) : null,
                        'end_date'    => $end ? Carbon::parse($end) : null,
                        'status'      => true
                    ]
                );
                $count++;
            } catch (\Exception $e) {
                $errors[] = "Error at '{$name}': " . $e->getMessage();
            }
        }
    }

    // ══════════════════════════════════════════════════════
    // STORE
    // ══════════════════════════════════════════════════════

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:academic_years,name',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'generations' => 'required|integer|min:1',
        ]);

        DB::beginTransaction();

        try {
            $academicYear = AcademicYear::create([
                'name'        => $validated['name'],
                'start_date'  => $validated['start_date'],
                'end_date'    => $validated['end_date'],
                'generations' => $validated['generations'],
                'status'      => true,
            ]);

            // Auto-create 3 Semesters (Semester 1, Semester 2, and Summer)
            foreach (['Semester 1', 'Semester 2', 'Summer'] as $semesterName) {
                Semester::create([
                    'name'             => $semesterName,
                    'academic_year_id' => $academicYear->id,
                    'start_date'       => $validated['start_date'],
                    'end_date'         => $validated['end_date'],
                ]);
            }

            // Log: activity is auto-logged by LogsActivity trait on the model
            activity('academic_year')
                ->causedBy(auth()->user())
                ->performedOn($academicYear)
                ->withProperties([
                    'name'        => $academicYear->name,
                    'generations' => $academicYear->generations,
                ])
                ->log("Created Academic Year \"{$academicYear->name}\" with 3 semesters (including Summer).");

            DB::commit();
            return redirect()->back()->with('success', 'Academic Year and 3 Semesters (including Summer) created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->withErrors(['error' => 'Something went wrong: ' . $e->getMessage()]);
        }
    }

    // ══════════════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════════════

    public function update(Request $request, $id)
    {
        $academicYear = AcademicYear::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'generations' => 'required|integer|min:1',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
        ]);

        $existingAcademicYear = AcademicYear::where('name', $validated['name'])
            ->where('id', '!=', $academicYear->id)
            ->first();

        if ($existingAcademicYear) {
            return redirect()->back()->withInput()->withErrors(['name' => 'Another academic year with this name already exists.']);
        }

        $academicYear->update($validated);

        // model trait auto-logs the update; no manual log needed here

        return redirect()->back()->with('success', 'Academic Year updated successfully.');
    }

    // ══════════════════════════════════════════════════════
    // DESTROY (Soft Delete / Force Delete)
    // ══════════════════════════════════════════════════════

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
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
                return redirect()->back()->with('success', 'Academic Year and its semesters permanently deleted.');
            }

            // Soft delete semesters & the academic year (trait auto-logs deleted)
            $academicYear->semesters()->each(fn($s) => $s->delete());
            $academicYear->delete();

            DB::commit();
            return redirect()->back()->with('success', 'Academic Year moved to trash.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════
    // RESTORE
    // ══════════════════════════════════════════════════════

    public function restore($id)
    {
        DB::beginTransaction();
        try {
            $academicYear = AcademicYear::onlyTrashed()->findOrFail($id);

            $academicYear->restore();

            $academicYear->semesters()->withTrashed()->each(fn($s) => $s->restore());

            // Log restore manually (trait auto-logs 'restored' event)
            activity('academic_year')
                ->causedBy(auth()->user())
                ->performedOn($academicYear)
                ->log("Restored Academic Year \"{$academicYear->name}\".");

            DB::commit();
            return redirect()->back()->with('success', 'Academic Year and its semesters restored successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());
            return redirect()->back()->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════
    // UPDATE STATUS
    // ══════════════════════════════════════════════════════

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $academicYear = AcademicYear::findOrFail($id);
        $oldStatus    = $academicYear->status;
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
            ->log("Status of Academic Year \"{$academicYear->name}\" changed to " . ($request->status ? 'Active' : 'Inactive') . ".");

        return redirect()->back()->with('success', 'Status updated successfully.');
    }
}
