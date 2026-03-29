<?php

namespace App\Http\Controllers\Ecommerce\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ecommerce\Products\Category;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache; // Import Cache
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    // ==========================================
    // 📖 READ OPERATIONS
    // ==========================================

    public function index(Request $request)
    {
        $query = Category::with('parent');

        // 🔍 Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%");
            });
        }

        // 📌 Filters
        if ($request->boolean('parent_only')) {
            $query->whereNull('parent_id');
        }
        if ($request->filled('parent_id')) {
            $query->where('parent_id', $request->parent_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 🔃 Sorting
        $sortBy = $request->input('sort', 'sort_order');
        $sortDir = $request->input('order', 'asc');
        $query->orderBy($sortBy, $sortDir);

        return response()->json($query->get());
    }

    /**
     * Get the full tree structure.
     * Uses Cache to avoid DB queries on every menu load.
     */
    public function tree()
    {
        // Cache this result for 24 hours (or until cleared)
        return Cache::rememberForever('categories_tree', function () {

            $allCategories = Category::orderBy('sort_order')->get();
            $grouped = $allCategories->groupBy('parent_id');

            $buildTree = function ($parentId) use ($grouped, &$buildTree) {
                $items = $grouped->get($parentId, collect()); // Use collect() to avoid errors if null

                foreach ($items as $item) {
                    $item->children = $buildTree($item->id);
                }
                return $items;
            };

            return $buildTree(null);
        });
    }

    public function indexpage()
    {
        return inertia('Ecommerce/Category/Index', [
            // Return flat list for admin table, tree for dropdowns if needed
            'categories' => Category::with('parent')->orderBy('sort_order')->get()
        ]);
    }

    public function show($id)
    {
        return response()->json(Category::findOrFail($id));
    }

    // ==========================================
    // ✍️ WRITE OPERATIONS
    // ==========================================

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name'        => 'required|string|max:255',
                'description' => 'nullable|string',
                'parent_id'   => 'nullable|exists:categories,id',
                'sort_order'  => 'nullable|integer',
                'status'      => 'required|in:active,inactive',
                'icon'        => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:2048',
            ]);

            // ✅ Fix: Ensure Unique Slug
            $data['slug'] = $this->generateUniqueSlug($request->name);

            if ($request->hasFile('icon')) {
                $data['icon'] = $request->file('icon')->store('categories', 'public');
            }

            $category = Category::create($data);

            // 🧹 Clear Cache
            $this->clearCategoryCache();

            return response()->json($category, 201);
        } catch (\Exception $e) {
            Log::error("CATEGORY STORE ERROR: " . $e->getMessage());
            return response()->json(['message' => 'Failed to create category.'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $category = Category::findOrFail($id);

            $data = $request->validate([
                'name'        => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                // Prevent category from being its own parent
                'parent_id'   => ['nullable', 'exists:categories,id', Rule::notIn([$id])],
                'sort_order'  => 'nullable|integer',
                'status'      => 'required|in:active,inactive',
                'icon'        => 'nullable|image|mimes:jpg,jpeg,png,webp,svg',
            ]);

            // Update slug only if name changed
            if ($request->has('name') && $request->name !== $category->name) {
                $data['slug'] = $this->generateUniqueSlug($request->name, $id);
            }

            if ($request->hasFile('icon')) {
                $this->deleteImage($category->icon); // DRY helper
                $data['icon'] = $request->file('icon')->store('categories', 'public');
            }

            $category->update($data);

            // 🧹 Clear Cache
            $this->clearCategoryCache();

            return response()->json($category);
        } catch (\Exception $e) {
            Log::error("CATEGORY UPDATE ERROR: " . $e->getMessage());
            return response()->json(['message' => 'Failed to update category.'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $category = Category::findOrFail($id);

            // Optional: Prevent deleting if it has children
            if (Category::where('parent_id', $id)->exists()) {
                return response()->json(['message' => 'Cannot delete category with sub-categories.'], 422);
            }

            $this->deleteImage($category->icon); // DRY helper
            $category->delete();

            // 🧹 Clear Cache
            $this->clearCategoryCache();

            return response()->json(['message' => 'Category deleted successfully']);
        } catch (\Exception $e) {
            Log::error("CATEGORY DELETE ERROR: " . $e->getMessage());
            return response()->json(['message' => 'Failed to delete category.'], 500);
        }
    }

    public function reorderTree(Request $request)
    {
        $request->validate([
            'structure' => 'required|array',
            'structure.*.id' => 'required|integer',
            'structure.*.parent_id' => 'nullable|integer',
            'structure.*.sort_order' => 'required|integer',
        ]);

        $structure = $request->input('structure');

        \DB::transaction(function () use ($structure) {
            foreach ($structure as $item) {
                Category::where('id', $item['id'])->update([
                    'parent_id' => $item['parent_id'],
                    'sort_order' => $item['sort_order']
                ]);
            }
        });

        // 🧹 Clear Cache
        $this->clearCategoryCache();

        return response()->json(['success' => true]);
    }

    // ==========================================
    // 🛠️ HELPER METHODS
    // ==========================================

    private function generateUniqueSlug($name, $ignoreId = null)
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;

        // Check if slug exists, exclude current ID if updating
        while (Category::where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }

    private function deleteImage($path)
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function clearCategoryCache()
    {
        Cache::forget('categories_tree');
        // If you cache the flat list, clear that too
        // Cache::forget('categories_list'); 
    }
}
