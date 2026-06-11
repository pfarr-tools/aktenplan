<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title inertia>{{ config('app.name', 'Aktenplan') }}</title>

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
          content="Aktenplan der Evangelischen Landeskirche in Württemberg"/>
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
            wsHost: '{{ config('broadcasting.connections.pusher.options.host') }}',
            wsPort: {{ config('broadcasting.connections.pusher.options.port') }},
            wssPort: {{ config('broadcasting.connections.pusher.options.port') }},
            forceTLS: {{ config('broadcasting.connections.pusher.options.scheme') === 'https' ? 'true' : 'false' }},
            encrypted: true,
        };
    </script>
    @routes
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased">
@inertia
</body>
</html>
