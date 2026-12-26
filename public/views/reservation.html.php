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
        <p class="demo-notice">Wersja demonstracyjna. Rezerwacja jest przykładowa. Nie zapisujemy danych ani nie wysyłamy e-maili.</p>
        <h1 class="page-title">Potwierdź rezerwację <span class="booking-title__email">w e-mailu</span></h1>

        <?php $currentStep = 3; require __DIR__ . '/partials/reservation-steps.html.php'; ?>

        <div class="booking">
            <!-- Wybrana godzina jak niebieskie pole w formularzu rezerwacji -->
            <p class="booking__slot">
                <time class="booking__time" datetime="<?= htmlspecialchars($reservation['termDatetime'], ENT_QUOTES, 'UTF-8') ?>">
                    <span class="booking__hours"><?= htmlspecialchars($reservation['termHours'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="booking__day"><?= htmlspecialchars($reservation['termDay'], ENT_QUOTES, 'UTF-8') ?></span>
                </time>
            </p>

            <section class="booking__confirm" aria-labelledby="confirm-heading">
                <h2 class="booking__heading" id="confirm-heading">
                    Link czeka do <time datetime="<?= htmlspecialchars($confirmation['deadlineDatetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($confirmation['deadline'], ENT_QUOTES, 'UTF-8') ?></time>
                </h2>
                <p class="booking__text">Kliknij go w&nbsp;wiadomości od nas. Bez tego rezerwacja wygaśnie, a&nbsp;godzina <?= htmlspecialchars($confirmation['startHour'], ENT_QUOTES, 'UTF-8') ?> wróci na tablicę.</p>
                <p class="booking__help">Nie ma e-maila? Sprawdź spam albo zadzwoń: <a class="text-link" href="tel:+48123456789">12&nbsp;345&nbsp;67&nbsp;89</a></p>
            </section>

            <section class="summary" aria-labelledby="summary-heading">
                <h2 class="summary__heading" id="summary-heading">Rezerwacja nr <?= htmlspecialchars((string) $reservationId, ENT_QUOTES, 'UTF-8') ?></h2>
                <dl class="summary__list">
                    <div>
                        <dt>Usługa</dt>
                        <dd><?= htmlspecialchars($reservation['service'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Pojazd</dt>
                        <dd><?= htmlspecialchars($reservation['vehicleShort'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Stanowisko</dt>
                        <dd><?= htmlspecialchars($reservation['workstation'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt>Zdjęcia</dt>
                        <dd><?= htmlspecialchars($reservation['photoCount'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div class="summary__cost">
                        <dt>Szacowany koszt</dt>
                        <dd><?= htmlspecialchars($reservation['estimatedCost'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                </dl>
            </section>

            <figure class="visit-photo booking__place">
                <img class="visit-photo__image" src="/images/workshop-street.jpg" alt="Ulica Józefa Dietla w Krakowie widziana z góry, środkiem biegnie torowisko tramwajowe" width="1000" height="749">
                <figcaption class="visit-photo__caption">Tu przyjeżdżasz: ul. Józefa Dietla 12, Kraków</figcaption>
            </figure>

            <?php require __DIR__ . '/partials/visit-progress.html.php'; ?>
        </div>

        <ul class="booking-links">
            <li><a class="text-link" href="/visits">Zobacz Moje wizyty</a></li>
            <li><a class="text-link" href="/reservation">Wróć do formularza rezerwacji</a></li>
        </ul>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
