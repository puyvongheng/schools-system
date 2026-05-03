<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicAppointment;
use App\Models\clinic\ClinicBilling;
use App\Models\clinic\ClinicDoctor;
use App\Models\clinic\ClinicPatient;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class ClinicDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        return Inertia::render('clinic/Dashboard', [
            'stats' => [
                'total_doctors' => ClinicDoctor::count(),
                'total_patients' => ClinicPatient::count(),
                'appointments_today' => ClinicAppointment::whereDate('appointment_date', $today)->count(),
                'pending' => ClinicAppointment::where('status', 'pending')->count(),
                'completed_today' => ClinicAppointment::where('status', 'completed')->whereDate('appointment_date', $today)->count(),
                'revenue_today' => ClinicBilling::where('status', 'paid')->whereDate('paid_at', $today)->sum('total'),
                'unpaid_bills' => ClinicBilling::where('status', 'unpaid')->count(),
            ],
            'recent_appointments' => ClinicAppointment::with(['patient', 'doctor.user'])
                ->orderBy('appointment_date', 'desc')
                ->take(5)
                ->get(),
            'recent_sales' => ClinicBilling::with(['patient', 'items.inventory'])
                ->whereNull('consultation_id')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get(),
        ]);
    }
}
