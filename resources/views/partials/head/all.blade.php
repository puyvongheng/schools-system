@php
    use Illuminate\Support\Str;
    $brand = 'សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)';
    $title = isset($meta_title)
        ? Str::limit("$meta_title - $brand", 60)
        : "$brand | គ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ";

    // ៣. រៀបចំ Description (ប្រវែងល្អបំផុតក្រោម ១៦០ តួអក្សរសម្រាប់ Google)
    $default_description =
        'សាកលវិទ្យាល័យជាតិមានជ័យ (National Meanchey University - NMU) គឺជាគ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ ផ្ដល់ជូនការបណ្ដុះបណ្ដាលកម្រិតបរិញ្ញាបត្ររង បរិញ្ញាបត្រ និងបរិញ្ញាបត្រជាន់ខ្ពស់ ប្រកបដោយគុណភាព និងសមត្ថភាពខ្ពស់។';
    $description = Str::limit(strip_tags($meta_description ?? $default_description), 160);

    $default_keywords =
        'NMU, សាកលវិទ្យាល័យជាតិមានជ័យ, National Meanchey University, Meanchey University, Banteay Meanchey University, សាកលវិទ្យាល័យនៅកម្ពុជា, ការអប់រំនៅកម្ពុជា, Higher Education Cambodia, University in Banteay Meanchey, ជាតិមានជ័យ, និស្សិត NMU, ចុះឈ្មោះចូលរៀន NMU, រៀនថ្នាក់បរិញ្ញាបត្រ, អាហារូបករណ៍, សាកលវិទ្យាល័យរដ្ឋ, សាលារៀននៅបន្ទាយមានជ័យ, ព័ត៌មាននិស្សិត, ចុះឈ្មោះរៀនអនឡាញ, សកលវិទ្យាល័យជាតិមានជ័យ, សាលា NMU';
    $keywords = $meta_keywords ?? $default_keywords;

    $url = url()->current();
    $baseUrl = url('/');
    $logoUrl = asset('/img/logo/logo.png');
    $faviconUrl = asset('/img/logo/Favicon.png');
    $image = $meta_image ?? $logoUrl;
    $type = $meta_type ?? 'website';

    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollegeOrUniversity',
                '@id' => $baseUrl . '#university',
                'name' => 'សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)',
                'alternateName' => ['National Meanchey University', 'NMU', 'Meanchey University'],
                'legalName' => 'សាកលវិទ្យាល័យជាតិមានជ័យ',
                'url' => $baseUrl,
                'description' => $description,
                'logo' => [
                    '@type' => 'ImageObject',
                    '@id' => $baseUrl . '#logo',
                    'url' => $logoUrl,
                    'width' => '512',
                    'height' => '512',
                    'caption' => 'NMU Logo',
                ],
                'image' => [
                    '@type' => 'ImageObject',
                    'url' => $image,
                    'width' => '1200',
                    'height' => '630',
                ],
                'parentOrganization' => [
                    '@type' => 'GovernmentOrganization',
                    'name' => 'Ministry of Education, Youth and Sport',
                    'url' => 'https://www.moeys.gov.kh',
                ],
                'foundingDate' => '2008',
                'funder' => [
                    '@type' => 'Organization',
                    'name' => 'Royal Government of Cambodia',
                ],
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'National Road 5',
                    'addressLocality' => 'Serei Saophoan',
                    'addressRegion' => 'Banteay Meanchey',
                    'postalCode' => '01202',
                    'addressCountry' => 'KH',
                ],
                'geo' => [
                    '@type' => 'GeoCoordinates',
                    'latitude' => '13.5859',
                    'longitude' => '102.9734',
                ],
                'contactPoint' => [
                    [
                        '@type' => 'ContactPoint',
                        'telephone' => '+855-12-345-678',
                        'contactType' => 'admissions',
                        'email' => 'admissions@nmu.edu.kh',
                        'areaServed' => 'KH',
                        'availableLanguage' => ['Khmer', 'English'],
                    ],
                    [
                        '@type' => 'ContactPoint',
                        'telephone' => '+855-54-958-888',
                        'contactType' => 'technical support',
                        'email' => 'it@nmu.edu.kh',
                        'areaServed' => 'KH',
                        'availableLanguage' => ['Khmer', 'English'],
                    ],
                ],
                'knowsAbout' => [
                    'Higher Education',
                    'Agricultural Science',
                    'Information Technology',
                    'Business Administration',
                    'Social Sciences',
                    'Pedagogy',
                ],
                'sameAs' => [
                    'https://www.facebook.com/nmu.edu.kh',
                    'https://www.youtube.com/@nmu_edu',
                    'https://www.linkedin.com/school/national-meanchey-university/',
                ],
                'hasOfferCatalog' => [
                    '@type' => 'OfferCatalog',
                    'name' => 'Academic Faculties',
                    'itemListElement' => [
                        ['@type' => 'OfferCatalog', 'name' => 'Faculty of Science and Technology'],
                        ['@type' => 'OfferCatalog', 'name' => 'Faculty of Agriculture and Food Processing'],
                        ['@type' => 'OfferCatalog', 'name' => 'Faculty of Management and Business Administration'],
                        ['@type' => 'OfferCatalog', 'name' => 'Faculty of Social Science and Humanities'],
                        ['@type' => 'OfferCatalog', 'name' => 'Faculty of Education'],
                    ],
                ],
                'educationalLevel' => 'Higher Education',
                'areaServed' => [
                    '@type' => 'AdministrativeArea',
                    'name' => 'Cambodia',
                ],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $url,
                ],
                'potentialAction' => [
                    '@type' => 'RegisterAction',
                    'target' => url('/register'),
                    'name' => 'Enroll Now',
                ],
                'award' => 'Leading Public University in Banteay Meanchey',
                'copyrightHolder' => ['@id' => $baseUrl . '#university'],
                'copyrightYear' => date('Y'),
                'accessibilityAPI' => 'ARIA',
                'accessibilityControl' => ['fullKeyboardControl', 'fullMouseControl'],
                'accessibilityFeature' => [
                    'alternativeText',
                    'displayTransformability',
                    'readingOrder',
                    'tableOfContents',
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'តើសាកលវិទ្យាល័យជាតិមានជ័យស្ថិតនៅទីណា?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' =>
                                'សាកលវិទ្យាល័យជាតិមានជ័យ ស្ថិតនៅតាមបណ្ដោយផ្លូវជាតិលេខ ៥ ក្រុងសិរីសោភ័ណ ខេត្តបន្ទាយមានជ័យ។',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'How to apply for admission at NMU?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' =>
                                'Students can apply for admission directly at the university campus or through the online portal during the enrollment period.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'តើ NMU មានមហាវិទ្យាល័យអ្វីខ្លះ?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' =>
                                'NMU មានមហាវិទ្យាល័យចំនួន ៥ រួមមាន វិទ្យាសាស្ត្រ និងបច្ចេកវិទ្យា, កសិកម្ម និងកែច្នៃអាហារ, គ្រប់គ្រងធុរកិច្ច, វិទ្យាសាស្ត្រសង្គម និងមនុស្សសាស្ត្រ និងអប់រំ។',
                        ],
                    ],
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $baseUrl . '#website',
                'url' => $baseUrl,
                'name' => 'National Meanchey University',
                'description' => $description,
                'publisher' => ['@id' => $baseUrl . '#university'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => $baseUrl . '/search?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => $baseUrl,
                    ],
                ],
            ],
            [
                '@type' => 'ItemList',
                'name' => 'Main Navigation',
                'itemListElement' => [
                    ['@type' => 'SiteNavigationElement', 'position' => 1, 'name' => 'About Us', 'url' => url('/about')],
                    [
                        '@type' => 'SiteNavigationElement',
                        'position' => 2,
                        'name' => 'Academics',
                        'url' => url('/academics'),
                    ],
                    [
                        '@type' => 'SiteNavigationElement',
                        'position' => 3,
                        'name' => 'Admissions',
                        'url' => url('/admissions'),
                    ],
                    [
                        '@type' => 'SiteNavigationElement',
                        'position' => 4,
                        'name' => 'Contact',
                        'url' => url('/contact'),
                    ],
                ],
            ],
            [
                '@type' => 'Speakable',
                'xpath' => ['/html/head/title', '/html/head/meta[@name="description"]/@content'],
            ],
        ],
    ];
