@extends('aktenplan.layout')

@section('content')
    <div class="d-flex flex-column gap-4">
        <section class="app-hero" aria-labelledby="aktenplan-index-title">
            <p class="app-eyebrow mb-2">Evangelische Landeskirche in Württemberg</p>
            <h1 id="aktenplan-index-title" class="h2 mb-2">Aktenplan – hierarchische Übersicht</h1>
            <p class="mb-4">
                Vollständige, ohne JavaScript lesbare Übersicht aller Aktenzeichen des Aktenplans.
                Jedes Aktenzeichen verlinkt auf seine permanente Seite.
            </p>
            <form class="search" method="GET" action="{{ url('/search') }}">
                <label for="q" class="form-label">Suche im Aktenplan</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                    <input type="search" class="form-control" id="q" name="q"
                           placeholder="Aktenzeichen, Bezeichnung oder Stichwort">
                    <button class="btn" type="submit">Suchen</button>
                </div>
            </form>
        </section>

        <section class="app-card" aria-labelledby="aktenplan-tree-title">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span id="aktenplan-tree-title">Hierarchischer Index</span>
                <span class="badge text-bg-secondary fw-normal">Ohne JavaScript lesbar</span>
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    Offizielle Quelle: {{ $source }}, Versionsstand {{ $version }}.
                </p>
                <nav aria-label="Inhaltsverzeichnis des Aktenplans">
                    @include('aktenplan.tree', ['nodes' => $nodes])
                </nav>
            </div>
        </section>
    </div>
@endsection
