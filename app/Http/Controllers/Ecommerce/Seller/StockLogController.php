<?php

namespace App\Http\Controllers\Ecommerce\Seller;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\StockLog;
use App\Models\Ecommerce\Shop;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class StockLogController extends Controller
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
            if ($myShops->count() === 1) {
                $shopId = $myShops->first()->id;
                session(['active_shop_id' => $shopId]);
            } else {
                return Inertia::render('Ecommerce/Admin/StockLog/Index', [
                    'error' => 'No active shop selected.',
                    'myShops' => $myShops
                ]);
            }
        }

        $query = StockLog::with(['variant.product', 'user'])
            ->whereHas('variant.product', function ($q) use ($shopId) {
                $q->where('shop_id', $shopId);
            });

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('variant.product', function ($pq) use ($search) {
                    $pq->where('name', 'LIKE', "%$search%");
                })
                ->orWhere('reason', 'LIKE', "%$search%");
            });
        }

        if ($request->product_id) {
            $query->whereHas('variant', function ($q) use ($request) {
                $q->where('product_id', $request->product_id);
            });
        }

        $logs = $query->latest()->paginate(20);

        return Inertia::render('Ecommerce/Admin/StockLog/Index', [
            'logs' => $logs,
            'shop_id' => $shopId,
            'filters' => $request->only(['search', 'product_id'])
        ]);
    }
}
