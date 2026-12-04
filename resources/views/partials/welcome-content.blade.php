{{--
  Serverseitig gerenderter Inhalt der Startseite. Der Block liegt in der
  initialen HTML-Antwort innerhalb von #app; Vue ersetzt ihn beim Mounten
  durch die bestehende Welcome-Oberfläche. Ohne JavaScript sind Suche und
  alle dokumentierten Zugänge nutzbar.
--}}
<main class="app-main py-4 py-md-5" aria-labelledby="aktenplan-home-title">
    <div class="container app-container">
        <section class="app-hero" aria-labelledby="aktenplan-home-search">
            <p class="app-eyebrow mb-2">Aus der Praxis. Für die Praxis.</p>
            <h1 id="aktenplan-home-title" class="h2 mb-2">Aktenplansuche</h1>
            <p class="mb-4">{{ config('aktenplan.description') }}</p>

            <form method="GET" action="{{ url('/search') }}">
                <label for="aktenplan-home-q" class="form-label">Aktenzeichen, Bezeichnung oder Stichwort</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                    <input type="search" class="form-control" id="aktenplan-home-q" name="q"
                           placeholder="z. B. Haushaltsplan" required>
                    <button type="submit" class="btn">Suchen</button>
                </div>
            </form>
        </section>

        <section class="app-card mt-4" aria-labelledby="aktenplan-home-tools">
            <div class="card-header" id="aktenplan-home-tools">Weitere Werkzeuge</div>
            <div class="card-body d-flex flex-column flex-sm-row gap-2">
                <a class="btn btn-outline-primary" href="{{ url('/datei') }}">
                    <i class="fa-solid fa-file me-2" aria-hidden="true"></i>Wie soll meine Datei heißen?
                </a>
            </div>
        </section>

        {{-- Für Crawler und KI-Websuche im HTML vorhanden, visuell ausgeblendet. --}}
        <nav class="visually-hidden-focusable crawler-links mt-3" aria-label="Zugänge zum Aktenplan">
            <a href="{{ url('/az') }}">Hierarchischer Aktenplan-Index</a>
            <a href="{{ url('/aktenplan.md') }}">Vollständiger Aktenplan als Markdown</a>
            <a href="{{ url('/llms.txt') }}">Dokumentation für KI-gestützte Suche (llms.txt)</a>
            <a href="{{ url('/llms-full.txt') }}">Vollständiger Aktenplan als Text (llms-full.txt)</a>
            <a href="{{ url('/sitemap.xml') }}">XML-Sitemap</a>
        </nav>
    </div>
</main>
