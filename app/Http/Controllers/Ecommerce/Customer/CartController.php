<?php

namespace App\Http\Controllers\Ecommerce\Customer;

use App\Http\Controllers\Controller;
use App\Models\Ecommerce\Cart\Cart;
use App\Models\Ecommerce\Cart\CartItem;
use App\Models\Ecommerce\Products\ProductVariant;
use Illuminate\Http\Request;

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
        $request->validate([
            'variant_id' => 'required|exists:product_variants,id',
            'qty' => 'nullable|integer|min:1'
        ]);

        $cart = Cart::getCurrentCart();

        // Find existing item
        $item = CartItem::where('cart_id', $cart->id)
            ->where('product_variant_id', $request->variant_id)
            ->first();

        if ($item) {
            $item->quantity += ($request->qty ?? 1);
            $item->save();
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_variant_id' => $request->variant_id,
                'quantity' => $request->qty ?? 1,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Added to cart']);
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
