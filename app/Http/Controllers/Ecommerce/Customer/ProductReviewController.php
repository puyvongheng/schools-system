<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Orders\Order;
use App\Models\Ecommerce\Orders\OrderItem;
use App\Models\Ecommerce\Products\Product;
use App\Models\Ecommerce\Products\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductReviewController extends Controller
{
    /**
     * Check if user can review a product
     */
    public function checkEligibility(Request $request, $productId)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['can_review' => false, 'reason' => 'Login required']);

        // Check if already reviewed
        $exists = ProductReview::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->exists();
        
        if ($exists) {
            return response()->json(['can_review' => false, 'reason' => 'Already reviewed']);
        }

        // Check if purchased and order is completed/received
        // Assuming statuses: 4 = Received/Completed (Adjust based on your OrderStatus table)
        // Let's find orders for this user that contain this product
        $purchased = Order::where('user_id', $user->id)
            ->whereHas('items', function ($query) use ($productId) {
                $query->where('product_id', $productId);
            })
            ->whereIn('order_status_id', [3, 4, 5]) // Typically Delivered, Received, Completed
            ->exists();

        if (!$purchased) {
            return response()->json([
                'can_review' => false, 
                'reason' => 'Purchase required',
                'kh_reason' => 'ទាល់តែបានទិញពីមុនទើបអាច Rating បាន'
            ]);
        }

        return response()->json(['can_review' => true]);
    }

    /**
     * Store a new review
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:1000',
            'images'     => 'nullable|array'
        ]);

        $user = Auth::user();
        $productId = $request->product_id;

        // Verify eligibility again in backend
        $eligibility = $this->checkEligibility($request, $productId)->original;
        if (!$eligibility['can_review']) {
            return response()->json(['success' => false, 'message' => $eligibility['reason']], 403);
        }

        $review = ProductReview::create([
            'user_id'    => $user->id,
            'product_id' => $productId,
            'rating'     => $request->rating,
            'comment'    => $request->comment,
            'images'     => $request->images ? json_encode($request->images) : null,
            'is_verified_purchase' => true
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review submitted successfully!',
            'review'  => $review
        ]);
    }

    public function productReviews($productId)
    {
        $reviews = ProductReview::with('user:id,name,profile_photo_url')
            ->where('product_id', $productId)
            ->latest()
            ->paginate(10);
            
        return response()->json($reviews);
    }
}
