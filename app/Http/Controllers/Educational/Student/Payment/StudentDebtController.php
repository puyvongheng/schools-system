<?php

namespace App\Http\Controllers\Educational\Student\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Educational\Student\Student;
use App\Services\PdfService;
use Inertia\Inertia;

class StudentDebtController extends Controller
{
    public function debts(Request $request)
    {
        // Find students who have an overall balance > 0 across ALL their registrations
        $query = Student::with([
            'userInformation',
            'latestEnrollment.curriculum.majorDegreeLevel.major:id,name',
            'latestEnrollment.curriculum.majorDegreeLevel.degreeLevel:id,name',
            'latestEnrollment.curriculum.academicYear:id,name'
        ])
        ->whereHas('registrations')
        ->withSum('registrations', 'final_fee')
        ->withSum(['payments' => function($q) {
            $q->whereIn('verify_status', ['verified', 'pending']);
        }], 'amount_paid')
        ->havingRaw('COALESCE(registrations_sum_final_fee, 0) > COALESCE(payments_sum_amount_paid, 0)');

        // Search options
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                  ->orWhereHas('userInformation', function($u) use ($search) {
                      $u->where('first_name', 'like', "%$search%")
                        ->orWhere('last_name', 'like', "%$search%");
                  });
            });
        }
 
        // Sorting
        $sortField = $request->input('sort_field', 'registrations_sum_final_fee');
        $sortOrder = $request->input('sort_order', 'descend') === 'ascend' ? 'asc' : 'desc';

        if ($sortField === 'balance') {
            $query->orderByRaw('(COALESCE(registrations_sum_final_fee, 0) - COALESCE(payments_sum_amount_paid, 0)) ' . $sortOrder);
        } else {
            $query->orderBy($sortField, $sortOrder);
        }

        $debts = $query->paginate($request->input('per_page', 20))->withQueryString();

        // Transform collection to add 'balance' and 'amount_due' properties matching the UI expectations
        $debts->getCollection()->transform(function($student) {
            $totalFee = (float) $student->registrations_sum_final_fee;
            $totalPaid = (float) $student->payments_sum_amount_paid;
            
            $student->amount_due = $totalFee;
            $student->balance = max(0, $totalFee - $totalPaid);
            
            return clone $student; 
        });

        // Summary calculations for the footer
        $allDebtorsForSummary = (clone $query)->get();
        $debtSummary = [
            'total' => $allDebtorsForSummary->count(),
            'total_balance' => $allDebtorsForSummary->sum(fn($s) => max(0, (float)$s->registrations_sum_final_fee - (float)$s->payments_sum_amount_paid)),
            'by_year' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->academicYear?->name ?? 'N/A')
                ->map(fn($group) => $group->count()),
            'by_major' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A')
                ->map(fn($group) => $group->count()),
            'by_level' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->year_level ?? 'N/A')
                ->map(fn($group) => $group->count()),
        ];

        return Inertia::render('Educational/Student/Payment/Debt/Index', [
            'debts' => $debts,
            'debtSummary' => $debtSummary,
            'filters' => $request->all(),
            'options' => [
                'majors' => \App\Models\Educational\Structure\Major::select('id', 'name')->get(),
            ]
        ]);
    }

    public function debtsPdf(Request $request)
    {
        $query = Student::with([
            'userInformation',
            'latestEnrollment.curriculum.majorDegreeLevel.major:id,name',
            'latestEnrollment.curriculum.majorDegreeLevel.degreeLevel:id,name',
            'latestEnrollment.curriculum.academicYear:id,name'
        ])
        ->whereHas('registrations')
        ->withSum('registrations', 'final_fee')
        ->withSum(['payments' => function($q) {
            $q->whereIn('verify_status', ['verified', 'pending']);
        }], 'amount_paid')
        ->havingRaw('COALESCE(registrations_sum_final_fee, 0) > COALESCE(payments_sum_amount_paid, 0)');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                  ->orWhereHas('userInformation', function($u) use ($search) {
                      $u->where('first_name', 'like', "%$search%")
                        ->orWhere('last_name', 'like', "%$search%");
                  });
            });
        }
        
        if ($request->filled('major_id')) {
            $query->whereHas('latestEnrollment.curriculum.majorDegreeLevel', function($m) use ($request) {
                $m->where('major_id', $request->major_id);
            });
        }

        $students = $query->get()->map(function($student) {
            $totalFee = (float) $student->registrations_sum_final_fee;
            $totalPaid = (float) $student->payments_sum_amount_paid;
            $student->amount_due = $totalFee;
            $student->balance = max(0, $totalFee - $totalPaid);
            return $student;
        });

        $html = view('Educational.pdf.payment.debts', [
            'students' => $students,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->email ?? 'Admin'
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 30,
        ]);
        
        $mpdf->SetTitle('បញ្ជីនិស្សិតជំពាក់ប្រាក់');
        $mpdf->WriteHTML($html);
        
        return $mpdf->Output('Student_Debts_' . now()->format('Ymd') . '.pdf', 'I');
    }
}
