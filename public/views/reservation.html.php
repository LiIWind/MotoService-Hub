<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/reservation.css">
    <script src="/js/theme.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <main class="site-main">
        <h1 class="page-title">Rezerwacja <?= htmlspecialchars((string) $reservation['number'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php $currentStep = 3; require __DIR__ . '/partials/reservation-steps.html.php'; ?>

        <div class="booking">
            <p class="booking__slot">
                <time class="booking__time" datetime="<?= htmlspecialchars((string) $reservation['datetime'], ENT_QUOTES, 'UTF-8') ?>">
                    <span class="booking__hours"><?= htmlspecialchars((string) $reservation['hours'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="booking__day"><?= htmlspecialchars((string) $reservation['date'], ENT_QUOTES, 'UTF-8') ?></span>
                </time>
            </p>
            <section class="booking__confirm" aria-labelledby="issue-heading">
                <h2 class="booking__heading" id="issue-heading">Opis zgłoszenia</h2>
                <p class="booking__text"><?= htmlspecialchars($issue !== '' ? $issue : 'Brak opisu', ENT_QUOTES, 'UTF-8') ?></p>
                <a class="text-link booking__help" href="<?= htmlspecialchars((string) $reservation['url'], ENT_QUOTES, 'UTF-8') ?>">Zobacz szczegóły wizyty</a>
            </section>
            <section class="summary" aria-labelledby="summary-heading">
                <h2 class="summary__heading" id="summary-heading"><?= htmlspecialchars((string) $reservation['statusLabel'], ENT_QUOTES, 'UTF-8') ?></h2>
                <dl class="summary__list">
                    <div>
                        <dt>Usługa</dt>
                        <dd><?= htmlspecialchars((string) $reservation['service'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Pojazd</dt>
                        <dd><?= htmlspecialchars((string) $reservation['vehicle'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Stanowisko</dt>
                        <dd><?= htmlspecialchars((string) $reservation['station'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Mechanik</dt>
                        <dd><?= htmlspecialchars((string) $reservation['mechanic'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <?php if ($price !== null): ?>
                        <div class="summary__cost">
                            <dt>Obecna cena w cenniku</dt>
                            <dd>od <?= htmlspecialchars((string) $price, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </section>

            <figure class="visit-photo booking__place">
                <img class="visit-photo__image" src="/images/workshop-street.jpg" alt="Ulica Józefa Dietla w Krakowie widziana z góry, środkiem biegnie torowisko tramwajowe" width="1000" height="749">
                <figcaption class="visit-photo__caption">Tu przyjeżdżasz: ul. Józefa Dietla 12, Kraków</figcaption>
            </figure>

            <?php require __DIR__ . '/partials/visit-progress.html.php'; ?>
        </div>

        <ul class="booking-links">
            <li><a class="text-link" href="/visits">Wszystkie wizyty</a></li>
            <li><a class="text-link" href="/reservation">Zarezerwuj wizytę</a></li>
        </ul>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
