<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule; // Import Rule
use Inertia\Inertia; // 2. Check Import

class PaymentMethodController extends Controller
{
    public function index()
    {
        $methods = PaymentMethod::orderBy('id', 'desc')->get();

        // You must return Inertia::render
        return Inertia::render('PaymentMethods/Index', [
            'methods' => $methods
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:payment_methods,slug',
            'status' => 'required|in:active,inactive',
            'icon' => 'nullable|string', // Validated icon as string/url
            'description' => 'nullable|string'
        ]);

        PaymentMethod::create($request->all());

        return redirect()->back()->with('success', 'Payment Method Created');
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            // Ignore current ID during unique check
            'slug' => ['required', 'string', 'max:255', Rule::unique('payment_methods')->ignore($paymentMethod->id)],
            'status' => 'required|in:active,inactive',
            'icon' => 'nullable|string',
            'description' => 'nullable|string'
        ]);

        $paymentMethod->update($request->all());

        return redirect()->back()->with('success', 'Payment Method Updated');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();
        return redirect()->back()->with('success', 'Payment Method Removed');
    }
}
