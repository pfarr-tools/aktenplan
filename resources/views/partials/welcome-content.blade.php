{{--
  Serverseitig gerenderter Inhalt der Startseite. Der Block liegt in der
  initialen HTML-Antwort innerhalb von #app; Vue ersetzt ihn beim Mounten
  durch die bestehende Welcome-Oberfläche. Ohne JavaScript sind Suche und
  alle dokumentierten Zugänge nutzbar.
--}}
<main class="aktenplan-home container my-4" aria-labelledby="aktenplan-home-title">
    <header>
        <h1 id="aktenplan-home-title">Aktenplansuche</h1>
        <p>{{ config('aktenplan.description') }}</p>
    </header>

    <section aria-labelledby="aktenplan-home-search">
        <h2 id="aktenplan-home-search">Suche im Aktenplan</h2>
        <form method="GET" action="{{ url('/search') }}">
            <label for="aktenplan-home-q">Aktenzeichen, Bezeichnung oder Stichwort</label>
            <input type="search" id="aktenplan-home-q" name="q" placeholder="z. B. Haushaltsplan" required>
            <button type="submit">Suchen</button>
        </form>
    </section>

    <nav aria-label="Zugänge zum Aktenplan">
        <h2>Weitere Zugänge</h2>
        <ul>
            <li><a href="{{ url('/az') }}">Hierarchischer Aktenplan-Index</a></li>
            <li><a href="{{ url('/aktenplan.md') }}">Vollständiger Aktenplan als Markdown</a></li>
            <li><a href="{{ url('/llms.txt') }}">Dokumentation für KI-gestützte Suche (llms.txt)</a></li>
            <li><a href="{{ url('/llms-full.txt') }}">Vollständiger Aktenplan als Text (llms-full.txt)</a></li>
            <li><a href="{{ url('/sitemap.xml') }}">XML-Sitemap</a></li>
        </ul>
    </nav>

    <footer>
        <p>
            Offizielle Quelle: {{ config('aktenplan.source') }},
            Versionsstand {{ config('aktenplan.version') }}.
            Die Strukturierung dieser Seite ist ein redaktioneller Hinweis der Aktenplansuche.
        </p>
    </footer>
</main>
