<?php

namespace App\Http\Controllers\cms;

use App\Http\Controllers\Controller;
use App\Models\cms\CmsPost;
use App\Models\cms\CmsCategory;
use App\Models\cms\CmsTag;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CmsPublicController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth', only: ['toggleLike']),
        ];
    }
    public function index(Request $request)
    {
        $query = CmsPost::with(['categories', 'user', 'category'])
            ->where('status', 'published');

        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->category) {
            $query->whereHas('categories', function($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        $posts = $query->orderBy('is_featured', 'desc')
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('cms/Public/Index', [
            'posts' => $posts,
            'categories' => CmsCategory::all(),
            'filters' => $request->only(['search', 'category'])
        ])->withViewData([
            'meta_title' => 'ព័ត៌មាន និងព្រឹត្តិការណ៍',
            'meta_description' => 'តាមដានព័ត៌មានថ្មីៗ និងព្រឹត្តិការណ៍សំខាន់ៗរបស់សាកលវិទ្យាល័យជាតិមានជ័យ។',
        ]);
    }

    public function show($slug)
    {
        $post = CmsPost::with(['categories', 'tags', 'user', 'images', 'seo', 'category'])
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
                ->where(function($q) use ($post) {
                    if ($post->category_id) {
                        $q->where('category_id', $post->category_id);
                    }
                })
                ->latest()
                ->take(3)
                ->get()
        ])->withViewData([
            'meta_title' => $post->seo?->title ?? $post->title,
            'meta_description' => $post->seo?->description ?? Str::limit(strip_tags($post->content), 160),
            'meta_image' => $post->seo?->image ? asset('storage/' . $post->seo->image) : ($post->featured_image ? asset('storage/' . $post->featured_image) : null),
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
