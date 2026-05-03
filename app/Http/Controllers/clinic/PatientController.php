<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicMedicalRecord;
use App\Models\clinic\ClinicPatient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientController extends Controller
{
    public function index()
    {
        return Inertia::render('clinic/Patients/Index', [
            'patients' => ClinicPatient::withCount(['appointments', 'medicalRecords'])->orderBy('full_name')->get(),
        ]);
    }

    public function show(ClinicPatient $patient)
    {
        $patient->load(['appointments.doctor.user', 'medicalRecords', 'billing.consultation']);
        return Inertia::render('clinic/Patients/Show', ['patient' => $patient]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'gender' => 'required|in:male,female,other',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'dob' => 'nullable|date',
        ]);
        ClinicPatient::create($validated);
        return redirect()->back()->with('success', 'Patient registered.');
    }

    public function update(Request $request, ClinicPatient $patient)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:100',
            'gender' => 'required|in:male,female,other',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'dob' => 'nullable|date',
        ]);
        $patient->update($validated);
        return redirect()->back()->with('success', 'Patient updated.');
    }

    public function destroy(ClinicPatient $patient)
    {
        $patient->delete();
        return redirect()->back()->with('success', 'Patient deleted.');
    }

    public function addRecord(Request $request, ClinicPatient $patient)
    {
        $request->validate(['record' => 'required|string']);
        $patient->medicalRecords()->create(['record' => $request->record]);
        return redirect()->back()->with('success', 'Medical record added.');
    }
}
