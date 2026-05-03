<?php

namespace App\Http\Controllers\Guesthouse;

use App\Http\Controllers\Controller;
use App\Models\Guesthouse\GuesthouseBooking;
use App\Models\Guesthouse\GuesthouseUtility;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UtilityController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:guesthouse_bookings,id',
            'prev_electricity_unit' => 'required|integer',
            'curr_electricity_unit' => 'required|integer',
            'electricity_rate' => 'required|numeric',
            'prev_water_unit' => 'required|integer',
            'curr_water_unit' => 'required|integer',
            'water_rate' => 'required|numeric',
            'fixed_service_fee' => 'required|numeric',
            'billing_month' => 'required|string',
        ]);

        $elec_usage = $validated['curr_electricity_unit'] - $validated['prev_electricity_unit'];
        $water_usage = $validated['curr_water_unit'] - $validated['prev_water_unit'];

        $total = ($elec_usage * $validated['electricity_rate']) +
            ($water_usage * $validated['water_rate']) +
            $validated['fixed_service_fee'];

        GuesthouseUtility::create(array_merge($validated, ['total_amount' => $total]));

        return redirect()->back()->with('success', 'Utility bill generated.');
    }

    public function markAsPaid(GuesthouseUtility $utility)
    {
        $utility->update(['status' => 'paid']);
        return redirect()->back()->with('success', 'Utility bill marked as paid.');
    }
}
