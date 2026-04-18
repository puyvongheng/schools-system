<?php
namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Orders\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Create a new order (Customer)
     */
    public function createOrder(Request $request)
    {
        try {
            $user = Auth::user();

            if (is_string($request->items)) {
                $decoded = json_decode($request->items, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $request->merge(['items' => $decoded]);
                } else {
                    Log::error("JSON decode failed for items", ["raw_items" => $request->items]);
                    return response()->json(['success' => false, 'message' => 'Invalid items format.'], 400);
                }
            }

            $validated = $request->validate([
                'items' => 'required|array|min:1',
                'items.*.variant_id' => 'required|exists:product_variants,id',
                'items.*.qty' => 'required|integer|min:1',
                'payment_method_id' => 'nullable|integer'
            ]);

            // 1. Group items by shop_id
            $shopGroups = [];
            foreach ($validated['items'] as $item) {
                $variant = \App\Models\Ecommerce\Products\ProductVariant::with('product')->find($item['variant_id']);
                if (!$variant) continue;
                $shopId = $variant->product->shop_id;
                if (!isset($shopGroups[$shopId])) $shopGroups[$shopId] = [];
                $shopGroups[$shopId][] = [
                    'item' => $item,
                    'variant' => $variant
                ];
            }

            $createdOrders = [];
            
            // 2. Create one order per shop
            foreach ($shopGroups as $shopId => $groupItems) {
                $subtotal = 0;
                foreach ($groupItems as $g) {
                    $subtotal += $g['variant']->price * $g['item']['qty'];
                }

                $shippingFee = 0;
                $grandTotal = $subtotal + $shippingFee;

                $order = Order::create([
                    'user_id'           => $user->id,
                    'shop_id'           => $shopId,
                    'order_status_id'   => 1, // pending
                    'subtotal'          => $subtotal,
                    'shipping_fee'      => $shippingFee,
                    'grand_total'       => $grandTotal,
                    'total'             => $grandTotal,
                    'payment_method_id' => $request->payment_method_id ?? 1,
                    'remarks'           => $request->remarks,
                    'payment_flow'      => $request->payment_flow ?? 'on-delivery',
                ]);

                foreach ($groupItems as $g) {
                    $order->items()->create([
                        'product_id'         => $g['variant']->product_id,
                        'product_variant_id' => $g['item']['variant_id'],
                        'quantity'           => $g['item']['qty'],
                        'price'              => $g['variant']->price,
                    ]);
                }
                
                $createdOrders[] = $order->id;
            }

            Log::info("Order(s) created successfully", ["order_ids" => $createdOrders, "user_id" => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'order_id' => $createdOrders[0] ?? null,
                'order_ids' => $createdOrders
            ]);
        } catch (\Throwable $e) {
            Log::error("createOrder error", [
                "message" => $e->getMessage(),
                "file"    => $e->getFile(),
                "line"    => $e->getLine(),
                "request" => $request->all()
            ]);
            return response()->json(["success" => false, "message" => "Server error creating order. Check logs."], 500);
        }
    }

    /**
     * List current user's orders (Customer)
     */
    public function userOrders(Request $request)
    {
        $user = Auth::user();
        $orders = Order::with([
            'orderStatus',
            'shippingAddress',
            'items.productVariant.product',
            'items.productVariant.images',
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'status' => $order->orderStatus->label ?? null,
                    'status_color' => $order->orderStatus->color ?? null,
                    'subtotal' => $order->subtotal,
                    'shipping_fee' => $order->shipping_fee,
                    'grand_total' => $order->grand_total,
                    'created_at' => $order->created_at->format('Y-m-d H:i'),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'qty' => $item->quantity,
                            'price' => $item->price,
                            'total' => $item->price * $item->quantity,
                            'variant' => $item->productVariant->variant_name,
                            'product' => $item->productVariant->product->name,
                            'image' => $item->productVariant->images->first()->image_path
                                ?? $item->productVariant->product->image,
                        ];
                    }),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Show detail of a user's own order (Customer)
     */
    public function userOrderDetail($id)
    {
        $user = Auth::user();
        $order = Order::with([
            'orderStatus',
            'shippingAddress',
            'items.productVariant.product',
            'items.productVariant.images',
            'shipments.shippingMethod',
            'shipments.shippingStatus',
            'shipments.logs.shippingStatus',
            'payment.paymentMethod'
        ])
        ->where('user_id', $user->id)
        ->findOrFail($id);

        return Inertia::render('Ecommerce/User/Orders/Show', [
            'order' => $order
        ]);
    }
}
