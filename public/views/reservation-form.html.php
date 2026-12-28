<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/reservation-form.css">
    <script src="/js/theme.js" defer></script>
    <script type="module" src="/js/form-validation.js"></script>
    <script type="module" src="/js/reservation.js"></script>
</head>
<body class="reservation-page">
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <main class="site-main">
        <h1 class="page-title">Zarezerwuj wizytę</h1>
        <?php $currentStep = 2; require __DIR__ . '/partials/reservation-steps.html.php'; ?>

        <?php if ($bookingErrors): ?>
            <ul data-booking-errors class="slot-notice" role="alert">
                <?php foreach ($bookingErrors as $field => $message): ?>
                    <li id="booking-error-<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form data-reservation-filter class="reservation-filter card" action="/reservation" method="get">
            <?php if ($retry !== null): ?>
                <input type="hidden" name="retry" value="<?= htmlspecialchars($retry, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <?php if ($service): ?>
                <div class="field">
                    <label class="field__label" for="service">Usługa</label>
                    <select class="field__input" id="service" name="serviceId"<?= isset($bookingErrors['serviceId']) ? ' aria-invalid="true" aria-describedby="booking-error-serviceId"' : '' ?>>
                        <?php foreach ($services as $option): ?>
                            <option value="<?= htmlspecialchars((string) $option->getId(), ENT_QUOTES, 'UTF-8') ?>"<?= $option === $service ? ' selected' : '' ?>><?= htmlspecialchars((string) $option->getName(), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <p>Brak usług w cenniku. Skontaktuj się z warsztatem.</p>
            <?php endif; ?>
            <?php if ($car): ?>
                <div class="field">
                    <label class="field__label" for="vehicle">Pojazd</label>
                    <select class="field__input" id="vehicle" name="carId"<?= isset($bookingErrors['carId']) ? ' aria-invalid="true" aria-describedby="booking-error-carId"' : '' ?>>
                        <?php foreach ($cars as $vehicle): ?>
                            <option value="<?= htmlspecialchars((string) $vehicle->getId(), ENT_QUOTES, 'UTF-8') ?>"<?= $vehicle === $car ? ' selected' : '' ?>>
                                <?= htmlspecialchars($vehicle->getPlate(), ENT_QUOTES, 'UTF-8') ?> ·
                                <?= htmlspecialchars($vehicle->getMake(), ENT_QUOTES, 'UTF-8') ?>
                                <?= htmlspecialchars($vehicle->getModel(), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <p>Dodaj swoje pierwsze auto, aby zobaczyć wolne godziny.</p>
            <?php endif; ?>

            <?php if (!$days): ?>
                <p class="note">Brak harmonogramu pracy. Skontaktuj się z warsztatem.</p>
            <?php elseif (!$car && $day !== null): ?>
                <input type="hidden" name="day" value="<?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>">
            <?php elseif ($car && $service): ?>
                <fieldset data-days class="choices choices--days">
                    <legend>Dzień wizyty</legend>
                    <?php foreach ($days as $date => $info): ?>
                        <label class="choice choice--day">
                            <input type="radio" name="day"<?= isset($bookingErrors['day']) ? ' aria-invalid="true" aria-describedby="booking-error-day"' : '' ?> value="<?= htmlspecialchars((string) $date, ENT_QUOTES, 'UTF-8') ?>"<?= $day === $date ? ' checked' : '' ?>>
                            <time class="choice__value" datetime="<?= htmlspecialchars((string) $date, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $info['weekday'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) $info['label'], ENT_QUOTES, 'UTF-8') ?></time>
                            <small class="choice__hint"><?= htmlspecialchars((string) $info['count'], ENT_QUOTES, 'UTF-8') ?></small>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>
            <?php if ($service): ?>
                <p data-filter-hint class="note">Po zmianie wyboru kliknij „Pokaż terminy”, aby odświeżyć dostępne godziny.</p>
                <button class="button" type="submit">Pokaż terminy</button>
            <?php endif; ?>
        </form>
        <p class="slot-notice availability-status" data-status role="status"></p>
        <div class="slot-notice" data-load-error hidden>
            <p role="alert"></p>
            <button type="button" class="button" data-retry>Spróbuj ponownie</button>
            <a href="/reservation">Otwórz formularz ponownie</a>
        </div>
        <section class="slot-notice booking-result" data-confirmation hidden aria-labelledby="confirmation-heading">
            <h2 id="confirmation-heading" tabindex="-1"></h2>
            <p data-appointment></p>
            <a data-details>Szczegóły wizyty</a>
            <a href="/visits">Moje wizyty</a>
            <a href="/reservation">Nowa rezerwacja</a>
        </section>
        <p class="slot-notice" data-uncertain role="alert" tabindex="-1" hidden>
            Nie udało się potwierdzić zapisu. Sprawdź <a href="/visits">Moje wizyty</a>.
        </p>

        <?php require __DIR__ . '/partials/car-form.html.php'; ?>

        <?php if ($unavailableHint): ?>
            <p data-time-hint class="slot-notice" role="status">Wybrana godzina jest niedostępna dla tego auta, usługi lub dnia. Sprawdź aktualne terminy.</p>
        <?php endif; ?>
        <?php if ($service && $car && $day !== null): ?>
            <form data-booking class="reservation__form" method="post" action="/reservation" data-validate="booking">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars((string) $logoutToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="serviceId" value="<?= htmlspecialchars((string) $service->getId(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="carId" value="<?= htmlspecialchars((string) $car->getId(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="day" value="<?= htmlspecialchars((string) $day, ENT_QUOTES, 'UTF-8') ?>">

                <section class="card card--term" aria-labelledby="term-heading">
                    <h2 class="card__heading" id="term-heading"><?= htmlspecialchars((string) $service->getName(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $service->getDurationMinutes(), ENT_QUOTES, 'UTF-8') ?> min</h2>
                    <p data-service-description class="note"><?= htmlspecialchars((string) $service->getDescription(), ENT_QUOTES, 'UTF-8') ?></p>
                    <fieldset data-times class="choices choices--slots"<?= $times ? '' : ' hidden' ?>>
                        <legend>Godziny wizyty · <?= htmlspecialchars((string) $days[$day]['label'], ENT_QUOTES, 'UTF-8') ?></legend>
                        <?php foreach ($times as $start => $end): ?>
                            <label class="choice choice--slot">
                                <input type="radio" name="time"<?= isset($bookingErrors['time']) ? ' aria-invalid="true" aria-describedby="booking-error-time"' : '' ?> value="<?= htmlspecialchars((string) $start, ENT_QUOTES, 'UTF-8') ?>"<?= $hint === $start ? ' checked' : '' ?> required>
                                <span class="choice__value"><?= htmlspecialchars((string) $start, ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars((string) $end, ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <p data-empty-times<?= $times ? ' hidden' : '' ?>>Brak wolnych godzin w tym dniu. Wybierz inny dzień lub usługę i odśwież terminy.</p>
                    <h2 class="card__heading"><label for="issue-description">Co się dzieje z autem?</label></h2>
                    <textarea id="issue-description" name="description" rows="4" maxlength="500" aria-describedby="issue-limit<?= isset($bookingErrors['description']) ? ' booking-error-description' : '' ?>"
                        <?= isset($bookingErrors['description']) ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                    <p class="note" id="issue-limit">Maksymalnie 500 znaków.</p>
                </section>

                <aside class="summary" aria-labelledby="summary-heading">
                    <h2 class="summary__heading" id="summary-heading">Twoja rezerwacja</h2>
                    <dl class="summary__list">
                        <div>
                            <dt>Usługa</dt>
                            <dd data-summary="service"><?= htmlspecialchars((string) $service->getName(), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>Pojazd</dt>
                            <dd data-summary="vehicle"><?= htmlspecialchars((string) $car->getMake(), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) $car->getModel(), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $car->getPlate(), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>Dzień wizyty</dt>
                            <dd data-summary="date"><?= htmlspecialchars((string) $days[$day]['label'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="summary__cost">
                            <dt>Cena w cenniku</dt>
                            <dd data-summary="price">od <?= htmlspecialchars((string) $price, ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                    <label class="consent">
                        <input type="checkbox" name="termsAccepted"<?= isset($bookingErrors['termsAccepted']) ? ' aria-invalid="true" aria-describedby="booking-error-termsAccepted"' : '' ?> value="1"<?= $accepted ? ' checked' : '' ?> required>
                        Akceptuję regulamin warsztatu
                    </label>
                    <p class="field__error" data-submit-error role="alert" hidden></p>
                    <button class="button" type="submit"<?= $times ? '' : ' disabled' ?>>Potwierdzam rezerwację</button>
                    <p class="summary__footnote">Termin zostanie zapisany po potwierdzeniu rezerwacji.</p>
                </aside>
            </form>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
