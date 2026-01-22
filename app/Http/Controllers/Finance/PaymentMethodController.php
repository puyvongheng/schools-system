<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule; // Import Rule
use Inertia\Inertia; // 2. Check Import
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class PaymentMethodController extends Controller
{
    public function index()
    {

        $methods = PaymentMethod::orderBy('id', 'desc')
            ->get()

            ->map(function ($method) {
                return [
                    ...$method->toArray(),
                    'icon' => $method->icon
                        ? (str_starts_with($method->icon, 'http')
                            ? $method->icon
                            : asset('storage/' . $method->icon))
                        : null,
                ];
            });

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
            // 'icon' => 'nullable|string', // Validated icon as string/url
            'icon_url' => 'nullable|string',
            'icon_file' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'description' => 'nullable|string'
        ]);
        $data = $request->only(['name', 'slug', 'status', 'description']);

        // បើមាន File គឺទុក File បើអត់ទេ យកតាម URL field
        if ($request->hasFile('icon_file')) {
            $path = $request->file('icon_file')->store('payment_icons', 'public');
            $data['icon'] = $path;
        } else {
            $data['icon'] = $request->icon_url;
        }

        PaymentMethod::create($data);
        return redirect()->back()->with('success', 'Payment Method Created');
    }
    public function updateStatus(Request $request, PaymentMethod $paymentMethod)
    {
        $request->validate([
            'status' => 'required|in:active,inactive',
        ]);

        $paymentMethod->update([
            'status' => $request->status,
        ]);

        return redirect()->back()->with('success', 'Payment Method status updated');
    }


    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:255', Rule::unique('payment_methods')->ignore($paymentMethod->id)],
            'status' => 'required|in:active,inactive',
            // 'icon' => 'nullable|string',
            'icon_url' => 'nullable|string',
            'icon_file' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',

            'description' => 'nullable|string'
        ]);

        $data = $request->only(['name', 'slug', 'status', 'description']);

        if ($request->hasFile('icon_file')) {
            if (
                $paymentMethod->icon &&
                !Str::startsWith($paymentMethod->icon, ['http://', 'https://']) &&
                Storage::disk('public')->exists($paymentMethod->icon)
            ) {
                Storage::disk('public')->delete($paymentMethod->icon);
            }

            // 💾 store new icon
            $path = $request->file('icon_file')->store('payment_icons', 'public');
            $data['icon'] = $path;
        } else {
            // no new file uploaded → keep existing icon
            $data['icon'] = $paymentMethod->icon;
        }


        $paymentMethod->update($data);
        return redirect()->back()->with('success', 'Payment Method Updated');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();
        return redirect()->back()->with('success', 'Payment Method Removed');
    }
}
