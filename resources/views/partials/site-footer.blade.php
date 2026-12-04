{{--
  Gemeinsame Fußzeile für alle Seiten. Die Index- und Export-Links bleiben
  im HTML erhalten (u. a. für AI-Websuche und Crawler), werden aber visuell
  ausgeblendet. Beim Fokussieren mit der Tastatur werden sie sichtbar.
--}}
<footer class="app-footer py-4">
    <div class="container app-container">
        <div class="row gy-2 align-items-start">
            <div class="col-md-8">
                <p class="mb-1">
                    Offizielle Quelle: {{ config('aktenplan.source') }},
                    Versionsstand {{ config('aktenplan.version') }}.
                </p>
                <p class="mb-0">
                    Fachliche Inhalte stammen aus dem offiziellen Aktenplan;
                    redaktionelle Ergänzungen dieser Website sind gekennzeichnet.
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <p class="mb-1">
                    <a href="https://pfarr.tools" target="_blank" rel="noopener">pfarr.tools</a>
                    · <a href="https://codeberg.org/pfarr.tools/aktenplan" target="_blank" rel="noopener">Quellcode</a>
                </p>
                <p class="mb-0">
                    <a href="https://www.gnu.org/licenses/gpl-3.0.de.html" target="_blank" rel="noopener">GPL 3.0</a>
                    · © {{ date('Y') }} Christoph Fischer
                </p>
            </div>
        </div>

        <nav class="visually-hidden-focusable crawler-links" aria-label="Zugänge zum Aktenplan für Suchmaschinen und KI">
            <a href="{{ url('/') }}">Aktenplansuche</a>
            <a href="{{ url('/search') }}">Suchseite ohne JavaScript</a>
            <a href="{{ url('/az') }}">Hierarchischer Aktenplan-Index</a>
            <a href="{{ url('/aktenplan.md') }}">Aktenplan als Markdown</a>
            <a href="{{ url('/llms.txt') }}">Dokumentation für KI-gestützte Suche</a>
            <a href="{{ url('/llms-full.txt') }}">Vollständiger Aktenplan als Text</a>
            <a href="{{ url('/sitemap.xml') }}">XML-Sitemap</a>
        </nav>
    </div>
</footer>
