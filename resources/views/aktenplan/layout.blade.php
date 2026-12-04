<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'Aktenplan') }}</title>
    <meta name="description" content="{{ $pageDescription ?? config('aktenplan.description') }}">
    @if(isset($robots))
        <meta name="robots" content="{{ $robots }}">
    @endif
    @if(isset($canonicalUrl))
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $pageDescription ?? '' }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:locale" content="de_DE">
    @endif
    <meta http-equiv="content-Language" content="de">
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="app-body">
@include('partials.site-header')
<main class="app-main py-4 py-md-5">
    <div class="container app-container">
        @yield('content')
    </div>
</main>
@include('partials.site-footer')
</body>
</html>
