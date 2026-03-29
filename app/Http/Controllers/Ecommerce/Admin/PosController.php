<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Product;
use App\Models\Ecommerce\Products\Category;
use App\Models\Ecommerce\Orders\Order;
use App\Models\Ecommerce\Orders\OrderStatus;
use App\Models\Ecommerce\Shop;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $shopId = session('active_shop_id');
        
        // If no shop selected, try to auto-select or redirect
        if (!$shopId) {
            $user = Auth::user();
            $myShops = Shop::where('user_id', $user->id)
                ->orWhereHas('employees', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                })->get();

            if ($myShops->count() === 1) {
                $shopId = $myShops->first()->id;
                session(['active_shop_id' => $shopId]);
            } else {
                return redirect()->route('admin.products.index')->with('error', 'Please select a shop first.');
            }
        }

        $categories = Category::whereNull('parent_id')->with('childrenRecursive')->get();
        
        $products = Product::with(['variants.attributeValues', 'category'])
            ->where('shop_id', $shopId)
            ->latest()
            ->get();

        return Inertia::render('Ecommerce/Admin/Pos/Index', [
            'products' => $products,
            'categories' => $categories,
            'shop_id' => $shopId
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'subtotal' => 'required|numeric',
            'discount' => 'nullable|numeric',
            'tax' => 'nullable|numeric',
            'total' => 'required|numeric',
            'payment_method' => 'nullable|string',
            'received_amount' => 'nullable|numeric',
            'status_type' => 'required|string', // 'now' or 'later'
            'service_type' => 'nullable|string', // 'retail', 'restaurant', 'online'
            'table_number' => 'nullable|string',
            'tracking_number' => 'nullable|string',
        ]);

        // 0. Pre-check Stock Availability
        foreach ($request->items as $item) {
            $variant = \App\Models\Ecommerce\Products\ProductVariant::find($item['variant_id']);
            if (!$variant) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Product variant not found: ' . ($item['name'] ?? '#'.$item['variant_id'])
                ], 422);
            }
            if ($variant->stock < $item['qty']) {
                return response()->json([
                    'success' => false, 
                    'message' => "Insufficient stock for {$item['name']}. Requested: {$item['qty']}, Available: {$variant->stock}"
                ], 422);
            }
        }

        return DB::transaction(function () use ($request) {
            $user = Auth::user();
            $shopId = session('active_shop_id');
            
            // Map payment status based on type
            // Assuming: 1 = Pending/Unpaid, 2 = Completed
            $statusId = ($request->status_type === 'later') ? 1 : 2;

            // 1. Create Order
            $order = Order::create([
                'orderNumber' => 'POS-' . date('ymd') . strtoupper(Str::random(6)),
                'user_id' => $request->customer_id ?? null,
                'shop_id' => $shopId,
                'subtotal' => $request->subtotal,
                'discount' => $request->discount ?? 0,
                'shipping' => 0,
                'tax' => $request->tax ?? 0,
                'totalPrice' => $request->total,
                'total' => $request->total,
                'order_status_id' => $statusId,
                'service_type' => $request->service_type ?? 'retail',
                'table_number' => $request->table_number,
                'tracking_number' => $request->tracking_number,
            ]);

            // 2. Create Payment Record (Only for "Pay Now")
            if ($request->status_type === 'now') {
                $order->payments()->create([
                    'amount' => $request->total,
                    'status' => 'completed',
                    'payment_method_id' => $request->payment_method === 'Cash' ? 2 : 1, // 2: Cash, 1: Bakong/Transfer
                    'notes' => 'POS Sale - ' . ($request->payment_method ?? 'Cash'),
                ]);
            }

            // 3. Add Items & Deduct Stock & Ingredients
            foreach ($request->items as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['variant_id'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['qty'],
                    'discount' => 0,
                    'total' => $item['price'] * $item['qty'],
                ]);

                // Deduct stock from variant
                $variant = \App\Models\Ecommerce\Products\ProductVariant::with('ingredients')->find($item['variant_id']);
                if ($variant) {
                    $variant->decrement('stock', $item['qty']);
                    
                    // Track Ingredient Usage
                    foreach ($variant->ingredients as $ingredient) {
                        $usageQty = (float)($ingredient->pivot->quantity ?? 0) * $item['qty'];
                        if ($usageQty > 0) {
                            DB::table('ingredient_usage')->insert([
                                'ingredient_id' => $ingredient->id,
                                'product_id' => $item['product_id'],
                                'product_variant_id' => $item['variant_id'],
                                'quantity' => $usageQty,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            
                            // Check if column exists before decrementing
                            if (Schema::hasColumn('ingredients', 'stock_quantity')) {
                                DB::table('ingredients')
                                    ->where('id', $ingredient->id)
                                    ->decrement('stock_quantity', $usageQty);
                            } else {
                                // Default to a standard column if it exists, or skip
                                // Some migrations might use 'stock' or 'quantity'
                            }
                        }
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => $request->status_type === 'later' ? 'Order saved successfully' : 'Payment completed successfully',
                'order' => $order->load('items.productVariant.product', 'items.productVariant.attributeValues')
            ]);
        });
    }

    public function getOrders(Request $request)
    {
        $shopId = session('active_shop_id');
        $query = Order::with(['items.productVariant.product', 'orderStatus'])
            ->where('shop_id', $shopId);

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('orderNumber', 'LIKE', "%{$request->search}%")
                  ->orWhere('table_number', 'LIKE', "%{$request->search}%")
                  ->orWhere('tracking_number', 'LIKE', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('order_status_id', $request->status);
        }

        $orders = $query->latest()
            ->paginate(request('pageSize', 10));

        return response()->json($orders);
    }

    public function getStats()
    {
        $shopId = session('active_shop_id');
        $today = now()->startOfDay();

        $stats = [
            'total_sales' => (float) Order::where('shop_id', $shopId)
                ->whereIn('order_status_id', [2, 3, 5]) // Paid, Ready, Served
                ->where('created_at', '>=', $today)
                ->sum('total'),
            'pending_count' => Order::where('shop_id', $shopId)
                ->where('order_status_id', 1) // Pending
                ->where('created_at', '>=', $today)
                ->count(),
            'total_orders' => Order::where('shop_id', $shopId)
                ->whereIn('order_status_id', [1, 2, 3, 5])
                ->where('created_at', '>=', $today)
                ->count(),
        ];

        return response()->json($stats);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $request->validate([
            'status_id' => 'required|exists:order_statuses,id'
        ]);

        $order = Order::findOrFail($id);
        $order->order_status_id = $request->status_id;
        
        // If marking as paid, you might want to create a payment RECORD if it doesn't exist
        if ($request->status_id == 2 && $order->payments()->count() == 0) {
            $order->payments()->create([
                'amount' => $order->total,
                'status' => 'completed',
                'payment_method_id' => 2, // Cash by default
                'notes' => 'Settled via POS History',
            ]);
        }

        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Order status updated to ' . $order->orderStatus->label
        ]);
    }
}
