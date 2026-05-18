<?php

namespace App\Http\Controllers\cms;
use App\Http\Controllers\Controller;
use App\Models\cms\{CmsPost,CmsCategory,CmsTag};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CmsPostController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:cms.posts.view', only: ['index']),
            new Middleware('permission:cms.posts.create', only: ['create', 'store']),
            new Middleware('permission:cms.posts.edit', only: ['edit', 'update', 'removeFeaturedImage', 'deleteImage']),
            new Middleware('permission:cms.posts.delete', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $query = CmsPost::with(['user', 'categories', 'tags', 'category']);

        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Sorting
        $allowedSorts = ['created_at', 'title', 'published_at'];
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->latest();
        }

        $items = $query->paginate($request->per_page ?? 10)->withQueryString();

        return Inertia::render('cms/Post/Index', [
            'items'   => $items,
            'filters' => $request->only(['search', 'status', 'sort_field', 'sort_order']),
        ]);
    }

    public function create()
    {
        return Inertia::render('cms/Post/Form', [
            'categories' => Cache::remember('cms_categories_all', 3600, fn() => CmsCategory::all()),
            'tags' => Cache::remember('cms_tags_all', 3600, fn() => CmsTag::all()),
            'status_options' => [
                ['label' => 'Draft', 'value' => 'draft'],
                ['label' => 'Published', 'value' => 'published'],
            ]
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'is_featured' => 'boolean',
            'category_ids' => 'array',
            'tag_ids' => 'array',
            'category_id' => 'nullable|exists:cms_categories,id',
            'featured_image' => 'nullable|image|max:2048',
            'gallery_images.*' => 'nullable|image|max:2048',
        ]);

        $featured_path = null;
        if ($request->hasFile('featured_image')) {
            $featured_path = $request->file('featured_image')->store('cms/featured', 'public');
        }

        $post = CmsPost::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . time(),
            'content' => $request->content,
            'category_id' => $request->category_id,
            'status' => $request->status,
            'featured_image' => $featured_path,
            'is_featured' => $request->is_featured ?? false,
            'published_at' => $request->status === 'published' ? now() : null,
            'user_id' => Auth::id(),
        ]);

        if ($request->category_ids) {
            $post->categories()->sync($this->resolveTaxonomies(CmsCategory::class, $request->category_ids));
        }

        if ($request->tag_ids) {
            $post->tags()->sync($this->resolveTaxonomies(CmsTag::class, $request->tag_ids));
        }

        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $img) {
                $path = $img->store('cms/gallery', 'public');
                $post->images()->create(['image_path' => $path]);
            }
        }

        Cache::forget('cms_categories_all');
        Cache::forget('cms_tags_all');
        return redirect()->route('cms.posts.index')->with('success', 'Post created successfully');
    }

    public function edit($id)
    {
        $post = CmsPost::with(['categories', 'tags', 'images'])->findOrFail($id);

        return Inertia::render('cms/Post/Form', [
            'item' => $post,
            'categories' => Cache::remember('cms_categories_all', 3600, fn() => CmsCategory::all()),
            'tags' => Cache::remember('cms_tags_all', 3600, fn() => CmsTag::all()),
            'status_options' => [
                ['label' => 'Draft', 'value' => 'draft'],
                ['label' => 'Published', 'value' => 'published'],
            ]
        ]);
    }

    public function update(Request $request, $id)
    {
        $post = CmsPost::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'is_featured' => 'boolean',
            'category_ids' => 'nullable|array',
            'tag_ids' => 'nullable|array',
            'category_id' => 'nullable|exists:cms_categories,id',
            'featured_image' => 'nullable|image|max:2048',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'nullable|image|max:2048',
        ]);

        $data = [
            'title' => $request->title,
            'content' => $request->content,
            'category_id' => $request->category_id,
            'status' => $request->status,
            'is_featured' => $request->is_featured ?? false,
            'published_at' => ($request->status === 'published' && !$post->published_at) ? now() : $post->published_at,
        ];

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('cms/featured', 'public');
        }

        $post->update($data);

        $post->categories()->sync($this->resolveTaxonomies(CmsCategory::class, $request->category_ids ?? []));
        $post->tags()->sync($this->resolveTaxonomies(CmsTag::class, $request->tag_ids ?? []));

        // Handle Gallery Images
        if ($request->hasFile('gallery_images')) {
            $files = $request->file('gallery_images');
            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('cms/gallery', 'public');
                    $post->images()->create([
                        'image_path' => $path,
                        'sort_order' => 0
                    ]);
                }
            }
        }

        Cache::forget('cms_categories_all');
        Cache::forget('cms_tags_all');
        Cache::forget("cms_post_show_{$post->slug}");
        return redirect()->route('cms.posts.index')->with('success', 'Post updated successfully');
    }

    private function resolveTaxonomies($model, $items)
    {
        $ids = [];
        foreach ($items as $item) {
            // Check if it's an existing ID (numeric) or a new name (string)
            if (is_numeric($item) && $model::where('id', $item)->exists()) {
                $ids[] = (int) $item;
            } else {
                // It's a new name or a name that wasn't selected by ID
                $record = $model::firstOrCreate(
                    ['name' => $item],
                    ['slug' => Str::slug($item)]
                );
                $ids[] = $record->id;
            }
        }
        return $ids;
    }


    public function removeFeaturedImage($id)
    {
        $post = CmsPost::findOrFail($id);
        if ($post->featured_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($post->featured_image)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($post->featured_image);
        }
        $post->update(['featured_image' => null]);
        return response()->json(['success' => true]);
    }

    public function deleteImage($id)
    {
        $image = \App\Models\cms\CmsPostImage::findOrFail($id);
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($image->image_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($image->image_path);
        }
        $image->delete();
        return response()->json(['success' => true]);
    }

    public function destroy($id)
    {
        $post = CmsPost::findOrFail($id);
        // Also delete images
        foreach($post->images as $img) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($img->image_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($img->image_path);
            }
        }
        $post->delete();
        Cache::forget('cms_categories_all');
        Cache::forget('cms_tags_all');
        Cache::forget("cms_post_show_{$post->slug}");
        return response()->json(['success' => true]);
    }
}
