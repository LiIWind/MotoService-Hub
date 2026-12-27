<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/visits.css">
    <script src="/js/theme.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <nav class="visit-appbar" aria-label="Wizyta">
        <a class="visit-appbar__back" href="/" aria-label="Strona główna">
            <svg class="icon" width="24" height="24" aria-hidden="true" focusable="false"><use href="/images/icons.svg#chevron-left"></use></svg>
        </a>
        <p class="visit-appbar__title">Moje wizyty</p>
        <?php require __DIR__ . '/partials/logout-form.html.php'; ?>
        <?php $themeTogglePlace = 'visit-appbar'; require __DIR__ . '/partials/theme-toggle.html.php'; ?>
    </nav>

    <main class="visit">
        <header class="visit__intro">
            <h1 class="visit__title"><?= $activeVisits || $serviceHistory ? 'Moje wizyty' : 'Nie masz jeszcze wizyt' ?></h1>
            <a class="button" href="/reservation">Zarezerwuj wizytę</a>
        </header>

        <?php if ($decisionError !== null): ?>
            <p class="visit__alert" role="alert"><?= htmlspecialchars($decisionError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($activeVisits && !$singleActive): ?>
            <nav class="visit-list" aria-label="Aktywne wizyty">
                <?php foreach ($activeVisits as $entry): ?>
                    <a href="<?= htmlspecialchars((string) $entry['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $entry['url'] === $visit['url'] ? ' aria-current="page"' : '' ?>>
                        <strong><?= htmlspecialchars((string) $entry['number'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $entry['service'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <time datetime="<?= htmlspecialchars((string) $entry['datetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['date'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $entry['hours'], ENT_QUOTES, 'UTF-8') ?></time>
                        <span><?= htmlspecialchars((string) $entry['vehicle'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span>Mechanik: <?= htmlspecialchars((string) $entry['mechanic'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="status status--<?= htmlspecialchars((string) $entry['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ($visit !== null): ?>
            <section class="visit__board" aria-labelledby="visit-heading">
                <header class="visit-decision">
                    <h2 id="visit-heading">
                        <?php if ($singleActive): ?>
                            <a class="text-link" href="<?= htmlspecialchars($visit['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($visit['number'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            <?= htmlspecialchars($visit['number'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                        · <?= htmlspecialchars($visit['service'], ENT_QUOTES, 'UTF-8') ?>
                    </h2>
                    <p><?= htmlspecialchars((string) $visit['vehicle'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $visit['statusLabel'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p>Termin: <time datetime="<?= htmlspecialchars((string) $visit['datetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $visit['date'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars((string) $visit['hours'], ENT_QUOTES, 'UTF-8') ?></time>
                        · Stanowisko <?= htmlspecialchars((string) $visit['station'], ENT_QUOTES, 'UTF-8') ?> · Mechanik: <?= htmlspecialchars((string) $visit['mechanic'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (isset($questionTime)): ?>
                        <h3>Pytanie mechanika · <time datetime="<?= htmlspecialchars((string) $questionTime->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $questionTime->format('H:i'), ENT_QUOTES, 'UTF-8') ?></time></h3>
                        <?php foreach ($questions as $question): ?>
                            <form class="visit-decision__form" method="post" action="/visits" aria-labelledby="item-<?= (int) $question['itemId'] ?>">
                                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="orderId" value="<?= (int) $orderId ?>">
                                <input type="hidden" name="itemId" value="<?= (int) $question['itemId'] ?>">
                                <input type="hidden" name="version" value="<?= htmlspecialchars($version, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="expectedAmount" value="<?= (int) $question['expectedAmount'] ?>">
                                <p class="visit-decision__cost" id="item-<?= (int) $question['itemId'] ?>">
                                    <?= htmlspecialchars($question['label'], ENT_QUOTES, 'UTF-8') ?> · dopłata <?= htmlspecialchars($question['amount'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <button class="button" type="submit" name="decision" value="accept">Akceptuję dopłatę</button>
                                <button class="button button--outline" type="submit" name="decision" value="decline">Odrzucam dopłatę</button>
                            </form>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if (isset($note) && $note !== ''): ?>
                        <p class="visit-decision__text"><?= htmlspecialchars((string) $note, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <a class="text-link" href="<?= htmlspecialchars((string) $visit['reservationUrl'], ENT_QUOTES, 'UTF-8') ?>">Podsumowanie rezerwacji</a>
                </header>
                <?php if ($photo !== null): ?>
                    <figure class="visit-photo">
                        <img class="visit-photo__image" src="<?= htmlspecialchars((string) $photo['path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $photo['alt'], ENT_QUOTES, 'UTF-8') ?>" width="668" height="1000">
                        <figcaption class="visit-photo__caption">Zdjęcie od mechanika · <?= htmlspecialchars((string) $photo['createdAt']->format('d.m.Y, H:i'), ENT_QUOTES, 'UTF-8') ?></figcaption>
                    </figure>
                <?php endif; ?>

                <?php require __DIR__ . '/partials/visit-progress.html.php'; ?>

                <?php if (isset($estimate)): ?>
                    <section class="visit-estimate" aria-labelledby="estimate-heading">
                        <h2 id="estimate-heading">Kosztorys</h2>
                        <table class="visit-estimate__table">
                            <tbody>
                                <?php foreach ($estimate as $row): ?>
                                    <tr class="visit-estimate__row--<?= htmlspecialchars((string) $row['kind'], ENT_QUOTES, 'UTF-8') ?>">
                                        <th scope="row"><?= htmlspecialchars((string) $row['label'], ENT_QUOTES, 'UTF-8') ?></th>
                                        <td><?= htmlspecialchars((string) $row['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </section>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($serviceHistory): ?>
            <section class="visit-history" aria-labelledby="history-heading">
                <h2 id="history-heading">Historia serwisowa</h2>
                <ul>
                    <?php foreach ($serviceHistory as $entry): ?>
                        <li class="visit-history__row">
                            <a class="text-link" href="<?= htmlspecialchars((string) $entry['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['number'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $entry['service'], ENT_QUOTES, 'UTF-8') ?></a>
                            <time datetime="<?= htmlspecialchars((string) $entry['datetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['date'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $entry['hours'], ENT_QUOTES, 'UTF-8') ?></time>
                            <span><?= htmlspecialchars((string) $entry['vehicle'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span>Mechanik: <?= htmlspecialchars((string) $entry['mechanic'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="status status--<?= htmlspecialchars((string) $entry['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $entry['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong>Koszt: <?= htmlspecialchars((string) $entry['cost'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
