<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Subscriptions\SubscriptionService;
use App\Models\Ecommerce\Subscriptions\SubscriptionPlan;
use App\Models\Ecommerce\Subscriptions\UserSubscription;
use App\Models\Ecommerce\Subscriptions\SubscriptionHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    // ─── PUBLIC: Pricing Page ─────────────────────────────────
    public function pricingPage()
    {
        $services = SubscriptionService::with(['activePlans'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $mySubscriptions = [];
        if (Auth::check()) {
            $mySubscriptions = UserSubscription::with('plan.service')
                ->where('user_id', Auth::id())
                ->where('status', 'active')
                ->get()
                ->map(fn($s) => [
                    'id'          => $s->id,
                    'plan_id'     => $s->plan_id,
                    'service_id'  => $s->plan->service_id,
                    'status'      => $s->status,
                    'expires_at'  => $s->expires_at?->toDateString(),
                    'days_left'   => $s->daysLeft(),
                ]);
        }

        return inertia('Ecommerce/UpgradePlan', [
            'services'         => $services->map(fn($svc) => [
                'id'          => $svc->id,
                'name'        => $svc->service_name,
                'code'        => $svc->service_code,
                'description' => $svc->description,
                'icon'        => $svc->icon,
                'color'       => $svc->color,
                'category'    => $svc->category,
                'plans'       => $svc->activePlans->map(fn($p) => [
                    'id'            => $p->id,
                    'name'          => $p->plan_name,
                    'price'         => $p->price,
                    'price_yearly'  => $p->price_yearly,
                    'features'      => $p->features ?? [],
                    'is_popular'    => $p->is_popular,
                    'billing_cycle' => $p->billing_cycle,
                    'max_users'     => $p->max_users,
                    'storage_mb'    => $p->storage_mb,
                ])
            ]),
            'mySubscriptions' => $mySubscriptions,
        ]);
    }

    // ─── USER: Subscribe to a plan ────────────────────────────
    public function subscribe(Request $request)
    {
        $request->validate([
            'plan_id'        => 'required|exists:subscription_plans,id',
            'billing_cycle'  => 'required|in:monthly,yearly,lifetime',
            'payment_method' => 'nullable|string',
        ]);

        $plan = SubscriptionPlan::with('service')->findOrFail($request->plan_id);

        $price = $request->billing_cycle === 'yearly' ? ($plan->price_yearly ?? $plan->price * 12) : $plan->price;

        $startsAt = now();
        $expiresAt = match($request->billing_cycle) {
            'monthly'  => $startsAt->copy()->addMonth(),
            'yearly'   => $startsAt->copy()->addYear(),
            'lifetime' => null,
        };

        // Cancel existing active subscription for same service
        UserSubscription::whereHas('plan', fn($q) => $q->where('service_id', $plan->service_id))
            ->where('user_id', Auth::id())
            ->where('status', 'active')
            ->update(['status' => 'cancelled']);

        $sub = UserSubscription::create([
            'user_id'        => Auth::id(),
            'plan_id'        => $plan->id,
            'license_key'    => strtoupper(Str::random(4) . '-' . Str::random(4) . '-' . Str::random(4)),
            'starts_at'      => $startsAt,
            'expires_at'     => $expiresAt,
            'status'         => 'active',
            'billing_cycle'  => $request->billing_cycle,
            'paid_amount'    => $price,
            'payment_method' => $request->payment_method ?? 'card',
        ]);

        SubscriptionHistory::create([
            'subscription_id' => $sub->id,
            'user_id'         => Auth::id(),
            'action'          => 'subscribed',
            'note'            => "Subscribed to {$plan->plan_name} ({$request->billing_cycle})",
            'amount'          => $price,
            'performed_by'    => 'user',
        ]);

        return redirect()->route('subscription.my')->with('success', 'Subscribed successfully!');
    }

    // ─── USER: My Subscriptions ───────────────────────────────
    public function mySubscriptions()
    {
        $subs = UserSubscription::with(['plan.service', 'history'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get()
            ->map(fn($s) => [
                'id'             => $s->id,
                'plan_name'      => $s->plan->plan_name,
                'service_name'   => $s->plan->service->service_name,
                'service_icon'   => $s->plan->service->icon,
                'service_color'  => $s->plan->service->color,
                'status'         => $s->status,
                'billing_cycle'  => $s->billing_cycle,
                'paid_amount'    => $s->paid_amount,
                'license_key'    => $s->license_key,
                'starts_at'      => $s->starts_at?->toDateString(),
                'expires_at'     => $s->expires_at?->toDateString(),
                'days_left'      => $s->daysLeft(),
                'auto_renew'     => $s->auto_renew,
                'history'        => $s->history->map(fn($h) => [
                    'action'       => $h->action,
                    'note'         => $h->note,
                    'amount'       => $h->amount,
                    'performed_by' => $h->performed_by,
                    'created_at'   => $h->created_at->format('d M Y H:i'),
                ]),
            ]);

        return inertia('Ecommerce/MySubscriptions', [
            'subscriptions' => $subs
        ]);
    }

    // ─── USER: Cancel subscription ────────────────────────────
    public function cancel(Request $request, $id)
    {
        $sub = UserSubscription::where('user_id', Auth::id())->findOrFail($id);
        $sub->update(['status' => 'cancelled', 'auto_renew' => false]);

        SubscriptionHistory::create([
            'subscription_id' => $sub->id,
            'user_id'         => Auth::id(),
            'action'          => 'cancelled',
            'note'            => 'Cancelled by user',
            'performed_by'    => 'user',
        ]);

        return back()->with('success', 'Subscription cancelled.');
    }
}
