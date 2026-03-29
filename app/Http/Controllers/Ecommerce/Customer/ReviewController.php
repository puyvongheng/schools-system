<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Reviews\Review;
use App\Models\Ecommerce\Reviews\ReviewImage;
use App\Models\Ecommerce\Reviews\ReviewLike;
use App\Models\Ecommerce\Reviews\ReviewReply;
use App\Models\Ecommerce\Products\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    /**
     * Get reviews for a product
     */
    public function index($productId)
    {
        $reviews = Review::with(['user:id,name', 'images', 'replies.user:id,name', 'likes'])
            ->where('product_id', $productId)
            ->latest()
            ->get();

        return response()->json($reviews);
    }

    /**
     * Store a new review
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating'     => 'required|numeric|min:0|max:5',
            'comment'    => 'required|string',
            'images.*'   => 'nullable|image|max:2048',
        ]);

        return DB::transaction(function () use ($request) {
            $review = Review::create([
                'user_id'    => Auth::id(),
                'product_id' => $request->product_id,
                'rating'     => $request->rating,
                'comment'    => $request->comment,
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('reviews', 'public');
                    ReviewImage::create([
                        'review_id'  => $review->id,
                        'image_path' => $path,
                    ]);
                }
            }

            return response()->json([
                'message' => 'Review submitted successfully',
                'review'  => $review->load('images', 'user:id,name')
            ]);
        });
    }

    /**
     * Delete a review
     */
    public function destroy($id)
    {
        $review = Review::where('user_id', Auth::id())->findOrFail($id);
        $review->delete();

        return response()->json(['message' => 'Review deleted']);
    }

    /**
     * Toggle like for a review
     */
    public function toggleLike($id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $like = ReviewLike::where('review_id', $id)
            ->where('user_id', $user->id)
            ->first();

        if ($like) {
            $like->delete();
            return response()->json(['liked' => false]);
        } else {
            ReviewLike::create([
                'review_id' => $id,
                'user_id' => $user->id,
            ]);
            return response()->json(['liked' => true]);
        }
    }

    /**
     * Store reply to a review
     */
    public function storeReply(Request $request)
    {
        $request->validate([
            'review_id' => 'required|exists:reviews,id',
            'reply' => 'required|string',
        ]);

        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        // Check if user is seller (for is_seller flag)
        $review = Review::with('product.shop')->findOrFail($request->review_id);
        $shopId = $review->product->shop_id;
        
        $isSeller = \App\Models\Ecommerce\Employee::where('user_id', $user->id)
            ->where('shop_id', $shopId)
            ->exists() || $review->product->shop->user_id == $user->id;

        $reply = ReviewReply::create([
            'review_id' => $request->review_id,
            'user_id' => $user->id,
            'reply' => $request->reply,
            'is_seller' => $isSeller,
        ]);

        return response()->json([
            'message' => 'Reply posted successfully',
            'reply' => $reply->load('user:id,name')
        ]);
    }
}