@endphp




<!-- Basic Meta Tags -->
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- DNS Prefetch & Preconnect (Performance) -->
<!-- <link rel="dns-prefetch" href="//fonts.googleapis.com"> -->
<link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

<!-- Preload Critical Assets (Logo & Favicon) for Faster Indexing -->
<link rel="preload" as="image" href="{{ $logoUrl }}" type="image/png">

<!-- Primary SEO Meta Tags -->
<title inertia>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="keywords" content="{{ $keywords }}">
<meta name="author" content="National Meanchey University">
<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<link rel="canonical" href="{{ $url }}">

<!-- Site Verifications -->
<meta name="google-site-verification" content="ADD_YOUR_CODE_HERE">
<meta name="msvalidate.01" content="ADD_YOUR_CODE_HERE">
<meta name="p:domain_verify" content="ADD_YOUR_CODE_HERE">

<!-- Language Alternates -->
<link rel="alternate" hreflang="km-KH" href="{{ $url }}">
<link rel="alternate" hreflang="en-US" href="{{ $url }}">
<link rel="alternate" hreflang="x-default" href="{{ $url }}">

<!-- Geo Tags for Local SEO -->
<meta name="geo.region" content="KH-1">
<meta name="geo.placename" content="Serei Saophoan">
<meta name="geo.position" content="13.5859;102.9734">
<meta name="ICBM" content="13.5859, 102.9734">

<!-- Open Graph / Facebook -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="National Meanchey University">
<meta property="og:url" content="{{ $url }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:secure_url" content="{{ $image }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="km_KH">
<meta property="og:locale:alternate" content="en_US">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@nmu_edu">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
<meta name="twitter:app:name:iphone" content="NMU Portal">
<meta name="twitter:app:name:googleplay" content="NMU Portal">
<meta name="twitter:app:id:googleplay" content="kh.edu.nmu.portal">

<!-- Utilities & Security Policies -->
<meta name="referrer" content="no-referrer-when-downgrade">
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
<meta name="HandheldFriendly" content="true">

<!-- Structured Data (Combined Schema Graph) -->
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>

<!-- CSS Assets & Icons -->
{{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> --}}
<link rel="icon" type="image/png" href="{{ $faviconUrl }}">
<link rel="shortcut icon" href="{{ $faviconUrl }}">
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#ffffff">

@routes
@vite(['resources/css/app.css', 'resources/js/app.js'])
@inertiaHead
