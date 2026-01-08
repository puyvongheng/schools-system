<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml">

    @foreach ($pages as $page)
    <url>
        <loc>{{ url($page['url']) }}</loc>
        <lastmod>{{ now()->toAtomString() }}</lastmod>
        <changefreq>{{ $page['changefreq'] }}</changefreq>
        <priority>{{ $page['priority'] }}</priority>
        
        {{-- ប្រាប់ Google ថាវេបសាយបងមានភាសាខ្មែរ (SEO Friendly) --}}
        <xhtml:link rel="alternate" hreflang="km" href="{{ url($page['url']) }}"/>
    </url>
    @endforeach

</urlset>