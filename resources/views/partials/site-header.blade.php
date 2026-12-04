{{--
  Gemeinsame Kopfzeile für die Inertia-Oberfläche und die serverseitig
  gerenderten Seiten. Bewusst ohne Sidebar: die Anwendung hat nur wenige
  Funktionen und kommt mit einer schlanken Navigation aus.
--}}
<header class="app-header">
    <nav class="navbar navbar-expand" aria-label="Hauptnavigation">
        <div class="container app-container">
            <a class="navbar-brand" href="{{ url('/') }}">
                <img class="app-brand-icon" src="/img/logo/logo.png" alt="">
                <span>Aktenplansuche</span>
            </a>
            <ul class="navbar-nav ms-auto flex-row gap-2 gap-md-3 align-items-center">
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Suche</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/datei') }}"><i class="fa-solid fa-file" aria-hidden="true"></i>Wie soll meine Datei heißen?</a>
                </li>
            </ul>
        </div>
    </nav>
</header>
