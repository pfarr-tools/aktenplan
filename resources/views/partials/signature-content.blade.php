{{--
  Vollständiger, semantischer Fachinhalt für /az/{code}.

  Dieser Block steht in der initialen HTML-Antwort innerhalb von #app. Ohne
  JavaScript ist damit der gesamte Inhalt lesbar; nach dem Mounten ersetzt
  Vue den Inhalt von #app durch die bestehende interaktive Oberfläche.
  Es werden dieselben Daten ausgeliefert wie in der Inertia-App – keine
  crawler-spezifische Variante.
--}}
<main class="app-main py-4 py-md-5" aria-labelledby="aktenplan-ssr-title">
    <div class="container app-container">
        <article class="d-flex flex-column gap-4">
            <header>
                <nav aria-label="Hierarchischer Pfad">
                    <ol class="breadcrumb crumb-list mb-3">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Aktenplansuche</a></li>
                        @foreach($data['path'] as $node)
                            <li class="breadcrumb-item @if($loop->last) active @endif"
                                @if($loop->last) aria-current="page" @endif>
                                @if($loop->last)
                                    {{ $node['sign'] }} {{ $node['title'] }}
                                @else
                                    <a href="{{ $node['url'] }}">{{ $node['sign'] }} {{ $node['title'] }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <p class="app-eyebrow mb-2">Aktenzeichen</p>
                <h1 id="aktenplan-ssr-title" class="h2 mb-3">{{ $data['sign'] }} {{ $data['title'] }}</h1>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="{{ $data['url'] }}" rel="canonical">
                        <i class="fa-solid fa-link me-1" aria-hidden="true"></i>Permanente Adresse
                    </a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ $data['url'] }}.md">Markdown</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ $data['url'] }}.json">JSON</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ $data['url'] }}/subtree.md">Teilbaum</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ url('/datei/'.$data['sign']) }}">Dateiname</a>
                </div>
            </header>

            <section class="app-card" aria-labelledby="aktenplan-ssr-facts">
                <div class="card-header" id="aktenplan-ssr-facts">Offizielle Angaben zum Aktenzeichen</div>
                <div class="card-body">
                    <dl class="row fact-list mb-0">
                        <dt class="col-sm-3">Aktenzeichen</dt>
                        <dd class="col-sm-9">{{ $data['sign'] }}</dd>
                        <dt class="col-sm-3">Offizielle Bezeichnung</dt>
                        <dd class="col-sm-9">{{ $data['title'] }}</dd>
                        @if($data['folder_path'])
                            <dt class="col-sm-3">Ablagepfad im Aktenplan</dt>
                            <dd class="col-sm-9">{{ $data['folder_path'] }}</dd>
                        @endif
                        @if($data['parent'])
                            <dt class="col-sm-3">Übergeordnetes Aktenzeichen</dt>
                            <dd class="col-sm-9">
                                <a href="{{ $data['parent']['url'] }}">
                                    {{ $data['parent']['sign'] }} {{ $data['parent']['title'] }}
                                </a>
                            </dd>
                        @endif
                        @foreach($data['additional_attributes'] as $attribute)
                            <dt class="col-sm-3">{{ $attribute['label'] }}</dt>
                            <dd class="col-sm-9">{{ $attribute['value'] }}</dd>
                        @endforeach
                    </dl>
                </div>
            </section>

            @foreach($data['official_sections'] as $section)
                <section class="app-card" aria-labelledby="aktenplan-ssr-official-{{ $loop->index }}">
                    <div class="card-header" id="aktenplan-ssr-official-{{ $loop->index }}">{{ $section['label'] }}</div>
                    <div class="card-body">
                        <ul class="mb-0">
                            @foreach($section['lines'] as $entry)
                                <li>{{ $entry }}</li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endforeach

            @if(count($data['keywords']) > 0)
                <section class="app-card" aria-labelledby="aktenplan-ssr-keywords">
                    <div class="card-header" id="aktenplan-ssr-keywords">Stichworte</div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @foreach($data['keywords'] as $keyword)
                            <span class="badge text-bg-light border fw-normal">{{ $keyword }}</span>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(count($data['old_signatures']) > 0)
                <section class="app-card" aria-labelledby="aktenplan-ssr-old">
                    <div class="card-header" id="aktenplan-ssr-old">Frühere Aktenzeichen und Querverweise</div>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                            <tr>
                                <th scope="col">Aktenzeichen</th>
                                <th scope="col">Bezeichnung</th>
                                <th scope="col">Ablagepfad</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($data['old_signatures'] as $old)
                                <tr>
                                    <td>{{ $old['sign'] }}</td>
                                    <td>{{ $old['title'] }}</td>
                                    <td>{{ $old['folder_path'] }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if(count($data['children']) > 0 || count($data['descendants']) > 0)
                <section class="app-card" aria-labelledby="aktenplan-ssr-children">
                    <div class="card-header" id="aktenplan-ssr-children">Navigation im Aktenplan</div>
                    <div class="card-body">
                        @if(count($data['children']) > 0)
                            <h2 class="h6">Untergeordnete Aktenzeichen</h2>
                            <ul class="mb-3">
                                @foreach($data['children'] as $child)
                                    <li><a href="{{ $child['url'] }}">{{ $child['sign'] }} {{ $child['title'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif

                        @if(count($data['descendants']) > 0)
                            <details>
                                <summary class="fw-semibold">Alle untergeordneten Aktenzeichen ({{ count($data['descendants']) }})</summary>
                                <ul class="mt-3 mb-0">
                                    @foreach($data['descendants'] as $descendant)
                                        <li>
                                            <a href="{{ $descendant['url'] }}">{{ $descendant['sign'] }} {{ $descendant['title'] }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Index- und Exportdienste bleiben für Crawler im HTML, sind aber ausgeblendet. --}}
            <nav class="visually-hidden-focusable crawler-links" aria-label="Weitere Zugänge">
                <a href="{{ url('/az') }}">Hierarchischer Gesamtindex</a>
                <a href="{{ url('/aktenplan.md') }}">Vollständiger Aktenplan als Markdown</a>
                <a href="{{ url('/llms.txt') }}">Dokumentation für KI-Suche (llms.txt)</a>
            </nav>

            <section class="app-card" aria-labelledby="aktenplan-ssr-source">
                <div class="card-header" id="aktenplan-ssr-source">Quelle und Versionsstand</div>
                <div class="card-body">
                    <p class="mb-1">Offizielle Quelle: {{ $data['source'] }}.</p>
                    <p class="mb-3">Versionsstand: {{ $data['version'] }}.</p>
                    <p class="text-muted small mb-0">
                        <strong>Redaktioneller Hinweis:</strong>
                        Die fachlichen Angaben oben sind unverändert dem offiziellen Aktenplan entnommen.
                        Die Strukturierung dieser Seite, die Navigation und die Erläuterungen zur
                        Verwendung stammen von der Aktenplansuche und sind nicht Teil des offiziellen Aktenplans.
                    </p>
                </div>
            </section>
        </article>
    </div>
</main>
