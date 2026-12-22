<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/not-found.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="error-page">
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <main class="site-main not-found">
        <h1 class="page-title">Tej strony nie ma</h1>
        <p class="error-lead">Sprawdź adres albo numer rezerwacji. Możesz też wrócić na <a class="text-link" href="/">stronę główną</a>.</p>

        <!-- Wiersz jak na tablicy stanowisk: ciemne pole mówi, co się stało, a jasne prowadzą dalej -->
        <div class="not-found__row">
            <p class="not-found__station">
                <strong class="not-found__name">Stanowisko 404</strong>
                <span class="not-found__detail">nie ma go w&nbsp;naszym warsztacie</span>
            </p>
            <nav class="not-found__nav" aria-label="Dokąd dalej">
                <ul>
                    <li>
                        <a class="not-found__link" href="/#uslugi">
                            <span class="not-found__name">Usługi i&nbsp;ceny</span>
                            <span class="not-found__detail">co robimy i&nbsp;za ile</span>
                        </a>
                    </li>
                    <li>
                        <a class="not-found__link" href="/#tablica">
                            <span class="not-found__name">Tablica stanowisk</span>
                            <span class="not-found__detail">wolne godziny do rezerwacji</span>
                        </a>
                    </li>
                    <li>
                        <a class="not-found__link" href="/visits">
                            <span class="not-found__name">Moje wizyty</span>
                            <span class="not-found__detail">status naprawy i&nbsp;historia</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

        <figure class="visit-photo not-found__photo">
            <img class="visit-photo__image" src="/images/workshop-tools.jpg" alt="" width="1000" height="668">
            <figcaption class="visit-photo__caption">Ściana narzędzi</figcaption>
        </figure>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
