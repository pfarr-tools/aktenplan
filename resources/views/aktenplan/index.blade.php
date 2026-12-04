@extends('aktenplan.layout')

@section('content')
    <h1>Aktenplan – hierarchische Übersicht</h1>
    <p>
        Vollständige, ohne JavaScript lesbare Übersicht aller Aktenzeichen des
        Aktenplans der Evangelischen Landeskirche in Württemberg. Jedes
        Aktenzeichen verlinkt auf seine permanente Seite.
    </p>
    <p class="muted">
        Offizielle Quelle: {{ $source }}, Versionsstand {{ $version }}.
    </p>

    <form class="search" method="GET" action="{{ url('/search') }}">
        <label for="q">Suche im Aktenplan</label>
        <input type="search" id="q" name="q" placeholder="Aktenzeichen, Bezeichnung oder Stichwort">
        <button type="submit">Suchen</button>
    </form>

    <nav aria-label="Inhaltsverzeichnis des Aktenplans">
        @include('aktenplan.tree', ['nodes' => $nodes])
    </nav>
@endsection
