<?php
namespace App\Http\Controllers\Ecommerce\Seller;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Orders\Order;
use App\Models\Ecommerce\Orders\OrderStatus;
use App\Models\Ecommerce\Orders\ShippingStatus;
use App\Models\Ecommerce\Shop;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Mpdf\Mpdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * List orders for the seller's shop
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $shopId = session('active_shop_id');

        $myShops = Shop::where('user_id', $user->id)
            ->orWhereHas('employees', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->get();

        if (!$shopId) {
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

        $orderStatuses = OrderStatus::orderBy('order')->get(['id', 'key', 'label', 'color', 'icon']);
        $shippingStatuses = ShippingStatus::orderBy('sort_order')->get(['id', 'code', 'label', 'color', 'icon']);

        $orders = $query->paginate(20)->through(function ($order) {
            return [
                'id' => $order->id,
                'customer_name' => $order->user?->name,
                'customer_phone' => $order->shippingAddress?->phone,
                'status' => $order->orderStatus?->label,
                'status_color' => $order->orderStatus?->color,
                'subtotal' => $order->subtotal,
                'shipping_fee' => $order->shipping_fee,
                'grand_total' => $order->grand_total,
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

    /**
     * Show order detail (Seller)
     */
    public function show($id)
    {
        $order = Order::with([
            'user',
            'user.defaultShippingAddress',
            'shippingAddress',
            'orderStatus',
            'items.productVariant.product',
            'items.productVariant.images',
            'shipments.shippingMethod',
            'shipments.shippingStatus',
            'shipments.logs.shippingStatus',
            'payment.paymentMethod',
        ])->findOrFail($id);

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

        $statuses = OrderStatus::orderBy('order')->get();
        $shippingStatuses = ShippingStatus::orderBy('sort_order')->get();

        return Inertia::render('Ecommerce/Order/Show', [
            'order' => $order,
            'groupedItems' => $groupedItems,
            'statuses' => $statuses,
            'shippingStatuses' => $shippingStatuses,
        ]);
    }

    /**
     * Generate Invoice PDF (Seller)
     */
    public function invoicePdf($id)
    {
        $order = Order::with([
            'user',
            'user.defaultShippingAddress',
            'shippingAddress',
            'orderStatus',
            'items.productVariant.product',
            'items.productVariant.images',
            'shipments.shippingMethod',
            'shipments.logs.shippingStatus',
        ])->findOrFail($id);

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

        $html = view('invoice.order-pdf', [
            'order' => $order,
            'groupedItems' => $groupedItems
        ])->render();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 5, 'margin_bottom' => 5, 'margin_left' => 5, 'margin_right' => 5,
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
        return $mpdf->Output("invoice-order-{$order->id}.pdf", "I");
    }

    /**
     * Update Order Status (Seller)
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status_id' => 'required|exists:order_statuses,id']);
        $order = Order::findOrFail($id);
        $order->order_status_id = $request->status_id;
        $order->save();

        return response()->json(['message' => 'Order status updated successfully']);
    }
}
