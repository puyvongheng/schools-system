<?php

namespace App\Http\Controllers\Educational\Certificate;

use App\Http\Controllers\Controller;
use App\Models\Educational\Certificate\HonorCertificate;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Student\Student;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class HonorCertificateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scores.view', only: ['index', 'exportPdf', 'exportAllPdf']),
            new Middleware('permission:academic.scores.edit', only: ['store', 'update', 'destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = HonorCertificate::with([
            'student.userInformation',
            'academicYear',
            'semester',
            'issuedBy',
        ]);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->search) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('code', 'like', "%{$request->search}%")
                  ->orWhereHas('userInformation', fn($uq) =>
                    $uq->where('full_name', 'like', "%{$request->search}%")
                  );
            });
        }

        $certificates = $query->orderBy('rank')->orderByDesc('issued_date')->paginate(20)->withQueryString();

        return Inertia::render('Educational/Certificate/Index', [
            'certificates' => $certificates,
            'academicYears'=> AcademicYear::orderByDesc('id')->get(),
            'semesters'    => Semester::all(),
            'filters'      => $request->only(['academic_year_id', 'semester_id', 'search']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Educational/Certificate/Create', [
            'students'     => Student::with('userInformation')->orderBy('code')->get(),
            'academicYears'=> AcademicYear::orderByDesc('id')->get(),
            'semesters'    => Semester::all(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id'       => 'required|exists:students,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id'      => 'nullable|exists:semesters,id',
            'rank'             => 'required|integer|min:1',
            'avg_score'        => 'nullable|numeric|min:0|max:100',
            'total_score'      => 'nullable|numeric|min:0',
            'gpa'              => 'nullable|numeric|min:0|max:4',
            'grade'            => 'nullable|string|max:3',
            'description'      => 'nullable|string|max:255',
            'is_passing'       => 'boolean',
            'note'             => 'nullable|string',
            'issued_date'      => 'required|date',
        ]);

        HonorCertificate::create([
            ...$request->all(),
            'issued_by' => Auth::id(),
        ]);

        return back()->with('success', 'ប័ណ្ណសរសើរត្រូវបានបង្កើតដោយជោគជ័យ!');
    }

    public function update(Request $request, HonorCertificate $certificate)
    {
        $request->validate([
            'rank'        => 'required|integer|min:1',
            'avg_score'   => 'nullable|numeric',
            'total_score' => 'nullable|numeric',
            'gpa'         => 'nullable|numeric',
            'grade'       => 'nullable|string|max:3',
            'description' => 'nullable|string',
            'is_passing'  => 'boolean',
            'note'        => 'nullable|string',
            'issued_date' => 'required|date',
        ]);

        $certificate->update($request->all());

        return back()->with('success', 'ប័ណ្ណសរសើរត្រូវបានកែប្រែ!');
    }

    public function destroy(HonorCertificate $certificate)
    {
        $certificate->delete();
        return back()->with('success', 'ប័ណ្ណសរសើរត្រូវបានលុប!');
    }

    // ── PDF: single certificate ──────────────────────────────────────────────
    public function exportPdf(HonorCertificate $certificate)
    {
        $certificate->load(['student.userInformation', 'academicYear', 'semester']);
        $s = $certificate->student;
        $info = $s->userInformation;

        $studentData = (object)[
            'id'               => $s->id,
            'latin_last_name'  => $info->last_name ?? '',
            'latin_first_name' => $info->first_name ?? $info->full_name ?? '',
            'gender'           => $info->gender === 'female' ? 'F' : 'M',
            'major'            => 'N/A',
            'year_level'       => 'N/A',
            'academic_year'    => $certificate->academicYear?->name ?? 'N/A',
        ];

        $html = view('Educational.pdf.certificate', [
            'student'     => $studentData,
            'semester'    => $certificate->semester,
            'rank'        => $certificate->rank,
            'avgScore'    => $certificate->avg_score ?? 0,
            'totalScore'  => $certificate->total_score ?? 0,
            'gpa'         => $certificate->gpa ?? 0,
            'grade'       => $certificate->grade ?? 'A',
            'description' => $certificate->description ?? 'ល្អប្រសើរ',
            'isPassing'   => $certificate->is_passing,
            'date'        => $certificate->issued_date->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
        $mpdf->WriteHTML($html);

        $name = 'certificate_' . $s->code . '_' . date('Ymd') . '.pdf';
        return $mpdf->Output($name, 'I');
    }
}
