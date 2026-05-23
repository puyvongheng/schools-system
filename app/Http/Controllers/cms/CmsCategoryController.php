<?php

namespace App\Http\Controllers\cms;
use App\Http\Controllers\Controller;
use App\Models\cms\CmsCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CmsCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:cms.categories.view', only: ['index']),
            new Middleware('permission:cms.categories.create', only: ['store']),
            new Middleware('permission:cms.categories.edit', only: ['update']),
            new Middleware('permission:cms.categories.delete', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $items = CmsCategory::latest()->get();

        return Inertia::render('cms/Category/Index', [
            'items' => $items
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        CmsCategory::create([
            'name' => $request->name,
            'slug' => $this->makeSlug($request->name),
        ]);

        return redirect()->back()->with('success', 'Category created successfully');
    }

    public function update(Request $request, $id)
    {
        $category = CmsCategory::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category->update([
            'name' => $request->name,
            'slug' => $this->makeSlug($request->name),
        ]);

        return redirect()->back()->with('success', 'Category updated successfully');
    }

    public function destroy($id)
    {
        $category = CmsCategory::findOrFail($id);
        $category->delete();

        return response()->json(['success' => true]);
    }

    private function makeSlug($string)
    {
        $slug = preg_replace('/[^\p{L}\p{M}\p{N}\s-]+/u', '', $string);
        $slug = preg_replace('/[\s-]+/u', '-', $slug);
        return mb_strtolower(trim($slug, '-'), 'UTF-8') ?: 'category';
    }
}
