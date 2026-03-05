<?php

namespace App\Http\Controllers; // Confirmed correct namespace

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ecommerce\Products\Product;
use App\Models\Ecommerce\Products\ProductVariant;
use App\Models\Ecommerce\Products\Stock;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log; // Added for error logging

class ProductDetailController extends Controller
{
    // ==============================================
    // PRODUCT VARIANT ACTIONS (unchanged from your initial request)
    // ==============================================

    /**
     * Store a newly created product variant.
     */
    public function storeVariant(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'variant_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sku' => 'nullable|string|max:255|unique:product_variants,sku',
            'stock' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $variant = $product->variants()->create($request->all());

        return response()->json([
            'message' => 'Product variant created successfully.',
            'variant' => $variant
        ], 201);
    }

    /**
     * Update the specified product variant.
     */
    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $validator = Validator::make($request->all(), [
            'variant_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sku' => 'nullable|string|max:255|unique:product_variants,sku,' . $variant->id,
            'stock' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $variant->update($request->all());

        return response()->json([
            'message' => 'Product variant updated successfully.',
            'variant' => $variant
        ]);
    }

    /**
     * Remove the specified product variant.
     */
    public function destroyVariant(ProductVariant $variant)
    {
        $variant->delete();
        return response()->json(['message' => 'Product variant deleted successfully.']);
    }

    // ==============================================
    // STOCK ACTIONS (with added Logging and Try/Catch)
    // ==============================================

    /**
     * Store a newly created stock record.
     */
    public function storeStock(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'product_variant_id' => 'required|exists:product_variants,id',
            'quantity' => 'required|integer|min:1',
            'cost_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'currency_id' => 'nullable|exists:currencies,id',
        ]);

        if ($validator->fails()) {
            // Log validation errors (422 response)
            Log::error('Stock Creation Validation Failed:', [
                'errors' => $validator->errors(),
                'data' => $request->all(),
            ]);
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Add product_id to the request data before creating the stock
            $data = array_merge($request->all(), ['product_id' => $product->id]);

            $stock = Stock::create($data);

            return response()->json([
                'message' => 'Stock added successfully.',
                'stock' => $stock
            ], 201);
        } catch (\Exception $e) {
            // Log general exceptions (500 response)
            Log::error('Stock Creation Failed (Product ID: ' . $product->id . '): ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return response()->json(['message' => 'Internal Server Error while creating stock.'], 500);
        }
    }

    /**
     * Update the specified stock record.
     */
    public function updateStock(Request $request, Stock $stock)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:1',
            'cost_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'currency_id' => 'nullable|exists:currencies,id',
        ]);

        if ($validator->fails()) {
            // Log validation errors (422 response)
            Log::error('Stock Update Validation Failed (Stock ID: ' . $stock->id . '):', [
                'errors' => $validator->errors(),
                'data' => $request->all(),
            ]);
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $stock->update($request->all());

            return response()->json([
                'message' => 'Stock updated successfully.',
                'stock' => $stock
            ]);
        } catch (\Exception $e) {
            // Log general exceptions (500 response)
            Log::error('Stock Update Failed (Stock ID: ' . $stock->id . '): ' . $e->getMessage(), [
                'exception' => $e,
                'request' => $request->all()
            ]);
            return response()->json(['message' => 'Internal Server Error while updating stock.'], 500);
        }
    }

    /**
     * Remove the specified stock record.
     */
    public function destroyStock(Stock $stock)
    {
        try {
            $stock->delete();
            return response()->json(['message' => 'Stock deleted successfully.']);
        } catch (\Exception $e) {
            Log::error('Stock Deletion Failed (Stock ID: ' . $stock->id . '): ' . $e->getMessage());
            return response()->json(['message' => 'Internal Server Error while deleting stock.'], 500);
        }
    }
}
