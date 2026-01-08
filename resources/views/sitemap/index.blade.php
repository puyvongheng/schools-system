<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  
    {{-- រាយបញ្ជី Sitemap សម្រាប់ហាង --}}
    @for ($i = 1; $i <= $shopPages; $i++)
    <sitemap>
        <loc>{{ url("/sitemap-shops-{$i}.xml") }}</loc>
        <lastmod>{{ now()->toAtomString() }}</lastmod>
    </sitemap>
    @endfor

    {{-- រាយបញ្ជី Sitemap សម្រាប់ផលិតផល --}}
    @for ($i = 1; $i <= $productPages; $i++)
    <sitemap>
        <loc>{{ url("/sitemap-products-{$i}.xml") }}</loc>
        <lastmod>{{ now()->toAtomString() }}</lastmod>
    </sitemap>
    @endfor


    {{-- 3. បន្ថែម Sitemap សម្រាប់ព័ត៌មានទូទៅ (Static Pages) បើមាន --}}
    <sitemap>
        <loc>{{ url("/sitemap-general.xml") }}</loc>
        <lastmod>{{ now()->toAtomString() }}</lastmod>
    </sitemap>


</sitemapindex>