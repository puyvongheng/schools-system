<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeOrder;
use App\Models\CafesPOS\CafeOrderItem;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafeTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index()
    {
        return Inertia::render('CafesPOS/Orders/Index', [
            'orders' => CafeOrder::with(['table', 'user', 'items.product'])->orderBy('created_at', 'desc')->paginate(20),
            'tables' => CafeTable::orderBy('table_number')->get(),
            'products' => CafeProduct::where('is_available', true)->get(),
        ]);
    }

    public function pos()
    {
        return Inertia::render('CafesPOS/Orders/POS', [
            'products' => CafeProduct::with(['category', 'tags'])
                ->where('is_available', true)
                ->orderBy('name')
                ->get(),
            'categories' => \App\Models\CafesPOS\CafeCategory::where('is_active', true)->orderBy('name')->get(),
            'tables' => CafeTable::with(['activeOrder.items.product'])->orderBy('table_number')->get(),
            'pendingOrders' => CafeOrder::with('table')->where('status', 'pending')->latest()->get(),
        ]);
    }

    public function show(CafeOrder $order)
    {
        $order->load(['table', 'user', 'items.product.category', 'items.product.ingredients.ingredient', 'payments']);
        return Inertia::render('CafesPOS/Orders/Show', [
            'order' => $order,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'nullable|exists:cafes_pos_orders,id',
            'table_id' => 'nullable|exists:cafes_pos_tables,id',
            'order_type' => 'required|in:dine_in,take_away,delivery,online',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:cafes_pos_products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.status' => 'nullable|string',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,aba,wing,card',
            'amount_paid' => 'nullable|numeric|min:0',
        ]);

        return DB::transaction(function () use ($validated) {
            if (isset($validated['order_id'])) {
                $order = CafeOrder::findOrFail($validated['order_id']);
                // Clear existing items for re-sync OR append? 
                // Conventionally POS 'Updates' usually replace the list or add to it.
                // We'll clear and re-add for simplicity in full cart sync.
                foreach ($order->items as $item) {
                    if ($item->product->stock) {
                        $item->product->stock->increment('qty', $item->qty);
                    }
                }
                $order->items()->delete();
                $order->update([
                    'table_id' => $validated['table_id'] ?? $order->table_id,
                    'status' => isset($validated['payment_method']) ? 'paid' : $order->status,
                    'discount' => $validated['discount'] ?? $order->discount,
                ]);
            } else {
                $order = CafeOrder::create([
                    'table_id' => $validated['table_id'] ?? null,
                    'user_id' => Auth::id(),
                    'order_type' => $validated['order_type'],
                    'status' => isset($validated['payment_method']) ? 'paid' : 'pending',
                    'discount' => $validated['discount'] ?? 0,
                    'subtotal' => 0,
                    'total' => 0,
                ]);
            }

            $subtotal = 0;
            foreach ($validated['items'] as $itemData) {
                $product = CafeProduct::findOrFail($itemData['product_id']);
                $lineSubtotal = $product->price * $itemData['qty'];
                $subtotal += $lineSubtotal;

                $order->items()->create([
                    'product_id' => $product->id,
                    'qty' => $itemData['qty'],
                    'price' => $product->price,
                    'subtotal' => $lineSubtotal,
                    'status' => $itemData['status'] ?? 'pending',
                ]);

                // Stock Deduction Logic
                if (!isset($validated['order_id'])) {
                    // Check if product has a recipe (ingredients)
                    if ($product->ingredients()->count() > 0) {
                        foreach ($product->ingredients as $recipeItem) {
                            $ingredientProduct = $recipeItem->ingredient;
                            if ($ingredientProduct && $ingredientProduct->stock) {
                                // Deduct ingredient stock: amount * order quantity
                                $ingredientProduct->stock->decrement('qty', $recipeItem->amount * $itemData['qty']);
                            }
                        }
                    } else {
                        // Regular product (no recipe), deduct own stock
                        if ($product->stock) {
                            $product->stock->decrement('qty', $itemData['qty']);
                        }
                    }
                }
            }

            $total = $subtotal - ($validated['discount'] ?? 0);
            $order->update([
                'subtotal' => $subtotal,
                'total' => max(0, $total)
            ]);

            if ($validated['order_type'] === 'dine_in' && $validated['table_id']) {
                $tableStatus = isset($validated['payment_method']) ? 'available' : 'occupied';
                CafeTable::where('id', $validated['table_id'])->update(['status' => $tableStatus]);
            }

            if (isset($validated['payment_method'])) {
                $order->payments()->create([
                    'method' => $validated['payment_method'],
                    'amount' => $validated['amount_paid'] ?? $total,
                    'paid_at' => now(),
                ]);
            }

            return redirect()->back()->with('success', 'Order #' . $order->id . ' created.');
        });
    }

    public function updateStatus(Request $request, CafeOrder $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,preparing,served,paid,cancelled',
        ]);

        $order->update($validated);

        if ($validated['status'] === 'paid' || $validated['status'] === 'cancelled') {
            if ($order->table_id) {
                CafeTable::where('id', $order->table_id)->update(['status' => 'available']);
            }
        }

        return redirect()->back()->with('success', 'Order status updated.');
    }

    public function destroy(CafeOrder $order)
    {
        if ($order->table_id) {
            CafeTable::where('id', $order->table_id)->update(['status' => 'available']);
        }
        $order->delete();
        return redirect()->back()->with('success', 'Order deleted.');
    }
    public function updateItemStatus(Request $request, $itemId)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,preparing,ready,served',
        ]);

        $item = CafeOrderItem::findOrFail($itemId);
        $item->update(['status' => $validated['status']]);

        return back()->with('success', 'Item status updated');
    }
}
