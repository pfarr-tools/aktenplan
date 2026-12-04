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
    <link rel="icon" href="/favicon-32x32.png" type="image/png">
    <style>
        :root { color-scheme: light; }
        body { margin: 0 auto; max-width: 64rem; padding: 1rem 1.25rem 3rem;
               font-family: -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
               line-height: 1.6; color: #212529; }
        h1, h2, h3 { line-height: 1.25; }
        a { color: #0d6efd; }
        nav.top { display: flex; flex-wrap: wrap; gap: 1rem; padding-bottom: .75rem;
                  margin-bottom: 1.5rem; border-bottom: 1px solid #dee2e6; }
        nav.top a { text-decoration: none; }
        nav.top a:hover { text-decoration: underline; }
        ul.tree { list-style: none; padding-left: 1.25rem; }
        ul.tree > li { margin: .15rem 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: .4rem .6rem; border-bottom: 1px solid #dee2e6; text-align: left; vertical-align: top; }
        .muted { color: #6c757d; font-size: .9em; }
        form.search { display: flex; gap: .5rem; flex-wrap: wrap; margin: 1rem 0 1.5rem; }
        form.search input[type=search] { flex: 1 1 20rem; padding: .5rem; font-size: 1rem; }
        form.search button { padding: .5rem 1rem; font-size: 1rem; }
        footer { margin-top: 2.5rem; padding-top: 1rem; border-top: 1px solid #dee2e6; }
    </style>
</head>
<body>
<nav class="top" aria-label="Hauptnavigation">
    <a href="{{ url('/') }}">Suche</a>
    <a href="{{ url('/az') }}">Aktenplan-Index</a>
    <a href="{{ url('/aktenplan.md') }}">Aktenplan (Markdown)</a>
    <a href="{{ url('/sitemap.xml') }}">Sitemap</a>
    <a href="{{ url('/llms.txt') }}">llms.txt</a>
</nav>
<main>
    @yield('content')
</main>
<footer>
    <p class="muted">
        Offizielle Quelle: {{ config('aktenplan.source') }}, Versionsstand {{ config('aktenplan.version') }}.
        Fachliche Inhalte stammen aus dem offiziellen Aktenplan; redaktionelle Ergänzungen
        dieser Website sind entsprechend gekennzeichnet.
    </p>
</footer>
</body>
</html>
