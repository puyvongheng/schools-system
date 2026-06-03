<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Payment\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PaymentMethodController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:finance.payments.view', only: ['index']),
            new Middleware('permission:finance.payments.create', only: ['store']),
            new Middleware('permission:finance.payments.edit', only: ['update', 'updateStatus']),
            new Middleware('permission:finance.payments.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {

        $methods = PaymentMethod::orderBy('id', 'desc')
            ->get()

            ->map(function ($method) {
                return [
                    ...$method->toArray(),
                    'icon' => $method->icon
                        ? (str_starts_with($method->icon, 'http')
                            ? $method->icon
                            : asset('storage/'.$method->icon))
                        : null,
                ];
            });

        // Load recent activity logs
        $activities = [];
        if (\Illuminate\Support\Facades\Auth::user()?->can('system.activitylogs.view')) {
            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'payment_method')
                ->with('causer')
                ->latest()
                ->take(10)
                ->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'event' => $a->event,
                    // 👇 user info (causer)
                    'causer_id' => $a->causer_id,
                    'causer_type' => class_basename($a->causer_type),
                    'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                    'causer_avatar' => $a->causer?->userInformation?->avatar,

                    'subject_id' => $a->subject_id,
                    'properties' => $a->properties,
                    'created_at' => $a->created_at?->format('d/m/Y H:i'),
                ]);
        }

        // ៣. បង្កើត Array ទិន្នន័យរួម
        $data = [
            'methods' => $methods,
            'activities' => $activities,
        ];

        // ៤. ឆែកមើលថាជា API ឬ Web
        if ($request->expectsJson()) {
            return response()->json($data);
        }

        return Inertia::render('PaymentMethods/Index', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:payment_methods,slug',
            'status' => 'required|boolean',
            // 'icon' => 'nullable|string', // Validated icon as string/url
            'icon_url' => 'nullable|string',
            'icon_file' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'description' => 'nullable|string',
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
            'status' => 'required|boolean',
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
            'status' => 'required|boolean',
            // 'icon' => 'nullable|string',
            'icon_url' => 'nullable|string',
            'icon_file' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',

            'description' => 'nullable|string',
        ]);

        $data = $request->only(['name', 'slug', 'status', 'description']);

        if ($request->hasFile('icon_file')) {
            if (
                $paymentMethod->icon &&
                ! Str::startsWith($paymentMethod->icon, ['http://', 'https://']) &&
                Storage::disk('public')->exists($paymentMethod->icon)
            ) {
                Storage::disk('public')->delete($paymentMethod->icon);
            }

            // 💾 store new icon
            $path = $request->file('icon_file')->store('payment_icons', 'public');
            $data['icon'] = $path;
        } else {
            if ($request->icon_url !== $paymentMethod->icon) {
                if (
                    $paymentMethod->icon &&
                    ! Str::startsWith($paymentMethod->icon, ['http://', 'https://']) &&
                    Storage::disk('public')->exists($paymentMethod->icon)
                ) {
                    Storage::disk('public')->delete($paymentMethod->icon);
                }
            }
            $data['icon'] = $request->icon_url;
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
