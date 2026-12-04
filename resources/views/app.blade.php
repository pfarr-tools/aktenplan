<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title @if(!isset($pageTitle)) inertia @endif>{{ $pageTitle ?? config('app.name', 'Aktenplan') }}</title>

    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <!-- Google fonts-->
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,700" rel="stylesheet" type="text/css"/>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700,400italic,700italic" rel="stylesheet"
          type="text/css"/>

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

    <!-- Scripts -->
    <script>
        window.EchoConfig = {
            broadcaster: 'pusher',
            key: '{{ config('broadcasting.connections.pusher.key') }}',
            cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
            wsHost: '{{ config('broadcasting.connections.pusher.options.client_host') }}',
            wsPort: {{ config('broadcasting.connections.pusher.options.client_port') }},
            wssPort: {{ config('broadcasting.connections.pusher.options.client_port') }},
            forceTLS: {{ config('broadcasting.connections.pusher.options.scheme') === 'https' ? 'true' : 'false' }},
            encrypted: true,
        };
    </script>
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased">
@if(isset($ssrHtml))
    {{-- Vollständiger Fachinhalt in der initialen Antwort. Vue ersetzt den Inhalt von #app beim Mounten. --}}
    <div id="app" data-page="{{ json_encode($page) }}">{!! $ssrHtml !!}</div>
@else
    @inertia
@endif
</body>
</html>
