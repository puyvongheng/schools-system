<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicAppointment;
use App\Models\clinic\ClinicDoctor;
use App\Models\clinic\ClinicPatient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function index()
    {
        return Inertia::render('clinic/Appointments/Index', [
            'appointments' => ClinicAppointment::with(['patient', 'doctor.user', 'consultation'])
                ->orderBy('appointment_date', 'desc')
                ->paginate(20),
            'doctors' => ClinicDoctor::with('user')->get(),
            'patients' => ClinicPatient::orderBy('full_name')->get(['id', 'full_name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:clinic_patients,id',
            'doctor_id' => 'required|exists:clinic_doctors,id',
            'appointment_date' => 'required|date',
        ]);
        $validated['status'] = 'pending';
        ClinicAppointment::create($validated);
        return redirect()->back()->with('success', 'Appointment booked.');
    }

    public function updateStatus(Request $request, ClinicAppointment $appointment)
    {
        $request->validate(['status' => 'required|in:pending,completed,cancelled']);
        $appointment->update(['status' => $request->status]);
        return redirect()->back()->with('success', 'Status updated.');
    }

    public function destroy(ClinicAppointment $appointment)
    {
        $appointment->delete();
        return redirect()->back()->with('success', 'Appointment deleted.');
    }
}
