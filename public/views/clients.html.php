<?php declare(strict_types=1); ?>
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

        <?php if ($client === null): ?>
            <p>Brak klientów.</p>
        <?php else: ?>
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

                    <h2 class="order__title" id="client-heading"><?= htmlspecialchars($client->getName(), ENT_QUOTES, 'UTF-8') ?></h2>
                    <address class="client__contact">
                        <a href="tel:<?= htmlspecialchars($dial, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->getPhone(), ENT_QUOTES, 'UTF-8') ?></a>
                        <a href="mailto:<?= htmlspecialchars($client->getEmail(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->getEmail(), ENT_QUOTES, 'UTF-8') ?></a>
                    </address>

                    <section class="client__section" aria-labelledby="cars-heading">
                        <h3 class="order__label" id="cars-heading">Auta</h3>
                        <?php if ($clientCars === []): ?>
                            <p>Brak przypisanych aut.</p>
                        <?php else: ?>
                            <ul class="client__cars">
                                <?php foreach ($clientCars as $car): ?>
                                    <li>
                                        <strong><?= htmlspecialchars($car->getPlate() . ' · ' . $car->getMake() . ' ' . $car->getModel(), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span><?= (int) $car->getProductionYear() ?> r., <?= number_format($car->getMileage(), 0, ',', "\u{00A0}") ?>&nbsp;km</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>

                    <section class="client__section" aria-labelledby="visits-heading">
                        <h3 class="order__label" id="visits-heading">Wizyty</h3>
                        <?php if ($visitRows === []): ?>
                            <p>Brak wizyt.</p>
                        <?php else: ?>
                            <ol class="panel-list">
                                <?php
                                foreach ($visitRows as $row) {
                                    require __DIR__ . '/partials/panel-row.html.php';
                                }
                                ?>
                            </ol>
                        <?php endif; ?>
                    </section>
                </article>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
