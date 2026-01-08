<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('partials.head.meta')
    @include('partials.head.pwa')
    @include('partials.head.seo')
    @include('partials.head.og')
    @include('partials.head.twitter')
    @include('partials.head.schema')
    @include('partials.head.assets')
</head>

<body class="font-inter antialiased bg-gray-50 text-slate-900">
    @inertia
</body>
</html>
