<?php

namespace App\Http\Controllers\CafesPOS;

use App\Http\Controllers\Controller;
use App\Models\CafesPOS\CafeProduct;
use App\Models\CafesPOS\CafeStock;
use App\Models\CafesPOS\CafeCategory;
use App\Models\CafesPOS\CafeTag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = CafeProduct::with(['stock', 'category', 'tags', 'ingredients.ingredient'])->orderBy('name');

        return Inertia::render('CafesPOS/Products/Index', [
            'products' => $query->get(),
            'categories' => CafeCategory::where('is_active', true)->get(),
            'available_tags' => CafeTag::all(),
        ]);
    }

    public function show(CafeProduct $product)
    {
        $product->load([
            'category',
            'tags',
            'stock',
            'batches' => fn($q) => $q->latest(),
            'ingredients.ingredient',
            'orderItems.order.user'
        ]);

        return Inertia::render('CafesPOS/Products/Show', [
            'product' => $product
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'nullable|exists:cafes_pos_categories,id',
            'price' => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'image' => 'nullable|string',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:cafes_pos_tags,id',
            'unit_name' => 'nullable|string',
            'subunit_name' => 'nullable|string',
            'conversion_factor' => 'nullable|numeric|min:1',
        ]);

        $data = $validated;
        if ($request->hasFile('image_file')) {
            $data['image'] = '/' . $request->file('image_file')->store('uploads/cafe/products', 'public');
        }

        $product = CafeProduct::create($data);

        if (!empty($validated['tag_ids'] ?? [])) {
            $product->tags()->sync($validated['tag_ids']);
        }

        if ($request->has('recipe')) {
            foreach ($request->input('recipe') as $ing) {
                if (!empty($ing['ingredient_id'])) {
                    $product->ingredients()->create($ing);
                }
            }
        }

        return redirect()->back()->with('success', 'Product created successfully.');
    }

    public function update(Request $request, CafeProduct $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'nullable|exists:cafes_pos_categories,id',
            'price' => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'image' => 'nullable|string',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:cafes_pos_tags,id',
            'unit_name' => 'nullable|string',
            'subunit_name' => 'nullable|string',
            'conversion_factor' => 'nullable|numeric|min:1',
        ]);

        $data = $validated;
        if ($request->hasFile('image_file')) {
            $data['image'] = '/' . $request->file('image_file')->store('uploads/cafe/products', 'public');
        }

        $product->update($data);

        if (isset($validated['tag_ids'])) {
            $product->tags()->sync($validated['tag_ids']);
        } else {
            $product->tags()->detach();
        }

        if ($request->has('recipe')) {
            $product->ingredients()->delete();
            foreach ($request->input('recipe') as $ing) {
                if (!empty($ing['ingredient_id'])) {
                    $product->ingredients()->create($ing);
                }
            }
        }

        return redirect()->back()->with('success', 'Product updated successfully.');
    }

    public function destroy(CafeProduct $product)
    {
        $product->delete();
        return redirect()->back()->with('success', 'Product deleted successfully.');
    }

    public function updateIngredients(Request $request, CafeProduct $product)
    {
        $validated = $request->validate([
            'ingredients' => 'required|array',
            'ingredients.*.ingredient_id' => 'required|exists:cafes_pos_products,id',
            'ingredients.*.amount' => 'required|numeric|min:0',
            'ingredients.*.unit' => 'nullable|string',
        ]);

        $product->ingredients()->delete();
        foreach ($validated['ingredients'] as $ing) {
            $product->ingredients()->create($ing);
        }

        return redirect()->back()->with('success', 'Ingredients updated.');
    }

    public function adjustStock(Request $request, CafeProduct $product)
    {
        $request->validate(['qty' => 'required|integer']);
        $stock = $product->stock ?? CafeStock::create(['product_id' => $product->id, 'qty' => 0]);
        $stock->update(['qty' => max(0, $stock->qty + $request->input('qty'))]);
        return redirect()->back()->with('success', 'Stock adjusted.');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string'
        ]);

        CafeCategory::create([
            'name' => $validated['name'],
            'slug' => ($validated['slug'] ?? null) ?: Str::slug($validated['name']),
            'is_active' => true
        ]);

        return redirect()->back()->with('success', 'Category Created');
    }

    public function storeTag(Request $request)
    {
        $validated = $request->validate(['name' => 'required|string|max:50']);

        CafeTag::firstOrCreate(
            ['name' => $validated['name']],
            ['slug' => Str::slug($validated['name'])]
        );

        return redirect()->back()->with('success', 'Tag Created');
    }
}
