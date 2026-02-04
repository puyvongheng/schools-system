<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ecommerce\{Product, ProductVariant, Category, Shop, Attribute, StockLog};
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;





class ProductController extends Controller
{


    public function index()
    {
        // ប្រើ paginate(10) ជំនួស get()
        $products = Product::with(['category', 'shop', 'variants'])
            ->latest()
            ->paginate(2);

        return Inertia::render('Ecommerce/Admin/Product/Index', [
            'products'   => $products,
            'categories' => Category::select('id', 'name')->get(),
            'shops'      => Shop::select('id', 'name')->get(),
            'attributes' => Attribute::with('values')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'price' => 'required|numeric',
            'shop_id' => 'required',
        ]);

        DB::transaction(function () use ($request) {
            // 1. បង្កើត Product គោល
            $product = Product::create($request->only([
                'name', 'description', 'price', 'category_id', 'shop_id'
            ]));

            // 2. ពិនិត្យមើលថាជាទំនិញមាន Variant ឬអត់?
            $hasVariants = $request->boolean('has_variants');
            $variantsData = $request->input('variants', []);

            if ($hasVariants && !empty($variantsData)) {
                // ករណីមានជម្រើស (Size, Color...)
                foreach ($variantsData as $v) {
                    $this->createVariant($product->id, $v);
                }
            } else {
                // ករណីទំនិញធម្មតា (បង្កើត Default Variant មួយ)
                $this->createVariant($product->id, [
                    'sku' => $product->id . '-DEF',
                    'price' => $request->price,
                    'qty' => $request->qty ?? 0,
                    'optionIds' => [] // គ្មាន Option
                ]);
            }
        });

        return back()->with('success', 'Product created successfully');
    }

    public function update(Request $request, Product $product)
    {
        DB::transaction(function () use ($request, $product) {
            $product->update($request->only(['name', 'description', 'price', 'category_id', 'shop_id']));
            
            // Logic Update Variant អាចបន្ថែមនៅទីនេះ (Complex logic)
            // សម្រាប់ពេលនេះ យើងអាចអនុញ្ញាតឱ្យកែតែ Product Info សិន
        });

        return back()->with('success', 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return back()->with('success', 'Product deleted');
    }

    // Helper Function សម្រាប់បង្កើត Variant និងកត់ត្រា Stock
    private function createVariant($productId, $data)
    {
        $variant = ProductVariant::create([
            'product_id' => $productId,
            'sku'        => $data['sku'] ?? uniqid(),
            'price'      => $data['price'],
            'stock_quantity' => $data['qty'],
        ]);

        // ភ្ជាប់ Attributes (បើមាន)
        if (!empty($data['optionIds'])) {
            $variant->attributeValues()->sync($data['optionIds']);
        }

        // កត់ត្រា Stock Log
        StockLog::create([
            'product_variant_id' => $variant->id,
            'type'      => 'add',
            'quantity'  => $data['qty'],
            'old_stock' => 0,
            'new_stock' => $data['qty'],
            'reason'    => 'Initial Stock',
        ]);
    }
}