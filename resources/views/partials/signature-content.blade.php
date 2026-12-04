{{--
  Vollständiger, semantischer Fachinhalt für /az/{code}.

  Dieser Block steht in der initialen HTML-Antwort innerhalb von #app. Ohne
  JavaScript ist damit der gesamte Inhalt lesbar; nach dem Mounten ersetzt
  Vue den Inhalt von #app durch die bestehende interaktive Oberfläche.
  Es werden dieselben Daten ausgeliefert wie in der Inertia-App – keine
  crawler-spezifische Variante.
--}}
<main class="aktenplan-ssr container my-4" aria-labelledby="aktenplan-ssr-title">
    <article>
        <header>
            <nav aria-label="Hierarchischer Pfad">
                <ol class="breadcrumb">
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

            <h1 id="aktenplan-ssr-title">{{ $data['sign'] }} {{ $data['title'] }}</h1>

            <p>
                <a href="{{ $data['url'] }}" rel="canonical">Permanente Adresse dieses Aktenzeichens</a>
                · <a href="{{ $data['url'] }}.md">Markdown</a>
                · <a href="{{ $data['url'] }}.json">JSON</a>
                · <a href="{{ $data['url'] }}/subtree.md">Teilbaum als Markdown</a>
            </p>
        </header>

        <section aria-labelledby="aktenplan-ssr-facts">
            <h2 id="aktenplan-ssr-facts">Offizielle Angaben zum Aktenzeichen</h2>
            <dl class="row">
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
        </section>

        @foreach($data['official_sections'] as $section)
            <section aria-labelledby="aktenplan-ssr-official-{{ $loop->index }}">
                <h2 id="aktenplan-ssr-official-{{ $loop->index }}">{{ $section['label'] }}</h2>
                <ul>
                    @foreach($section['lines'] as $entry)
                        <li>{{ $entry }}</li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if(count($data['keywords']) > 0)
            <section aria-labelledby="aktenplan-ssr-keywords">
                <h2 id="aktenplan-ssr-keywords">Stichworte</h2>
                <ul>
                    @foreach($data['keywords'] as $keyword)
                        <li>{{ $keyword }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if(count($data['old_signatures']) > 0)
            <section aria-labelledby="aktenplan-ssr-old">
                <h2 id="aktenplan-ssr-old">Frühere Aktenzeichen und Querverweise</h2>
                <table class="table table-striped">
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
            </section>
        @endif

        <nav aria-label="Navigation im Aktenplan">
            @if(count($data['children']) > 0)
                <section aria-labelledby="aktenplan-ssr-children">
                    <h2 id="aktenplan-ssr-children">Untergeordnete Aktenzeichen</h2>
                    <ul>
                        @foreach($data['children'] as $child)
                            <li><a href="{{ $child['url'] }}">{{ $child['sign'] }} {{ $child['title'] }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if(count($data['descendants']) > 0)
                <details>
                    <summary>Alle untergeordneten Aktenzeichen ({{ count($data['descendants']) }})</summary>
                    <ul>
                        @foreach($data['descendants'] as $descendant)
                            <li>
                                <a href="{{ $descendant['url'] }}">{{ $descendant['sign'] }} {{ $descendant['title'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            <section aria-labelledby="aktenplan-ssr-index">
                <h2 id="aktenplan-ssr-index">Weitere Zugänge</h2>
                <ul>
                    <li><a href="{{ url('/az') }}">Hierarchischer Gesamtindex</a></li>
                    <li><a href="{{ url('/aktenplan.md') }}">Vollständiger Aktenplan als Markdown</a></li>
                    <li><a href="{{ url('/llms.txt') }}">Dokumentation für KI-Suche (llms.txt)</a></li>
                </ul>
            </section>
        </nav>

        <section aria-labelledby="aktenplan-ssr-source">
            <h2 id="aktenplan-ssr-source">Quelle und Versionsstand</h2>
            <p>Offizielle Quelle: {{ $data['source'] }}.</p>
            <p>Versionsstand: {{ $data['version'] }}.</p>
            <p class="text-muted">
                <strong>Redaktioneller Hinweis:</strong>
                Die fachlichen Angaben oben sind unverändert dem offiziellen Aktenplan entnommen.
                Die Strukturierung dieser Seite, die Navigation und die Erläuterungen zur
                Verwendung stammen von der Aktenplansuche und sind nicht Teil des offiziellen Aktenplans.
            </p>
        </section>
    </article>
</main>
