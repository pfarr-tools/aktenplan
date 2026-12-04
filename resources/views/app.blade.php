<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title @if(!isset($pageTitle)) inertia @endif>{{ $pageTitle ?? config('app.name', 'Aktenplan') }}</title>

    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">

    <meta http-equiv="content-Type" content="text/html; utf-8"/>
    <meta name="robots" content="INDEX,FOLLOW"/>
    <meta http-equiv="content-Language" content="de"/>
    <meta name="description"
          content="{{ $pageDescription ?? 'Aktenplan der Evangelischen Landeskirche in Württemberg' }}"/>
    @if(isset($canonicalUrl))
        <link rel="canonical" href="{{ $canonicalUrl }}"/>
        <meta property="og:type" content="website"/>
        <meta property="og:title" content="{{ $pageTitle ?? config('app.name', 'Aktenplan') }}"/>
        <meta property="og:description" content="{{ $pageDescription ?? '' }}"/>
        <meta property="og:url" content="{{ $canonicalUrl }}"/>
        <meta property="og:locale" content="de_DE"/>
    @endif
    @if(isset($jsonLd))
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
    <meta name="keywords" content="pfarrer,pfarrerin,aktenplan,landeskirche,evangelisch,württemberg,pfarr.tools"/>
    <meta name="author" content="Christoph Fischer"/>
    <meta name="publisher" content="pfarr.tools"/>
    <meta name="copyright" content="Christoph Fischer"/>
    <meta http-equiv="Reply-to" content="chris@toph.de"/>

    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="app-body">
@include('partials.site-header')
@if(isset($ssrHtml))
    {{-- Vollständiger Fachinhalt in der initialen Antwort. Vue ersetzt den Inhalt von #app beim Mounten. --}}
    <div id="app" data-page="{{ json_encode($page) }}">{!! $ssrHtml !!}</div>
@else
    @inertia
@endif
@include('partials.site-footer')
</body>
</html>
