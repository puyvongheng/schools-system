<?php

namespace App\Http\Controllers\cms;

use App\Http\Controllers\Controller;
use App\Models\cms\CmsCategory;
use App\Models\cms\CmsPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CmsPublicController extends Controller
{
    public function index(Request $request)
    {
        $query = CmsPost::with(['user', 'category'])
            ->where('status', 'published');

        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->category) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        $getPosts = function () use ($query) {
            return $query->orderBy('is_featured', 'desc')
                ->latest()
                ->paginate(9)
                ->withQueryString();
        };

        return Inertia::render('cms/Public/Index', [
            'posts' => Inertia::defer($getPosts),
            'categories' => Inertia::defer(fn () => Cache::remember('cms_categories_all', 3600, fn () => CmsCategory::all())),
            'filters' => $request->only(['search', 'category']),
        ])->withViewData([
            'meta_title' => 'ព័ត៌មាន និងព្រឹត្តិការណ៍',
            'meta_description' => 'តាមដានព័ត៌មានថ្មីៗ និងព្រឹត្តិការណ៍សំខាន់ៗរបស់សាកលវិទ្យាល័យជាតិមានជ័យ។',
        ]);
    }

    public function show($year, $month, $day, $slug)
    {
        $post = Cache::remember("cms_post_show_{$year}_{$month}_{$day}_{$slug}", 3600, function () use ($slug) {
            return CmsPost::with(['user', 'images', 'category'])
                ->where('slug', $slug)
                ->where('status', 'published')
                ->firstOrFail();
        });

        return Inertia::render('cms/Public/Show', [
            'post' => $post,
            'seo' => [
                'title' => $post->title,
                'description' => Str::limit(strip_tags($post->content), 160),
                'image' => $post->featured_image ? asset('storage/'.$post->featured_image) : null,
            ],
            'relatedPosts' => Inertia::defer(fn () => CmsPost::where('status', 'published')
                ->where('id', '!=', $post->id)
                ->where(function ($q) use ($post) {
                    if ($post->category_id) {
                        $q->where('category_id', $post->category_id);
                    }
                })
                ->latest()
                ->take(3)
                ->get()),
        ])->withViewData([
            'meta_title' => $post->title,
            'meta_description' => Str::limit(strip_tags($post->content), 160),
            'meta_image' => $post->featured_image ? asset('storage/'.$post->featured_image) : null,
            'meta_type' => 'article',
            'seo_body' => '<h1>'.$post->title.'</h1>'.$post->content,

            // ---- អ្វីដែលគួរថែមថ្មី ----
            'meta_url' => request()->url(),                           // Link ផ្លូវការនៃទំព័រនេះ
            'meta_site_name' => config('app.name', 'NMU Portal'),           // ឈ្មោះទំព័រ Web ជារួម
            'meta_locale' => 'km_KH',                                    // កំណត់ភាសា (ខ្មែរ) សម្រាប់ Facebook
            'twitter_card' => 'summary_large_image',                      // ទម្រង់ Card របស់ Twitter (រូបធំ)

        ]);
    }
}

// ប៉ុន្តែ ចំពោះ withViewData() វាគឺជាផ្លូវវាងមួយ។ វានឹងបាញ់ទិន្នន័យទាំងនោះទៅកាន់ Blade Template មេ (app.blade.php) ដោយផ្ទាល់។
