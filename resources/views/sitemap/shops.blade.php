<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach($shops as $shop)
    <url>
        <loc>{{ url('/shops/' . $shop->slug) }}</loc>
        <lastmod>{{ $shop->updated_at->toAtomString() }}</lastmod>

        @php
            $isNew = $shop->created_at->gt(now()->subDays(30));
            $isPopular = ($shop->sales_count ?? 0) > 100;
            
            $priority = ($isNew || $isPopular) ? '1.0' : '0.8';
        @endphp

        <changefreq>{{ ($isNew || $isPopular) ? 'daily' : 'weekly' }}</changefreq>
        <priority>{{ $priority }}</priority>
    </url>
    @endforeach
</urlset>



{{-- 

<?xml version="1.0" encoding="UTF-8"?>: ប្រាប់ថាជាហ្វាល XML និងប្រើ Font អក្សរយូនីកូដ (អាចអានអក្សរខ្មែរបាន)។


xmlns="http://www.sitemaps.org/...": ជាខ្នាតស្ដង់ដារ Sitemap ទូទៅ។
xmlns:image="...": បើក Option ពិសេសដើម្បីឱ្យ Google ចាប់យករូបភាពក្នុងវេបសាយបង។

xmlns:xhtml="...": បើក Option សម្រាប់វេបសាយដែលមានច្រើនភាសា (ដូចជា ខ្មែរ និង អង់គ្លេស)។


<loc> (Location):

តួនាទី: ជាអាសយដ្ឋាន URL ពេញរបស់ Page (ឧទាហរណ៍៖ https://koykoy.online/shop/puyvongheng)។


<lastmod> (Last Modification):

តួនាទី: ប្រាប់ Google ថា តើ Page ហ្នឹងបងកែប្រែចុងក្រោយនៅពេលណា? វានឹងធ្វើឱ្យ Google ដឹងថាមានទិន្នន័យថ្មីត្រូវមកមើល។


<changefreq> (Change Frequency):

តួនាទី: ប្រាប់ថា Page ហ្នឹងមានការផ្លាស់ប្តូរញឹកញាប់ប៉ុណ្ណា (រាល់ថ្ងៃ daily, រាល់សប្តាហ៍ weekly, ឬរាល់ខែ monthly)។


<priority>:

តួនាទី: កំណត់កម្រិតសំខាន់នៃ Page ធៀបនឹង Page ផ្សេងទៀតក្នុងវេបសាយ (ចាប់ពី 0.0 ដល់ 1.0)។ Page ឈ្មោះបង ឬទំព័រដើម គួរដាក់ 1.0។



<image:image>: ដុំព័ត៌មានរបស់រូបភាព។

<image:loc>: Link ទៅកាន់រូបភាពផ្ទាល់ (Path រូបភាពក្នុង Server បង)។

<image:caption>: ការពិពណ៌នាអំពីរូបភាព (ជួយឱ្យ Google យល់ថារូបហ្នឹងជារូបអី ឧទាហរណ៍៖ "រូបថតពុយវង្ស ហេង")។

 --}}