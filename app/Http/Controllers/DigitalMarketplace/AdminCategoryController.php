<?php

namespace App\Http\Controllers\DigitalMarketplace;

use App\Http\Controllers\Controller;
use App\Models\DigitalMarketplace\DigitalMarketplaceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = DigitalMarketplaceCategory::with(['children'])
            ->whereNull('parent_id')
            ->orderBy('parent_type')
            ->orderBy('order')
            ->get();
        return Inertia::render('DigitalMarketplace/Admin/Categories/Index', [
            'categories' => $categories
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_type' => 'required|string',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string',
            'color' => 'nullable|string',
            'logo_file' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('marketplace/category_logos', 'public');
            $validated['logo_url'] = Storage::disk('public')->url($path);
        }

        DigitalMarketplaceCategory::create($validated);

        return redirect()->back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, $id)
    {
        $category = DigitalMarketplaceCategory::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string',
            'color' => 'nullable|string',
            'logo_file' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
        ]);

        if ($request->hasFile('logo_file')) {
            if ($category->logo_url) {
                $oldPath = str_replace(Storage::disk('public')->url(''), '', $category->logo_url);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('logo_file')->store('marketplace/category_logos', 'public');
            $validated['logo_url'] = Storage::disk('public')->url($path);
        }

        $category->update($validated);

        return redirect()->back()->with('success', 'Category updated successfully.');
    }

    public function destroy($id)
    {
        $category = DigitalMarketplaceCategory::findOrFail($id);
        if ($category->logo_url) {
            $path = str_replace(Storage::disk('public')->url(''), '', $category->logo_url);
            Storage::disk('public')->delete($path);
        }
        $category->delete();
        return redirect()->back()->with('success', 'Category deleted.');
    }
}
