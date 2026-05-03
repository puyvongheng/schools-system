@php
use Illuminate\Support\Str;

$title = $meta_title ?? config('app.name');
$description = Str::limit(strip_tags($meta_description ?? 'The best products at the best prices.'), 160);
$url = url()->current();
@endphp

<title inertia>{{ $title }}</title>

<meta name="description" content="{{ $description }}">
<meta name="robots" content="index, follow">
<link rel="canonical" href="{{ $url }}">
