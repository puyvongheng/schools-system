<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicBilling;
use App\Models\clinic\ClinicConsultation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BillingController extends Controller
{
    public function index()
    {
        return Inertia::render('clinic/Billing/Index', [
            'bills' => ClinicBilling::with(['patient', 'consultation.appointment.clinic'])
                ->orderBy('created_at', 'desc')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, ClinicConsultation $consultation)
    {
        $validated = $request->validate([
            'consultation_fee' => 'required|numeric|min:0',
            'medicine_fee' => 'required|numeric|min:0',
            'payment_method' => 'nullable|in:cash,aba,wing,card',
        ]);

        $total = $validated['consultation_fee'] + $validated['medicine_fee'];

        ClinicBilling::updateOrCreate(
            ['consultation_id' => $consultation->id],
            [
                'patient_id' => $consultation->appointment->patient_id,
                'consultation_fee' => $validated['consultation_fee'],
                'medicine_fee' => $validated['medicine_fee'],
                'total' => $total,
                'payment_method' => $validated['payment_method'] ?? null,
                'status' => $validated['payment_method'] ? 'paid' : 'unpaid',
                'paid_at' => $validated['payment_method'] ? now() : null,
            ]
        );

        return redirect()->back()->with('success', 'Bill saved.');
    }

    public function markPaid(Request $request, ClinicBilling $bill)
    {
        $request->validate(['payment_method' => 'required|in:cash,aba,wing,card']);
        $bill->update([
            'status' => 'paid',
            'payment_method' => $request->payment_method,
            'paid_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Payment recorded.');
    }
}
