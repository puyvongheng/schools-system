<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Subscriptions\SubscriptionService;
use App\Models\Ecommerce\Subscriptions\SubscriptionPlan;
use App\Models\Ecommerce\Subscriptions\UserSubscription;
use App\Models\Ecommerce\Subscriptions\SubscriptionHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;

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

    // ─── ADMIN: All subscriptions ─────────────────────────────
    public function adminIndex(Request $request)
    {
        $query = UserSubscription::with(['user', 'plan.service'])
            ->when($request->search, fn($q) =>
                $q->whereHas('user', fn($u) => $u->where('email', 'like', "%{$request->search}%"))
            )
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->service_id, fn($q) =>
                $q->whereHas('plan', fn($p) => $p->where('service_id', $request->service_id))
            )
            ->latest();

        $subscriptions = $query->paginate(20)->through(fn($s) => [
            'id'            => $s->id,
            'user_email'    => $s->user->email,
            'user_name'     => $s->user->name,
            'plan_name'     => $s->plan->plan_name,
            'service_name'  => $s->plan->service->service_name,
            'service_icon'  => $s->plan->service->icon,
            'status'        => $s->status,
            'billing_cycle' => $s->billing_cycle,
            'paid_amount'   => $s->paid_amount,
            'license_key'   => $s->license_key,
            'starts_at'     => $s->starts_at?->format('d M Y'),
            'expires_at'    => $s->expires_at?->format('d M Y'),
            'days_left'     => $s->daysLeft(),
        ]);

        $stats = [
            'total'    => UserSubscription::count(),
            'active'   => UserSubscription::where('status', 'active')->count(),
            'expired'  => UserSubscription::where('status', 'expired')->count(),
            'revenue'  => UserSubscription::where('status', 'active')->sum('paid_amount'),
        ];

        $services = SubscriptionService::select('id', 'service_name')->get();

        return inertia('Ecommerce/Admin/Subscriptions/Index', [
            'subscriptions' => $subscriptions,
            'stats'         => $stats,
            'services'      => $services,
            'filters'       => $request->only(['search', 'status', 'service_id']),
        ]);
    }

    // ─── ADMIN: Detail + History of one subscription ──────────
    public function adminShow($id)
    {
        $sub = UserSubscription::with(['user', 'plan.service', 'history.user'])->findOrFail($id);

        return inertia('Ecommerce/Admin/Subscriptions/Show', [
            'subscription' => [
                'id'             => $sub->id,
                'user_email'     => $sub->user->email,
                'user_name'      => $sub->user->name,
                'plan_name'      => $sub->plan->plan_name,
                'service_name'   => $sub->plan->service->service_name,
                'service_icon'   => $sub->plan->service->icon,
                'service_color'  => $sub->plan->service->color,
                'status'         => $sub->status,
                'billing_cycle'  => $sub->billing_cycle,
                'paid_amount'    => $sub->paid_amount,
                'license_key'    => $sub->license_key,
                'starts_at'      => $sub->starts_at?->format('d M Y'),
                'expires_at'     => $sub->expires_at?->format('d M Y'),
                'days_left'      => $sub->daysLeft(),
                'auto_renew'     => $sub->auto_renew,
                'features'       => $sub->plan->features ?? [],
                'history'        => $sub->history->map(fn($h) => [
                    'action'       => $h->action,
                    'note'         => $h->note,
                    'amount'       => $h->amount,
                    'performed_by' => $h->performed_by,
                    'by_name'      => $h->user?->name ?? 'System',
                    'created_at'   => $h->created_at->format('d M Y H:i'),
                ]),
            ]
        ]);
    }

    // ─── ADMIN: Update subscription status ────────────────────
    public function adminUpdate(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:active,expired,cancelled,suspended']);
        $sub = UserSubscription::findOrFail($id);
        $old = $sub->status;
        $sub->update(['status' => $request->status]);

        SubscriptionHistory::create([
            'subscription_id' => $sub->id,
            'user_id'         => $sub->user_id,
            'action'          => 'status_changed',
            'note'            => "Status changed from {$old} to {$request->status}",
            'performed_by'    => 'admin',
        ]);

        return back()->with('success', 'Status updated.');
    }
}
