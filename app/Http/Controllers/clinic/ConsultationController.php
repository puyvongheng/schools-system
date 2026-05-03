<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicAppointment;
use App\Models\clinic\ClinicConsultation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function show(ClinicAppointment $appointment)
    {
        $appointment->load(['patient', 'doctor.user', 'consultation.prescriptions', 'consultation.billing']);
        return Inertia::render('clinic/Consultations/Show', ['appointment' => $appointment]);
    }

    public function store(Request $request, ClinicAppointment $appointment)
    {
        $validated = $request->validate([
            'symptoms' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $consultation = $appointment->consultation()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            $validated
        );

        // Mark appointment as completed
        $appointment->update(['status' => 'completed']);

        return redirect()->back()->with('success', 'Consultation saved.');
    }

    public function addPrescription(Request $request, ClinicConsultation $consultation)
    {
        $validated = $request->validate([
            'medicine_name' => 'required|string|max:150',
            'dosage' => 'nullable|string|max:100',
            'duration' => 'nullable|string|max:100',
        ]);
        $consultation->prescriptions()->create($validated);
        return redirect()->back()->with('success', 'Prescription added.');
    }

    public function destroyPrescription(\App\Models\clinic\ClinicPrescription $prescription)
    {
        $prescription->delete();
        return redirect()->back()->with('success', 'Prescription removed.');
    }
}
