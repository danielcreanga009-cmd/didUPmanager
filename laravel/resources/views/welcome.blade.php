<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>didUPmanager</title>
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
</head>
<body>
    <main class="pagina-home">
        <header class="intestazione-home">
            <section class="presentazione">
                <p class="eyebrow">Area personale</p>
                <h1>didUPmanager</h1>
                <p class="sottotitolo">Consulta voti e compiti in un unico posto.</p>
            </section>

            @auth
                <div class="area-account">
                    <p class="nome-utente">
                        <span class="etichetta-account">Accesso effettuato come</span>
                        {{ auth()->user()->name }}
                    </p>
                    <form action="{{ route('logout') }}" method="get">
                        <button class="pulsante-logout" type="submit">Esci</button>
                    </form>
                </div>
            @endauth
        </header>

        <nav class="sezioni-principali" aria-label="Sezioni principali">
            <a class="scheda-link" href="{{ route('voti') }}">
                <span class="icona-link" aria-hidden="true">↗</span>
                <strong>Voti</strong>
                <span class="descrizione-link">Andamento scolastico</span>
                <span class="azione-link">Visualizza i voti</span>
            </a>

            <a class="scheda-link" href="{{ url('/compiti') }}">
                <span class="icona-link" aria-hidden="true">↗</span>
                <strong>Compiti</strong>
                <span class="descrizione-link">Organizzazione settimanale</span>
                <span class="azione-link">Visualizza i compiti</span>
            </a>
        </nav>
    </main>
</body>
</html>
