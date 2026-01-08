<?php

namespace App\Http\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Ecommerce\Shop;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;


use Illuminate\Support\Facades\Storage; // ✅ Add this line

class ShopController extends Controller
{





    public function show($id)
    {
        $shop = Shop::with('brand')->findOrFail($id);

        $products = Product::with('category')
            ->where('shop_id', $shop->id)
            ->get();

        return response()->json([
            'shop' =>  $shop,
            'products' => $products,
        ]);
    }

    public function showBySlug($slug)
    {
        $shop = Shop::with('brand')
            ->where('slug', $slug)
            ->firstOrFail();

        $products = Product::with('category')
            ->where('shop_id', $shop->id)
            ->get();

        return Inertia::render('Ecommerce/Shops/ViewShop', [
            'shop' => $shop,
            'products' => $products,
        ]);
    }


    /**
     * 🔹 Get all shops owned by the current user.
     */
    public function myShops()
    {
        $user = Auth::user();

        // យក shop ដែល user ជាម្ចាស់ ឬជា employee
        $shops = Shop::where('user_id', $user->id)
            ->orWhereHas('employees', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->get();

        // 🟢 ទាញ shop_id ដែលកំពុងសកម្មពី session
        $activeShopId = session('active_shop_id');

        // 🟢 បន្ថែម flag is_active ទៅក្នុង shop list
        $shops->transform(function ($shop) use ($activeShopId) {
            $shop->is_active = $shop->id == $activeShopId;
            return $shop;
        });

        return response()->json([
            'active_shop_id' => $activeShopId,
            'shops' => $shops,
        ]);
    }

    /**
     * 🔹 Create new shop (if user doesn’t have one or chooses to create).
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:shops,name',
        ]);

        $user = Auth::user();

        $shop = Shop::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'user_id' => $user->id,
            'is_verified' => false,
        ]);

        // បន្ថែមជា employee ជា owner
        $shop->employees()->create([
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        // កំណត់ជា shop សកម្ម
        session(['active_shop_id' => $shop->id]);

        return response()->json([
            'message' => 'Shop created successfully!',
            'shop' => $shop,
        ]);
    }




    public function update(Request $request, $id)
    {
        try {
            $user = Auth::user();

            // 🟦 Check shop exists — if not, create new
            $shop = Shop::find($id);
            $isNewShop = false;

            if (!$shop) {
                $shop = new Shop();
                $shop->user_id = $user->id;
                $isNewShop = true; // flag for message
            } else {
                // ✅ Check ownership or employee access
                $hasAccess =
                    $shop->user_id === $user->id ||
                    $shop->employees()->where('user_id', $user->id)->exists();

                if (!$hasAccess) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
            }

            // 🟩 Validate input
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'status' => 'in:active,inactive',
                'logo' => 'nullable|image|max:5120',
                'banner' => 'nullable|image|max:4096',
            ]);

            // 🖼 Logo upload
            if ($request->hasFile('logo')) {
                if (!$isNewShop && $shop->logo && Storage::exists('public/' . $shop->logo)) {
                    Storage::delete('public/' . $shop->logo);
                }
                $shop->logo = $request->file('logo')->store('shops/logos', 'public');
            }

            // 🖼 Banner upload
            if ($request->hasFile('banner')) {
                if (!$isNewShop && $shop->banner && Storage::exists('public/' . $shop->banner)) {
                    Storage::delete('public/' . $shop->banner);
                }
                $shop->banner = $request->file('banner')->store('shops/banners', 'public');
            }

            // 📝 Fill fields
            if ($request->filled('name')) {
                $shop->name = $request->name;
                $shop->slug = Str::slug($request->name);
            }

            $shop->description = $request->description ?? $shop->description;
            $shop->status = $request->status ?? ($shop->status ?? 'active');

            $shop->save();

            return response()->json([
                'message' => $isNewShop ? 'Shop created successfully!' : 'Shop updated successfully!',
                'shop' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'logo' => $shop->logo ? asset('storage/' . $shop->logo) : null,
                    'banner' => $shop->banner ? asset('storage/' . $shop->banner) : null,
                    'description' => $shop->description,
                    'status' => $shop->status,
                ],
            ]);
        } catch (\Exception $e) {

            Log::error('Shop update/create failed', [
                'shop_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error'   => 'Operation failed.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    /**
     * 🔹 Switch current active shop (like Facebook Page switch).
     */
    public function switchShop(Request $request)
    {
        try {
            $request->validate([
                'shop_id' => 'required|exists:shops,id',
            ]);

            $user = auth()->user();
            $shopId = $request->shop_id;

            // ✅ ត្រួតពិនិត្យទាំងជា owner និងជា employee
            $hasAccess =
                $user->shops()->where('id', $shopId)->exists() ||
                \App\Models\Ecommerce\Employee::where('user_id', $user->id)
                ->where('shop_id', $shopId)
                ->exists();

            if (!$hasAccess) {
                // 🧾 Log unauthorized attempt
                \Log::warning('Unauthorized shop switch attempt', [
                    'user_id' => $user->id,
                    'shop_id' => $shopId,
                    'user_email' => $user->email ?? 'unknown',
                    'time' => now()->toDateTimeString(),
                ]);

                return response()->json(['error' => 'Unauthorized'], 403);
            }

            session(['active_shop_id' => $shopId]);

            // 🧾 Log successful switch
            \Log::info('Shop switched successfully', [
                'user_id' => $user->id,
                'shop_id' => $shopId,
                'ip' => request()->ip(),
            ]);

            return response()->json([
                'message' => 'Switched shop successfully',
                'active_shop_id' => $shopId,
            ]);
        } catch (\Exception $e) {
            // ❌ Log all unexpected errors to storage/logs/laravel.log
            \Log::error('SwitchShop Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Server error occurred while switching shop.',
            ], 500);
        }
    }

}
