<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\cms\CmsPost;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index()
    {
        $staticUrls = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => '/news', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/about', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/services', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/privacy-policy', 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => '/majors-explorer', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/teachers-explorer', 'priority' => '0.8', 'changefreq' => 'weekly'],
        ];

        $posts = CmsPost::where('status', 'published')->latest()->get();

        return response()->view('sitemap', [
            'staticUrls' => $staticUrls,
            'posts' => $posts,
        ])->header('Content-Type', 'text/xml');
    }
}
