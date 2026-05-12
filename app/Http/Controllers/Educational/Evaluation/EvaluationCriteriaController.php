<?php
namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Exports\EvaluationCriteriaExport;
use App\Imports\EvaluationCriteriaImport;
use Maatwebsite\Excel\Facades\Excel;
use niklasravnsborg\LaravelPdf\Facades\Pdf;

class EvaluationCriteriaController extends Controller
{
    public function index()
    {
        $criteria = EvaluationCriteria::orderBy('code')->get();
        return Inertia::render('Educational/Evaluation/Criteria/Index', [
            'criteria' => $criteria,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|unique:evaluation_criteria,code',
            'question' => 'required|string',
            'is_active' => 'boolean',
        ]);

        EvaluationCriteria::create($request->all());

        return back()->with('success', 'Criteria created successfully!');
    }

    public function update(Request $request, EvaluationCriteria $criteria)
    {
        $request->validate([
            'code' => 'required|unique:evaluation_criteria,code,' . $criteria->id,
            'question' => 'required|string',
            'is_active' => 'boolean',
        ]);

        $criteria->update($request->all());

        return back()->with('success', 'Criteria updated successfully!');
    }

    public function destroy(EvaluationCriteria $criteria)
    {
        $criteria->delete();
        return back()->with('success', 'Criteria deleted successfully!');
    }

    public function export(Request $request)
    {
        $format = $request->get('format', 'xlsx');
        $fileName = 'evaluation_criteria_' . now()->format('Ymd_His') . '.' . $format;
        
        $writerType = match($format) {
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            default => \Maatwebsite\Excel\Excel::XLSX,
        };

        return Excel::download(new EvaluationCriteriaExport, $fileName, $writerType);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,csv,xls',
        ]);

        Excel::import(new EvaluationCriteriaImport, $request->file('file'));

        return back()->with('success', 'Criteria imported successfully!');
    }

    public function exportPdf()
    {
        $criteria = EvaluationCriteria::orderBy('code')->get();
        
        $pdf = Pdf::loadView('evaluation.criteria_pdf', [
            'criteria' => $criteria,
            'title' => 'Evaluation Criteria List'
        ]);

        return $pdf->stream('evaluation_criteria.pdf');
    }
}
