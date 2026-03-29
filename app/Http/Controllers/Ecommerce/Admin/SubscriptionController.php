<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Subscriptions\SubscriptionService;
use App\Models\Ecommerce\Subscriptions\UserSubscription;
use App\Models\Ecommerce\Subscriptions\SubscriptionHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SubscriptionController extends Controller
{
    // ─── ADMIN: All subscriptions ─────────────────────────────
    public function index(Request $request)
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
    public function show($id)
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
    public function update(Request $request, $id)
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
