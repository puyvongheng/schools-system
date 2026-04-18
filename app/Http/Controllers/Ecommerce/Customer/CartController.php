<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Cart\Cart;
use App\Models\Ecommerce\Cart\CartItem;
use App\Models\Ecommerce\Products\Product;
use App\Models\Ecommerce\Products\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    /** ----------------------------
     * GET CART ITEMS
     * ---------------------------- */
    public function index()
    {
        $cart = Cart::getCurrentCart();

        // $items = $cart->items()
        //     ->with(['productVariant.product', 'productVariant.images'])
        //     ->get()
        //     ->map(function ($item) {
        //         return [
        //             'variant_id' => $item->product_variant_id,
        //             'name' => $item->productVariant->product->name,
        //             'variant' => $item->productVariant->variant_name,
        //             'qty' => $item->quantity,
        //             'price' => $item->productVariant->price,
        //             'image' => $item->productVariant->images->first()->image_path
        //                 ?? $item->productVariant->product->image,
        //         ];
        //     });


        $items = $cart->items()
            ->with(['productVariant.product.shop', 'productVariant.images'])
            ->get()
            ->map(function ($item) {
                $product = $item->productVariant->product;

                return [
                    'shop_id'   => $product->shop->id,
                    'shop_name' => $product->shop->name,
                    'shop_logo' => $product->shop->logo, // optional

                    'variant_id' => $item->product_variant_id,
                    'name'       => $product->name,
                    'product_type' => $product->product_type,
                    'variant'    => $item->productVariant->variant_name,
                    'qty'        => $item->quantity,
                    'price'      => $item->productVariant->price,
                    'image'      => $item->productVariant->images->first()->image_path
                        ?? $product->image,
                ];
            });

            
        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }



    /** ----------------------------
     * ADD TO CART
     * ---------------------------- */
    public function add(Request $request)
    {
        try {
            $request->validate([
                'variant_id' => 'nullable|exists:product_variants,id',
                'product_id' => 'nullable|exists:products,id',
                'qty' => 'nullable|integer|min:1'
            ]);

            $variantId = $request->variant_id;

            // If only product_id is provided, find the first variant (default)
            if (!$variantId && $request->product_id) {
                $variant = \App\Models\Ecommerce\Products\ProductVariant::where('product_id', $request->product_id)->first();
                
                // FALLBACK: If no variants exist, create a default one on the fly
                if (!$variant) {
                    $product = Product::find($request->product_id);
                    if ($product) {
                        $variant = \App\Models\Ecommerce\Products\ProductVariant::create([
                            'product_id' => $product->id,
                            'variant_name' => 'Default',
                            'sku' => ($product->sku ?: $product->id) . '-AUTO',
                            'price' => $product->price,
                            'stock' => 999, // Assume infinite or large stock for legacy items
                        ]);
                    }
                }

                if (!$variant) {
                    return response()->json(['success' => false, 'message' => 'Product data not found.'], 422);
                }
                $variantId = $variant->id;
            }

            if (!$variantId) {
                return response()->json(['success' => false, 'message' => 'Variant or Product ID is required.'], 422);
            }

            $cart = Cart::getCurrentCart();

            // Find existing item
            $item = CartItem::where('cart_id', $cart->id)
                ->where('product_variant_id', $variantId)
                ->first();

            if ($item) {
                $item->quantity += ($request->qty ?? 1);
                $item->save();
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_variant_id' => $variantId,
                    'quantity' => $request->qty ?? 1,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Added to cart', 'variant_id' => $variantId]);

        } catch (\Exception $e) {
            Log::error("Cart Error: " . $e->getMessage(), [
                'user_id' => auth()->id(),
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Error adding to cart. Please check logs.'
            ], 500);
        }
    }




    /** ----------------------------
     * UPDATE QUANTITY
     * ---------------------------- */
    public function updateQty(Request $request, $variantId)
    {
        $request->validate([
            'qty' => 'required|integer|min:1'
        ]);

        $cart = Cart::getCurrentCart();

        $item = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variantId)
            ->first();

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $item->quantity = $request->qty;
        $item->save();

        return response()->json(['success' => true]);
    }




    /** ----------------------------
     * REMOVE ITEM
     * ---------------------------- */
    public function remove($variantId)
    {
        $cart = Cart::getCurrentCart();

        CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $variantId)
            ->delete();

        return response()->json(['success' => true]);
    }




    /** ----------------------------
     * CLEAR CART
     * ---------------------------- */
    public function clear()
    {
        $cart = Cart::getCurrentCart();

        $cart->items()->delete();

        return response()->json(['success' => true]);
    }
}
