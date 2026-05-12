<?php

namespace App\Http\Controllers\cms;

use App\Http\Controllers\Controller;
use App\Models\cms\CmsPost;
use App\Models\cms\CmsCategory;
use App\Models\cms\CmsTag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class CmsPublicController extends Controller
{
    public function index(Request $request)
    {
        $query = CmsPost::with(['categories', 'user'])
            ->where('status', 'published');

        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->category) {
            $query->whereHas('categories', function($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        $posts = $query->latest()
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('cms/Public/Index', [
            'posts' => $posts,
            'categories' => CmsCategory::all(),
            'filters' => $request->only(['search', 'category'])
        ]);
    }

    public function show($slug)
    {
        $post = CmsPost::with(['categories', 'tags', 'user', 'images', 'seo'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return Inertia::render('cms/Public/Show', [
            'post' => $post,
            'seo' => [
                'title' => $post->seo?->title,
                'description' => $post->seo?->description,
                'image' => $post->seo?->image ? asset('storage/' . $post->seo->image) : null,
            ],
            'isLiked' => $post->isLikedBy(Auth::user()),
            'likesCount' => $post->likes()->count(),
            'relatedPosts' => CmsPost::where('status', 'published')
                ->where('id', '!=', $post->id)
                ->latest()
                ->take(3)
                ->get()
        ]);
    }

    public function toggleLike($id)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $post = CmsPost::findOrFail($id);
        $user = Auth::user();

        if ($post->likes()->where('user_id', $user->id)->exists()) {
            $post->likes()->detach($user->id);
            $liked = false;
        } else {
            $post->likes()->attach($user->id);
            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likesCount' => $post->likes()->count()
        ]);
    }

}
