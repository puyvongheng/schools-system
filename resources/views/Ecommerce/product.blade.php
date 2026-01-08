@extends('app')

@section('title', $product->seo_title)
@section('meta_description', $product->seo_description)
@section('meta_keywords', $product->seo_keywords)

@section('head')
<meta property="og:title" content="{{ $product->seo_title }}">
<meta property="og:description" content="{{ $product->seo_description }}">
<meta property="og:image" content="{{ $product->image_url }}">
<meta property="og:url" content="{{ url()->current() }}">
@endsection

@section('content')
<product-page :product='@json($product)'></product-page>
@endsection
