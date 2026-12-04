@extends('aktenplan.layout')

@section('content')
    <div class="d-flex flex-column gap-4">
        <section class="app-hero" aria-labelledby="aktenplan-search-title">
            <p class="app-eyebrow mb-2">Aktenplansuche</p>
            <h1 id="aktenplan-search-title" class="h2 mb-4">Suche im Aktenplan</h1>
            <form class="search" method="GET" action="{{ url('/search') }}">
                <label for="q" class="form-label">Suchbegriff</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                    <input type="search" class="form-control" id="q" name="q"
                           value="{{ $search['query'] }}"
                           placeholder="Aktenzeichen, Bezeichnung oder Stichwort">
                    <button class="btn" type="submit">Suchen</button>
                </div>
            </form>
        </section>

        @if($search['query'] === '')
            <div class="alert alert-info mb-0" role="status">
                <i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>
                Bitte gib einen Suchbegriff ein. Du kannst nach Aktenzeichen, Bezeichnungen und Stichworten suchen.
            </div>
        @elseif($search['total'] === 0)
            <div class="app-card">
                <div class="card-body py-5 text-center">
                    <i class="fa-solid fa-magnifying-glass fa-2x text-body-secondary mb-3" aria-hidden="true"></i>
                    <h2 class="h5">Keine Treffer</h2>
                    <p class="mb-1">Für „{{ $search['query'] }}“ wurden keine Aktenzeichen gefunden.</p>
                    <p class="text-muted small mb-0">Versuche einen kürzeren oder allgemeineren Suchbegriff.</p>
                </div>
            </div>
        @else
            <section class="app-card" aria-labelledby="aktenplan-results-title">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span id="aktenplan-results-title">Suchergebnisse</span>
                    <span class="badge text-bg-secondary fw-normal">
                        {{ $search['total'] }} Treffer
                        @if($search['total'] > $search['count'])
                            · {{ $search['count'] }} angezeigt
                        @endif
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover result-table mb-0">
                        <thead>
                        <tr>
                            <th scope="col">Aktenzeichen</th>
                            <th scope="col">Bezeichnung und Kontext</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($search['results'] as $result)
                            <tr>
                                <th scope="row" class="text-nowrap"><a href="{{ $result['url'] }}">{{ $result['sign'] }}</a></th>
                                <td>
                                    <a href="{{ $result['url'] }}" class="fw-semibold text-decoration-none">{{ $result['title'] }}</a>
                                    <div class="text-muted small">{{ implode(' › ', $result['path']) }}</div>
                                    @if($result['keywords'])
                                        <div class="mt-1">
                                            @foreach($result['keywords'] as $keyword)
                                                <span class="badge text-bg-light border fw-normal">{{ $keyword }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($result['excerpt'] !== $result['title'])
                                        <div class="text-muted small mt-1">{{ $result['excerpt'] }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if($search['total'] > $search['count'])
                <p class="text-muted small mb-0">
                    Weitere Treffer über die
                    <a href="{{ url('/search.json') }}?q={{ rawurlencode($search['query']) }}">JSON-Suche</a>
                    mit einem höheren <code>limit</code>-Parameter.
                </p>
            @endif
        @endif
    </div>
@endsection
