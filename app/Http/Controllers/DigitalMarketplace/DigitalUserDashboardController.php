<?php

namespace App\Http\Controllers\DigitalMarketplace;

use App\Http\Controllers\Controller;
use App\Models\DigitalMarketplace\DigitalOrder;
use App\Models\DigitalMarketplace\DigitalSubscription;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DigitalUserDashboardController extends Controller
{
    public function orders()
    {
        $orders = DigitalOrder::with(['items.product'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return Inertia::render('DigitalMarketplace/MyOrders', [
            'orders' => $orders
        ]);
    }

    public function subscriptions()
    {
        $subscriptions = DigitalSubscription::where('user_id', auth()->id())
            ->latest()
            ->get();

        return Inertia::render('DigitalMarketplace/Subscriptions', [
            'subscriptions' => $subscriptions
        ]);
    }
}
