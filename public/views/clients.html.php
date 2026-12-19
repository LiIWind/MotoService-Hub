<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/clients.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main>
        <div class="panel-head">
            <div class="panel-head__intro">
                <h1 class="panel-title">Klienci</h1>
                <p class="panel-head__summary"><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <div class="split<?= $isOpen ? ' split--open' : '' ?>">
            <nav class="split__list" aria-label="Lista klientów">
                <ol class="panel-list">
                    <?php
                    foreach ($clientRows as $row) {
                        require __DIR__ . '/partials/panel-row.html.php';
                    }
                    ?>
                </ol>
            </nav>

            <article class="split__detail" aria-labelledby="client-heading">
                <?php $backUrl = '/clients'; $backLabel = 'Wszyscy klienci'; require __DIR__ . '/partials/split-back.html.php'; ?>

                <h2 class="order__title" id="client-heading"><?= htmlspecialchars($client['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <address class="client__contact">
                    <a href="tel:+48<?= htmlspecialchars(str_replace(' ', '', $client['phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['phone'], ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="mailto:<?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></a>
                </address>

                <section class="client__section" aria-labelledby="cars-heading">
                    <h3 class="order__label" id="cars-heading">Auta</h3>
                    <ul class="client__cars">
                        <?php foreach ($client['cars'] as $car): ?>
                            <li>
                                <strong><?= htmlspecialchars($car['plate'] . ' · ' . $car['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= (int) $car['year'] ?> r., <?= number_format($car['mileage'], 0, ',', "\u{00A0}") ?>&nbsp;km</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>

                <section class="client__section" aria-labelledby="visits-heading">
                    <h3 class="order__label" id="visits-heading">Wizyty</h3>
                    <ol class="panel-list">
                        <?php
                        foreach ($visitRows as $row) {
                            require __DIR__ . '/partials/panel-row.html.php';
                        }
                        ?>
                    </ol>
                </section>
            </article>
        </div>
    </main>
</body>
</html>
