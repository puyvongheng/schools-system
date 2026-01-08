<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\PaymentMethod;
use Illuminate\Http\Request;

class PaymentMethodController extends Controller
{
    // List all payment methods
    public function index()
    {
        $methods = PaymentMethod::all();
        return response()->json($methods);
    }

    // Store a new payment method
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'slug' => 'required|string|unique:payment_methods,slug',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $method = PaymentMethod::create($data);

        return response()->json($method, 201);
    }

    // Show single payment method
    public function show(PaymentMethod $paymentMethod)
    {
        return response()->json($paymentMethod);
    }

    // Update payment method
    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'slug' => 'required|string|unique:payment_methods,slug,' . $paymentMethod->id,
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        $paymentMethod->update($data);

        return response()->json($paymentMethod);
    }

    // Delete payment method
    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}
