<?php

namespace App\Http\Controllers\cms;

use App\Http\Controllers\Controller;
use App\Models\cms\CmsTag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CmsTagController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:cms.tags.view', only: ['index']),
            new Middleware('permission:cms.tags.create', only: ['store']),
            new Middleware('permission:cms.tags.edit', only: ['update']),
            new Middleware('permission:cms.tags.delete', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $items = CmsTag::latest()->get();

        return Inertia::render('cms/Tag/Index', [
            'items' => $items
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        CmsTag::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
        ]);

        return redirect()->back()->with('success', 'Tag created successfully');
    }

    public function update(Request $request, $id)
    {
        $tag = CmsTag::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $tag->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
        ]);

        return redirect()->back()->with('success', 'Tag updated successfully');
    }

    public function destroy($id)
    {
        $tag = CmsTag::findOrFail($id);
        $tag->delete();

        return response()->json(['success' => true]);
    }
}
