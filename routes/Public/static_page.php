<?php
use Inertia\Inertia;

Route::get('/about', fn() => Inertia::render('Public/About')->withViewData([
    'meta_title' => 'អំពីយើង',
    'meta_description' => 'ស្វែងយល់បន្ថែមអំពីសាកលវិទ្យាល័យជាតិមានជ័យ ប្រវត្តិ បេសកកម្ម និងចក្ខុវិស័យរបស់យើង។',
]))->name('public.about');

Route::get('/contact', fn() => Inertia::render('Public/Contact')->withViewData([
    'meta_title' => 'ទំនាក់ទំនង',
    'meta_description' => 'ទំនាក់ទំនងមកកាន់សាកលវិទ្យាល័យជាតិមានជ័យ តាមរយៈអាសយដ្ឋាន លេខទូរស័ព្ទ ឬអ៊ីមែល។',
]))->name('public.contact');

Route::get('/services', fn() => Inertia::render('Public/Services')->withViewData([
    'meta_title' => 'សេវាកម្ម',
    'meta_description' => 'សេវាកម្មនានាដែលផ្ដល់ជូនដោយសាកលវិទ្យាល័យជាតិមានជ័យ។',
]))->name('public.services');

Route::get('/privacy-policy', fn() => Inertia::render('Public/Privacy')->withViewData([
    'meta_title' => 'គោលការណ៍ឯកជនភាព',
    'meta_description' => 'ស្វែងយល់អំពីការការពារទិន្នន័យ និងគោលការណ៍ឯកជនភាពរបស់យើង។',
]))->name('public.privacy');



Route::get('/theme/custom', fn() => Inertia::render('Theme/costom'));
