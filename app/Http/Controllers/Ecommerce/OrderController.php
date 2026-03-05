<?php

namespace App\Http\Controllers\Ecommerce;


use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Order;
use App\Models\Ecommerce\OrderStatus;
use App\Models\Ecommerce\ShippingStatus;
use Illuminate\Http\Request;

use Inertia\Inertia;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Ecommerce\Shop;


class OrderController extends Controller
{

    public function index(Request $request)
    {
        $user = Auth::user();
        $shopId = session('active_shop_id');

        // Check user's available shops
        $myShops = Shop::where('user_id', $user->id)
            ->orWhereHas('employees', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->get();

        if (!$shopId) {
            // If they only have one shop, auto-select it
            if ($myShops->count() === 1) {
                $shopId = $myShops->first()->id;
                session(['active_shop_id' => $shopId]);
            } else {
                return Inertia::render('Ecommerce/Order/Index', [
                    'error' => 'No active shop selected.',
                    'myShops' => $myShops
                ]);
            }
        }

        $query = Order::with([
            'user.userInformation',
            'shippingAddress',
            'orderStatus',
            'items.productVariant.product'
        ])
            ->latest()
            ->whereHas('items.productVariant.product', function ($q) use ($shopId) {
                $q->where('shop_id', $shopId);
            });

        // -------------------
        // FILTERS
        // -------------------
        if ($request->status) {
            $query->where('order_status_id', $request->status);
        }

        if ($request->search) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%$search%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%$search%"))
                    ->orWhereHas('shippingAddress', fn($a) => $a->where('phone', 'LIKE', "%$search%"));
            });
        }

        // -------------------
        // LOOKUP DATA
        // -------------------
        $orderStatuses = OrderStatus::orderBy('order')->get(['id', 'key', 'label', 'color', 'icon']);
        $shippingStatuses = ShippingStatus::orderBy('sort_order')->get(['id', 'code', 'label', 'color', 'icon']);

        // -------------------
        // PAGINATION + CLEAN JSON
        // -------------------
        $orders = $query->paginate(20)->through(function ($order) {

            return [
                'id' => $order->id,

                // Buyer Info
                'customer_name' => $order->user?->name,
                'customer_phone' => $order->shippingAddress?->phone,

                // Order Status
                'status' => $order->orderStatus?->label,
                'status_color' => $order->orderStatus?->color,

                // Totals
                'subtotal' => $order->subtotal,
                'shipping_fee' => $order->shipping_fee,
                'grand_total' => $order->grand_total,

                // Created Date
                'created_at' => $order->created_at->format('Y-m-d H:i'),
            ];
        });

        return Inertia::render('Ecommerce/Order/Index', [
            'orders' => $orders,

            'filters' => [
                'status' => $request->status,
                'search' => $request->search,
            ],

            'order_statuses' => $orderStatuses,
            'shipping_statuses' => $shippingStatuses,
            'shop_id' => $shopId,
        ]);
    }



    public function createOrder(Request $request)
    {
        try {
            $user = Auth::user();

            // -----------------------------------
            // 🟩 FIX: Convert items (string → array)
            // -----------------------------------
            if (is_string($request->items)) {
                $decoded = json_decode($request->items, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $request->merge(['items' => $decoded]);
                } else {
                    Log::error("JSON decode failed for items", [
                        "raw_items" => $request->items
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid items format.'
                    ], 400);
                }
            }

            // -----------------------------------
            // 🟩 VALIDATION
            // -----------------------------------
            $validated = $request->validate([
                'items' => 'required|array|min:1',
                'items.*.variant_id' => 'required|exists:product_variants,id',
                'items.*.qty' => 'required|integer|min:1',
                'payment_method_id' => 'nullable|integer'
            ]);

            // -----------------------------------
            // 🟩 CALCULATE TOTAL
            // -----------------------------------
            $subtotal = 0;

            foreach ($validated['items'] as $item) {
                $variant = \App\Models\Ecommerce\Products\ProductVariant::find($item['variant_id']);

                // Unexpected error handling
                if (!$variant) {
                    Log::error("Variant not found during createOrder", [
                        "variant_id" => $item['variant_id'],
                        "user_id" => $user->id
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Variant not found.'
                    ], 404);
                }

                $subtotal += $variant->price * $item['qty'];
            }

            $shippingFee = 0;
            $grandTotal = $subtotal + $shippingFee;

            // -----------------------------------
            // 🟩 CREATE ORDER
            // -----------------------------------
            $order = Order::create([
                'user_id'           => $user->id,
                'order_status_id'   => 1, // pending
                'subtotal'          => $subtotal,
                'shipping_fee'      => $shippingFee,
                'grand_total'       => $grandTotal,
                'total'             => $grandTotal,
                'payment_method_id' => $request->payment_method_id ?? 1,
            ]);

            // -----------------------------------
            // 🟩 CREATE ORDER ITEMS
            // -----------------------------------
            foreach ($validated['items'] as $item) {
                $variant = \App\Models\Ecommerce\Products\ProductVariant::find($item['variant_id']);

                $order->items()->create([
                    'product_variant_id' => $item['variant_id'],
                    'quantity'           => $item['qty'],
                    'price'              => $variant->price,
                ]);
            }

            Log::info("Order created successfully", [
                "order_id" => $order->id,
                "user_id" => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'order_id' => $order->id,
            ]);
        } catch (\Throwable $e) {

            // -----------------------------------
            // 🟥 WRITE ERROR LOG
            // -----------------------------------
            Log::error("createOrder error", [
                "message" => $e->getMessage(),
                "file"    => $e->getFile(),
                "line"    => $e->getLine(),
                "request" => $request->all()
            ]);

            return response()->json([
                "success" => false,
                "message" => "Server error creating order. Check logs."
            ], 500);
        }
    }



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



    // -------------------------
    // 🟩 2. ORDER DETAILS PAGE
    // -------------------------
    public function show($id)
    {
        $order = Order::with([
            'user',
            'user.defaultShippingAddress',   // <--- ADD THIS

            'shippingAddress',
            'orderStatus',

            // Items
            'items.productVariant',
            'items.productVariant.product',
            'items.productVariant.images',

            'shipments',
            'shipments.shippingMethod',
            'shipments.shippingStatus',
            'shipments.logs',
            'shipments.logs.shippingStatus',

            // ⭐ Add Payment Relations
            'payment',
            'payment.paymentMethod',
            // 'payment.transactions',
        ])->findOrFail($id);




        // ⭐ Group items by product
        $groupedItems = $order->items
            ->groupBy(fn($item) => $item->productVariant->product->id)
            ->map(function ($items) {
                $product = $items->first()->productVariant->product;

                return [
                    'product' => $product,
                    'image'   => $product->image,
                    'variants' => $items->map(function ($item) {
                        return [
                            'variant_name' => $item->productVariant->variant_name,
                            'image' => $item->productVariant->images->first()->image_path ?? null,
                            'qty' => $item->quantity,
                            'price' => $item->price,
                            'total' => $item->price * $item->quantity,
                        ];
                    }),
                    'product_total' => $items->sum(fn($i) => $i->quantity * $i->price)
                ];
            })
            ->values();


        // ⭐ Load all ORDER statuses
        $statuses = \App\Models\Ecommerce\OrderStatus::orderBy('order')->get();

        // ⭐ Load all SHIPPING statuses
        $shippingStatuses = \App\Models\Ecommerce\ShippingStatus::orderBy('sort_order')->get();


        return Inertia::render('Ecommerce/Order/Show', [
            'order' => $order,
            'groupedItems' => $groupedItems,

            'statuses' => $statuses,              // ORDER STATUS
            'shippingStatuses' => $shippingStatuses, // SHIPPING STATUS

        ]);
    }




    public function invoicePdf($id)
    {
        $order = Order::with([
            'user',
            'user.defaultShippingAddress',
            'shippingAddress',
            'orderStatus',
            'items.productVariant',
            'items.productVariant.product',
            'items.productVariant.images',
            'shipments',
            'shipments.shippingMethod',
            'shipments.logs.shippingStatus',
        ])->findOrFail($id);

        // Group items (same as show())
        $groupedItems = $order->items
            ->groupBy(fn($item) => $item->productVariant->product->id)
            ->map(function ($items) {
                $product = $items->first()->productVariant->product;

                return [
                    'product' => $product,
                    'image' => $product->image,
                    'variants' => $items->map(function ($item) {
                        return [
                            'variant_name' => $item->productVariant->variant_name,
                            'image' => $item->productVariant->images->first()->image_path ?? null,
                            'qty' => $item->quantity,
                            'price' => $item->price,
                            'total' => $item->price * $item->quantity,
                        ];
                    }),
                    'product_total' => $items->sum(fn($i) => $i->quantity * $i->price)
                ];
            })
            ->values();

        // Load Blade View
        $html = view('invoice.order-pdf', [
            'order' => $order,
            'groupedItems' => $groupedItems
        ])->render();

        // mPDF Config
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 5,
            'margin_bottom' => 5,
            'margin_left' => 5,
            'margin_right' => 5,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                "battambang" => ["R" => "KhmerOSbattambang.ttf", "useOTL" => 0xFF],
                "muol" => ["R" => "KHMMOOL.TTF", "useOTL" => 0xFF],
            ],
            'default_font' => 'battambang'
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output("invoice-order-{$order->id}.pdf", "I"); // inline view
    }

    // -------------------------
    // 🟧 3. UPDATE ORDER STATUS (Admin)
    // -------------------------
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status_id' => 'required|exists:order_statuses,id'
        ]);

        $order = Order::findOrFail($id);
        $order->order_status_id = $request->status_id;
        $order->save();

        return response()->json([
            'message' => 'Order status updated successfully'
        ]);
    }
}
