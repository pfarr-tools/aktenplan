@extends('aktenplan.layout')

@section('content')
    <h1>Suche im Aktenplan</h1>

    <form class="search" method="GET" action="{{ url('/search') }}">
        <label for="q">Suchbegriff</label>
        <input type="search" id="q" name="q" value="{{ $search['query'] }}"
               placeholder="Aktenzeichen, Bezeichnung oder Stichwort">
        <button type="submit">Suchen</button>
    </form>

    @if($search['query'] === '')
        <p>Bitte gib einen Suchbegriff ein. Du kannst nach Aktenzeichen, Bezeichnungen und Stichworten suchen.</p>
    @elseif($search['total'] === 0)
        <p>Für „{{ $search['query'] }}“ wurden keine Aktenzeichen gefunden.</p>
        <p class="muted">Versuche einen kürzeren oder allgemeineren Suchbegriff.</p>
    @else
        <p>
            {{ $search['total'] }} Treffer für „{{ $search['query'] }}“,
            @if($search['total'] > $search['count'])
                davon {{ $search['count'] }} angezeigt.
            @else
                alle angezeigt.
            @endif
        </p>

        <table>
            <thead>
            <tr>
                <th scope="col">Aktenzeichen</th>
                <th scope="col">Bezeichnung und Kontext</th>
            </tr>
            </thead>
            <tbody>
            @foreach($search['results'] as $result)
                <tr>
                    <th scope="row"><a href="{{ $result['url'] }}">{{ $result['sign'] }}</a></th>
                    <td>
                        <a href="{{ $result['url'] }}">{{ $result['title'] }}</a>
                        <div class="muted">{{ implode(' › ', $result['path']) }}</div>
                        @if($result['keywords'])
                            <div class="muted">Stichworte: {{ implode(', ', $result['keywords']) }}</div>
                        @endif
                        @if($result['excerpt'] !== $result['title'])
                            <div class="muted">{{ $result['excerpt'] }}</div>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        @if($search['total'] > $search['count'])
            <p class="muted">
                Weitere Treffer über die
                <a href="{{ url('/search.json') }}?q={{ rawurlencode($search['query']) }}">JSON-Suche</a>
                mit einem höheren <code>limit</code>-Parameter.
            </p>
        @endif
    @endif
@endsection
