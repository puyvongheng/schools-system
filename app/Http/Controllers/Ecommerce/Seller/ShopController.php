<?php

namespace App\Http\Controllers\Ecommerce\Seller;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Products\Product;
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
        // Try finding by slug first
        $shop = Shop::where('slug', $slug)
            ->withCount('followers')
            ->first();

        // Fallback: If not found and slug is numeric, try finding by ID
        if (!$shop && is_numeric($slug)) {
            $shop = Shop::withCount('followers')->find($slug);
        }

        if (!$shop) {
            abort(404, 'Shop not found');
        }

        $products = Product::with('category')
            ->where('shop_id', $shop->id)
            ->get();

        return Inertia::render('Ecommerce/Shops/ViewShop', [
            'shop' => $shop,
            'products' => $products,
            'is_followed' => $shop->isFollowedBy(auth()->user()),
        ]);
    }

    public function toggleFollow(Request $request, $id)
    {
        if (!auth()->check()) {
            return response()->json(['error' => 'Login required'], 401);
        }

        $shop = Shop::findOrFail($id);
        $user = auth()->user();

        if ($shop->followers()->where('user_id', $user->id)->exists()) {
            $shop->followers()->detach($user->id);
            $followed = false;
        } else {
            $shop->followers()->attach($user->id);
            $followed = true;
        }

        return response()->json([
            'success' => true,
            'is_followed' => $followed,
            'follower_count' => $shop->followers()->count()
        ]);
    }


    /**
     * 🔹 Get all shops owned by the current user.
     */
    public function myShops()
    {
        $user = Auth::user();

        // 🟢 If Admin, they see ALL shops (System Controller logic)
        if ($user->hasRole('Admin')) {
            $shops = Shop::all();
        } else {
            // Standard user takes shops where they are owner or employee
            $shops = Shop::where('user_id', $user->id)
                ->orWhereHas('employees', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                })
                ->get();
        }

        $activeShopId = session('active_shop_id');

        $shops->transform(function ($shop) use ($activeShopId) {
            $shop->is_active = $shop->id == $activeShopId;
            // Add system store flag for UI
            $shop->is_system = $shop->isSystemStore();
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

        // 🟢 Determine owner (Admins can create System Stores with user_id = null)
        $ownerId = ($user->hasRole('Admin') && $request->system_store) ? null : $user->id;

        // 🛑 Enforce 1 User = 1 Shop (unless Admin or creating a System Store)
        if ($ownerId && !$user->hasRole('Admin') && $user->shop()->exists()) {
            return response()->json([
                'error' => 'Restriction: 1 User, 1 Shop.',
                'message' => 'You already have an existing shop.'
            ], 422);
        }

        $shop = Shop::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'user_id' => $ownerId,
            'status' => 'active',
            'shop_type' => 'standard'
        ]);

        // Add as employee with owner role
        $shop->employees()->create([
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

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
                // Admin can create a "System Store" by not assigning user_id or assigning it explicitly
                $shop->user_id = $request->system_store ? null : $user->id;
                $isNewShop = true;
            } else {
                // ✅ Check ownership or employee access OR is Admin
                $hasAccess =
                    $user->hasRole('Admin') ||
                    $shop->user_id === $user->id ||
                    $shop->employees()->where('user_id', $user->id)->exists();

                if (!$hasAccess) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
            }

            // 🟩 Validate input
            $request->validate([
                'name' => 'required|string|max:255',
                'slug' => 'nullable|string|max:255',
                'shop_type' => 'nullable|in:standard,mall',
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
                // Only auto-generate slug if not explicitly provided
                if (!$request->filled('slug')) {
                    $shop->slug = Str::slug($request->name);
                }
            }

            if ($request->filled('slug')) {
                $shop->slug = Str::slug($request->slug);
            }

            if ($request->filled('shop_type')) {
                $shop->shop_type = $request->shop_type;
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

            // ✅ Admin has access to EVERY shop (System Controller logic)
            $hasAccess =
                $user->hasRole('Admin') ||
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
