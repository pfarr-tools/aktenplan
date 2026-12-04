<p align="center"><a href="https://aktenplan.pfarr.tools" target="_blank"><img src="https://aktenplan.pfarr.tools/img/logo/logo.png" width="400" alt="Logo der Pfarrstellenkarte"></a></p>

## Aktenplansuche

Die Aktenplansuche macht den Aktenplan der [Evangelischen Landeskirche in Württemberg](https://www.elk-wue.de)
durchsuchbar und erlaubt den Druck von Ordnerrücken und Etiketten zu einzelnen Aktenzeichen. 
Die dazu benötigten Daten werden von der Seite der Landeskirche übernommen.

## Entwicklung mit Docker

Voraussetzungen sind Docker Engine und Docker Compose. Die lokale Umgebung
verwendet PHP-FPM, MariaDB, Caddy, Vite, Soketi für Upload-Fortschritt,
Mailpit sowie einen Queue-Worker und den Laravel-Scheduler.

    git clone https://github.com/pfarr-tools/aktenplan.git
    cd aktenplan
    ./aktenplan bootstrap

Der Bootstrap legt `.env` an, falls die Datei fehlt, baut die Images, startet
die Dienste, erzeugt einen Anwendungsschlüssel und führt die Migrationen aus.
Die Anwendung ist danach unter <http://localhost:8080> erreichbar. Mailpit
steht unter <http://localhost:8025> bereit.

Wichtige Befehle:

| Befehl | Funktion |
|---|---|
| `./aktenplan up` | Entwicklungsdienste starten |
| `./aktenplan down` | Entwicklungsdienste stoppen |
| `./aktenplan status` | Status anzeigen |
| `./aktenplan logs [Dienst]` | Logs verfolgen |
| `./aktenplan artisan <Befehl>` | Artisan im App-Container ausführen |
| `./aktenplan composer <Befehl>` | Composer im App-Container ausführen |
| `./aktenplan npm <Befehl>` | npm im Node-Container ausführen |
| `./aktenplan test` | Tests mit SQLite im Speicher ausführen |

`APP_PORT`, `VITE_PORT`, `VITE_HOST`, `FORWARD_DB_PORT`,
`FORWARD_WEBSOCKET_PORT` und `FORWARD_MAILPIT_PORT` können in `.env` angepasst
werden.

## Produktion mit Docker

`compose.production.yaml` baut ein Produktionsimage und startet PHP-FPM,
Caddy, MariaDB, Queue-Worker und Scheduler. Vor dem ersten Start müssen `.env`
mindestens `APP_KEY`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` und ein
eigenständiges `DB_ROOT_PASSWORD` enthalten. Beim Umzug wird die bestehende
Datenbank in das persistente Compose-Volume übertragen.

    ./aktenplan prod install

Der Caddy-Port ist standardmäßig nur an `127.0.0.1:8080` gebunden und kann
von einem vorhandenen TLS-Reverse-Proxy angesprochen werden. `APP_PORT` ändert
diesen Port. Die Datenbank und Dateien unter `storage/` bleiben persistent.
Vor dem Wechsel einer bestehenden Installation müssen die Datenbank und die
benötigten Dateien aus `storage/app/` (insbesondere `ap.txt`, `ap22.txt`,
generierte Labels und Uploads) sowie `aktenplan.xlsm` in die Docker-Installation
übernommen werden; das wird nicht automatisch importiert. Die Installations-
und Updatebefehle brechen ab, wenn die Arbeitsmappe oder eine der beiden
Ordnerlisten fehlt.

Für ein Update:

    ./aktenplan prod update

Weitere Produktionsbefehle sind `./aktenplan prod status`, `logs`, `artisan`
und `down`. Produktionsbefehle verwenden ausschließlich
`compose.production.yaml`.

## Backend

Im Backend stellt die Pfarrstellenkarte eine Reihe von CLI-Befehlen für verschiedenen Funktionen bereit:

| *Befehl*                       | *Funktion*                                                                                                                                             |
|--------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------| 
| ````./aktenplan artisan aktenplan:import```` | Importiert die aktuellen Datensätze vom OKR. |

## Öffentliche Endpoints für Suche und KI-Recherche

Der Aktenplan ist zusätzlich zur interaktiven Oberfläche vollständig ohne
JavaScript lesbar. Alle Ausgaben werden aus derselben Datenbasis erzeugt und
sind öffentlich, lesend und ohne Authentifizierung erreichbar.

| Endpoint | Format | Zweck |
|---|---|---|
| `/az/{code}` | HTML (SSR) | Aktenzeichenseite mit vollständigem Fachinhalt im initialen HTML; die bestehende Inertia-Oberfläche bleibt erhalten |
| `/az` | HTML (SSR) | Hierarchischer, crawlbarer Index aller Aktenzeichen |
| `/sitemap.xml` | XML | Sitemap aller indexierbaren Aktenzeichenseiten |
| `/robots.txt` | Text | Freigabe für Such- und KI-Crawler, Verweis auf die Sitemap |
| `/search?q={query}` | HTML (SSR) | Direkt aufrufbare Suche, `noindex` |
| `/search.json?q={query}&limit={limit}` | JSON | Dieselbe Suche als strukturierte Antwort (max. 100 Treffer) |
| `/az/{code}.md` | Markdown | Ein Aktenzeichen inklusive Hierarchie und Quellen |
| `/az/{code}.json` | JSON | Ein Aktenzeichen als strukturierte Daten |
| `/az/{code}/subtree.md` | Markdown | Aktenzeichen mit allen untergeordneten Aktenzeichen |
| `/aktenplan.md` | Markdown | Vollständiger Aktenplan |
| `/llms.txt` | Text | Kompakte Dokumentation für KI-gestützte Websuche |
| `/llms-full.txt` | Text | Vollständiger Aktenplan für Sprachmodelle |

Beispiele: `/az/15.37`, `/az/15.37.md`, `/az/15.37.json`,
`/az/15.37/subtree.md`, `/search?q=Softwarelizenzen`.

Die HTML-Antworten enthalten individuelle Titel, Meta-Descriptions,
kanonische URLs, Open-Graph-Metadaten und JSON-LD-Brotkrumnavigation.
Fachliche Inhalte aus dem offiziellen Aktenplan sind in den Ausgaben
ausdrücklich von redaktionellen Ergänzungen dieser Website unterschieden.
Antworten werden mit `ETag`, `Last-Modified` und `Cache-Control` ausgeliefert;
bei Datenänderungen werden sie automatisch invalidiert.

Die Quelle und der Versionsstand lassen sich über `AKTENPLAN_SOURCE`,
`AKTENPLAN_PUBLISHER`, `AKTENPLAN_VERSION` und `AKTENPLAN_DESCRIPTION`
in `.env` überschreiben.

## Lizenz

Die Aktenplansuche steht als Teil der [pfarr.tools](https://pfarr.tools) unter der GPL 3.0+ Lizenz.
