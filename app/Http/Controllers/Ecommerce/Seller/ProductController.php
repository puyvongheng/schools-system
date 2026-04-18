<?php

namespace App\Http\Controllers\Ecommerce\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ecommerce\Products\{Product, ProductVariant, Category, Attribute, StockLog, Ingredient};
use App\Models\Ecommerce\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;





class ProductController extends Controller
{


    public function index(Request $request)
    {
        $user = Auth::user();
        $shopId = session('active_shop_id');
        $search = $request->input('search');
        $categoryId = $request->input('category_id');
        $sortField = $request->input('sortField', 'created_at');
        $sortOrder = $request->input('sortOrder', 'desc');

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
                return Inertia::render('Ecommerce/Admin/Product/Index', [
                    'error' => 'No active shop selected.',
                    'myShops' => $myShops
                ]);
            }
        }

        $query = Product::with(['category', 'shop', 'variants.attributeValues', 'ingredients'])
            ->withSum('variants as total_stock', 'stock')
            ->where('shop_id', $shopId);

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // Apply Sorting
        if ($sortField && $sortOrder) {
            // Mapping for relationships or special fields
            if ($sortField === 'shop') {
                $query->join('shops', 'products.shop_id', '=', 'shops.id')
                      ->orderBy('shops.name', $sortOrder === 'ascend' ? 'asc' : 'desc')
                      ->select('products.*');
            } elseif ($sortField === 'stock') {
                $query->orderBy('total_stock', $sortOrder === 'ascend' ? 'asc' : 'desc');
            } else {
                $query->orderBy($sortField, $sortOrder === 'ascend' ? 'asc' : 'desc');
            }
        } else {
            $query->latest();
        }

        $products = $query->paginate(15)->withQueryString();

        return Inertia::render('Ecommerce/Admin/Product/Index', [
            'products'   => $products,
            'categories' => Category::whereNull('parent_id')->with('childrenRecursive')->get(),
            'attributes' => Attribute::with('values')->where('shop_id', $shopId)->get(),
            'ingredients_list' => Ingredient::all(),
            'shop_id'    => $shopId,
            'filters'    => $request->only(['search', 'category_id', 'sortField', 'sortOrder'])
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['category', 'shop', 'variants.attributeValues'])->findOrFail($id);

        // If product has no variants (old products or data errors), auto-create a default one
        if ($product->variants->isEmpty()) {
            $this->createVariant($product->id, [
                'sku' => $product->sku ?: ($product->id . '-DEF'),
                'price' => $product->price,
                'qty' => 0,
                'optionIds' => []
            ]);
            // Refresh to include the new variant
            $product->load('variants.attributeValues');
        }

        return Inertia::render('Ecommerce/Admin/Product/Show', [
            'product' => $product,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'price' => 'required|numeric',
            'shop_id' => 'required',
        ]);

        $hasVariants = $request->boolean('has_variants');
        $variantsData = is_string($request->variants) ? json_decode($request->variants, true) : $request->variants;

        // --- SKU Validation ---
        if ($hasVariants && !empty($variantsData)) {
            $skus = collect($variantsData)->pluck('sku')->filter()->toArray();
            
            // 1. Check for duplicates within the form itself
            if (count($skus) !== count(array_unique($skus))) {
                return back()->withErrors(['sku' => 'Duplicate SKUs detected in different variants.']);
            }

            // 2. Check for duplicates in database
            $exists = ProductVariant::whereIn('sku', $skus)->exists();
            if ($exists) {
                return back()->withErrors(['sku' => 'One or more SKUs are already in use by another product.']);
            }
        }

        $shopId = session('active_shop_id');
        if (!$shopId) {
            return back()->withErrors(['shop_id' => 'No active shop selected. Please select a shop first.']);
        }

        $data = $request->only(['name', 'description', 'price', 'category_id', 'product_type']);
        $data['shop_id'] = $shopId;
        
        if ($request->has('product_metadata')) {
            $data['product_metadata'] = is_string($request->product_metadata) ? json_decode($request->product_metadata, true) : $request->product_metadata;
        }
        
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // Generate Slug
        $slug = Str::slug($request->name);
        if (empty($slug)) {
            $slug = 'product-' . time() . '-' . rand(100, 999);
        } else {
            if (Product::where('slug', $slug)->exists()) {
                $slug = $slug . '-' . time();
            }
        }
        $data['slug'] = $slug;

        // Generate Base SKU
        $data['sku'] = strtoupper(Str::slug($request->name)) . '-' . time() . '-' . rand(10, 99);

        // Handle Option Images (Attribute Swatches)
        $optionImagePaths = [];
        if ($request->hasFile('option_images')) {
            foreach ($request->file('option_images') as $optionId => $file) {
                $optionImagePaths[$optionId] = $file->store('products/variants', 'public');
            }
        }

        // Handle Gallery
        if ($request->hasFile('gallery')) {
            $gallery = [];
            foreach ($request->file('gallery') as $file) {
                 $gallery[] = $file->store('products/gallery', 'public');
            }
            $data['gallery'] = $gallery;
        }

        DB::transaction(function () use ($request, $data, $hasVariants, $variantsData, $optionImagePaths) {
            $product = Product::create($data);

            // Sync Ingredients
            $ingredients = is_string($request->ingredients) ? json_decode($request->ingredients, true) : $request->ingredients;
            if (!empty($ingredients)) {
                $syncData = [];
                foreach ($ingredients as $ing) {
                    $syncData[$ing['ingredient_id']] = ['quantity' => $ing['quantity']];
                }
                $product->ingredients()->sync($syncData);
            }

            if ($hasVariants && !empty($variantsData)) {
                foreach ($variantsData as $v) {
                    $this->createVariant($product->id, $v, $optionImagePaths);
                }
            } else {
                $this->createVariant($product->id, [
                    'sku' => $request->sku ?: ($product->id . '-DEF'),
                    'price' => $data['price'],
                    'qty' => $request->qty ?? 0,
                    'optionIds' => []
                ]);
            }
        });

        return back()->with('success', 'Product created successfully');
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $hasVariants = $request->boolean('has_variants');
        $variantsData = is_string($request->variants) ? json_decode($request->variants, true) : $request->variants;

        // --- SKU Validation ---
        if ($hasVariants && !empty($variantsData)) {
            $skus = collect($variantsData)->pluck('sku')->filter()->toArray();
            if (count($skus) !== count(array_unique($skus))) {
                return back()->withErrors(['sku' => 'Duplicate SKUs detected in the variant list.']);
            }

            foreach ($variantsData as $v) {
                if (!empty($v['sku'])) {
                    $query = ProductVariant::where('sku', $v['sku']);
                    if (!empty($v['id'])) {
                        $query->where('id', '!=', $v['id']);
                    }
                    if ($query->exists()) {
                        return back()->withErrors(['sku' => "The SKU '{$v['sku']}' is already assigned to another product."]);
                    }
                }
            }
        }

        $shopId = session('active_shop_id');
        $data = $request->only(['name', 'description', 'price', 'category_id', 'product_type']);
        if ($shopId) {
            $data['shop_id'] = $shopId;
        }

        if ($request->has('product_metadata')) {
            $data['product_metadata'] = is_string($request->product_metadata) ? json_decode($request->product_metadata, true) : $request->product_metadata;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // Handle Option Images Update
        $optionImagePaths = [];
        // Support existing ones (paths already in DB)
        if ($request->has('option_images_existing')) {
            $optionImagePaths = is_string($request->option_images_existing) ? json_decode($request->option_images_existing, true) : $request->option_images_existing;
        }
        // Add new ones
        if ($request->hasFile('option_images')) {
            foreach ($request->file('option_images') as $optionId => $file) {
                $optionImagePaths[$optionId] = $file->store('products/variants', 'public');
            }
        }

        // Handle Gallery Update
        $gallery = [];
        // Keep existing ones if they are still in the request
        if ($request->has('gallery_existing')) {
            $gallery = is_string($request->gallery_existing) ? json_decode($request->gallery_existing, true) : $request->gallery_existing;
        }
        
        // Add new ones
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $file) {
                 $gallery[] = $file->store('products/gallery', 'public');
            }
        }
        $data['gallery'] = $gallery;

        DB::transaction(function () use ($request, $product, $data, $hasVariants, $variantsData, $optionImagePaths) {
            $product->update($data);

            // Sync Ingredients
            $ingredients = is_string($request->ingredients) ? json_decode($request->ingredients, true) : $request->ingredients;
            if (is_array($ingredients)) {
                $syncData = [];
                foreach ($ingredients as $ing) {
                    $syncData[$ing['ingredient_id']] = ['quantity' => $ing['quantity'] ?? ''];
                }
                $product->ingredients()->sync($syncData);
            }
            
            if ($hasVariants && !empty($variantsData)) {
                $keepVariantIds = [];
                foreach ($variantsData as $v) {
                    if (isset($v['id']) && $v['id']) {
                        $variant = ProductVariant::find($v['id']);
                        if ($variant) {
                            $vImage = $variant->image;
                            if (!empty($v['optionIds'])) {
                                foreach ($v['optionIds'] as $oid) {
                                    if (isset($optionImagePaths[$oid])) {
                                        $vImage = $optionImagePaths[$oid];
                                        break;
                                    }
                                }
                            }

                            $variant->update([
                                'sku' => $v['sku'] ?? $variant->sku,
                                'price' => $v['price'] ?? $variant->price,
                                'stock' => $v['qty'] ?? $variant->stock,
                                'image' => $vImage,
                            ]);
                            
                            if (!empty($v['optionIds'])) {
                                $variant->attributeValues()->sync($v['optionIds']);
                            }
                            $keepVariantIds[] = $variant->id;
                        }
                    } else {
                        $newV = $this->createVariant($product->id, $v, $optionImagePaths);
                        $keepVariantIds[] = $newV->id;
                    }
                }
                $product->variants()->whereNotIn('id', $keepVariantIds)->delete();
            }
        });

        return back()->with('success', 'Product updated successfully');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();
        return back()->with('success', 'Product deleted');
    }

    public function addStock(Request $request, $id)
    {
        $request->validate([
            'variant_id' => 'required|exists:product_variants,id',
            'quantity' => 'required|integer|min:1',
            'reason' => 'nullable|string',
        ]);

        $variant = ProductVariant::findOrFail($request->variant_id);
        $oldStock = $variant->stock;
        $newStock = $oldStock + $request->quantity;

        DB::transaction(function () use ($variant, $request, $oldStock, $newStock) {
            $variant->update(['stock' => $newStock]);

            StockLog::create([
                'stockable_id' => $variant->id,
                'stockable_type' => get_class($variant),
                'product_variant_id' => $variant->id,
                'user_id' => auth()->id(),
                'type' => 'add',
                'quantity' => $request->quantity,
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'reason' => $request->reason ?? 'Admin Manual Addition',
            ]);
        });

        return back()->with('success', 'Stock added successfully');
    }

    // Helper Function សម្រាប់បង្កើត Variant និងកត់ត្រា Stock
    private function createVariant($productId, $data, $optionImagePaths = [])
    {
        $vImage = null;
        if (!empty($data['optionIds'])) {
            foreach ($data['optionIds'] as $oid) {
                if (isset($optionImagePaths[$oid])) {
                    $vImage = $optionImagePaths[$oid];
                    break;
                }
            }
        }

        $variant = ProductVariant::create([
            'product_id' => $productId,
            'sku'        => $data['sku'] ?? uniqid(),
            'price'      => $data['price'],
            'stock'      => $data['qty'] ?? 0,
            'image'      => $vImage,
        ]);

        if (!empty($data['optionIds'])) {
            $variant->attributeValues()->sync($data['optionIds']);
        }

        StockLog::create([
            'stockable_id' => $variant->id,
            'stockable_type' => get_class($variant),
            'product_variant_id' => $variant->id,
            'user_id'   => auth()->id(),
            'type'      => 'add',
            'quantity'  => $data['qty'] ?? 0,
            'old_stock' => 0,
            'new_stock' => $data['qty'] ?? 0,
            'reason'    => 'Initial Stock',
        ]);

        return $variant;
    }
}