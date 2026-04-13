<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Moul&family=Noto+Sans+Khmer:wght@300;400&family=Kantumruy+Pro:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* Critical CSS to prevent LCP delay */
    .font-moul { font-family: 'Moul', cursive !important; }
</style>
<link rel="icon" type="image/png" href="{{ asset('img/logo/logo.png') }}">
<link rel="shortcut icon" href="{{ asset('img/logo/logo.png') }}">

@routes
@vite(['resources/css/app.css', 'resources/js/app.js'])
@inertiaHead
