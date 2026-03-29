<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Wishlists\Wishlist;
use App\Models\Ecommerce\Wishlists\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserPreferenceController extends Controller
{
    /**
     * Add product to wishlist
     */
    public function addWishlist(Request $request)
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
            ]);

            Wishlist::firstOrCreate([
                'user_id' => Auth::id(),
                'product_id' => $request->product_id,
            ]);

            return response()->json(['message' => 'Added to wishlist successfully']);
        } catch (\Exception $e) {

            Log::error("Wishlist Add Error", [
                'user_id' => Auth::id(),
                'product_id' => $request->product_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Server error, please try again later'], 500);
        }
    }


    /**
     * Remove from wishlist
     */
    public function removeWishlist(Request $request)
    {
        Wishlist::where('user_id', Auth::id())
            ->where('product_id', $request->product_id)
            ->delete();

        return response()->json(['message' => 'Removed from wishlist']);
    }

    /**
     * Get all wishlist items for user
     */
    public function wishlist()
    {
        $items = Wishlist::with('product')
            ->where('user_id', Auth::id())
            ->get();

        return response()->json($items);
    }

    /**
     * Add product to favorites
     */
    public function addFavorite(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        Favorite::firstOrCreate([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
        ]);

        return response()->json(['message' => 'Added to favorites successfully']);
    }

    /**
     * Remove from favorites
     */
    public function removeFavorite(Request $request)
    {
        Favorite::where('user_id', Auth::id())
            ->where('product_id', $request->product_id)
            ->delete();

        return response()->json(['message' => 'Removed from favorites']);
    }

    /**
     * Get all favorites
     */
    public function favorites()
    {
        $items = Favorite::with('product')
            ->where('user_id', Auth::id())
            ->get();

        return response()->json($items);
    }

    /**
     * Check if product is in wishlist or favorites
     */
    public function check(Request $request)
    {
        $productId = $request->product_id;

        $inWishlist = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->exists();

        $inFavorite = Favorite::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->exists();

        return response()->json([
            'wishlist' => $inWishlist,
            'favorite' => $inFavorite,
        ]);
    }
}
