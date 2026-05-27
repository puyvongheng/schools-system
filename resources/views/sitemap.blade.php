<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    @foreach ($staticUrls as $url)
        <url>
            <loc>{{ url($url['loc']) }}</loc>
            <lastmod>{{ now()->toAtomString() }}</lastmod>
            <changefreq>{{ $url['changefreq'] }}</changefreq>
            <priority>{{ $url['priority'] }}</priority>
        </url>
    @endforeach

    @foreach ($posts as $post)
        <url>
            <loc>{{ url('/' . $post->created_at->format('Y/m/d') . '/' . $post->slug) }}</loc>
            <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.8</priority>
            @if($post->featured_image)
            <image:image>
                <image:loc>{{ asset('storage/' . $post->featured_image) }}</image:loc>
                <image:title>{{ htmlspecialchars($post->title) }}</image:title>
            </image:image>
            @endif
        </url>
    @endforeach
</urlset>
