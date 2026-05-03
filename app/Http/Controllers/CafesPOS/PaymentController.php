<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeOrder;
use App\Models\CafesPOS\CafePayment;
use App\Models\CafesPOS\CafeTable;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function index()
    {
        return Inertia::render('CafesPOS/Payments/Index', [
            'payments' => CafePayment::with(['order.table', 'order.user'])
                ->orderBy('paid_at', 'desc')
                ->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:cafes_pos_orders,id',
            'method' => 'required|in:cash,aba,wing,card',
            'amount' => 'required|numeric|min:0',
        ]);

        $order = CafeOrder::findOrFail($validated['order_id']);

        CafePayment::create([
            'order_id' => $order->id,
            'method' => $validated['method'],
            'amount' => $validated['amount'],
            'paid_at' => now(),
        ]);

        $order->update(['status' => 'paid']);

        if ($order->table_id) {
            CafeTable::where('id', $order->table_id)->update(['status' => 'available']);
        }

        return redirect()->back()->with('success', 'Payment recorded.');
    }
}
