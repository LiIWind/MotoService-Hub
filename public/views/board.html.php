<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/board.css">
    <script src="/js/order-sheet.js" defer></script>
    <script src="/js/theme.js" defer></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main class="board">
        <?php
        // Identyfikator zlecenia z tablicy rejestracyjnej, np. KR 4X21B -> kr-4x21b (kotwica arkusza na telefonie).
        $orderSlug = static fn (array $order): string => strtolower(str_replace(' ', '-', $order['plate']));
        ?>
        <div class="board__head">
            <div class="board__intro">
                <h1 class="panel-title">Tablica · wtorek, 3 listopada</h1>
                <p class="board__summary">KR 4X21B czeka na zgodę klienta na tarcze (+410,00&nbsp;zł) od 10:25. Stanowisko 2 stoi, następne zlecenie ma na nim o 11:00.</p>
            </div>
            <div class="board__actions">
                <a class="board__call" href="tel:+48600112934">Zadzwoń do klienta</a>
                <a class="panel-action" href="#">Nowe zlecenie</a>
            </div>
        </div>

        <section class="board__schedule" aria-labelledby="schedule-heading">
            <h2 class="visually-hidden" id="schedule-heading">Harmonogram stanowisk, 7:00–18:00</h2>
            <?php $firstHour = $timelineHours[0]; ?>
            <div class="timeline" role="region" aria-labelledby="schedule-heading" tabindex="0">
                <div class="timeline__inner" style="--now: <?= round(($currentTime['hour'] - $firstHour) / count($timelineHours), 4) ?>">
                    <ol class="timeline__hours" aria-hidden="true">
                        <?php foreach ($timelineHours as $hour): ?>
                            <li><?= $hour ?>:00</li>
                        <?php endforeach; ?>
                    </ol>
                    <?php foreach ($stations as $station): ?>
                        <div class="timeline__station">
                            <h3 class="timeline__name">
                                <?= htmlspecialchars($station['name'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="timeline__type"><?= htmlspecialchars($station['type'], ENT_QUOTES, 'UTF-8') ?></span>
                            </h3>
                            <ul class="timeline__track">
                                <?php foreach ($station['bookings'] as $booking): ?>
                                    <?php
                                    // Kolumny siatki to półgodziny od pierwszej godziny osi.
                                    $colStart = (int) (($booking['from'] - $firstHour) * 2) + 1;
                                    $colEnd = (int) (($booking['to'] - $firstHour) * 2) + 1;
                                    $label = $booking['plate'] . ' · ' . $booking['service'];
                                    $hours = sprintf('%d:%02d–%d:%02d', (int) $booking['from'], (int) round(fmod($booking['from'], 1) * 60), (int) $booking['to'], (int) round(fmod($booking['to'], 1) * 60));
                                    ?>
                                    <li
                                        class="timeline__booking timeline__booking--<?= htmlspecialchars(str_replace('_', '-', $booking['status']), ENT_QUOTES, 'UTF-8') ?>"
                                        style="--col-start: <?= $colStart ?>; --col-end: <?= $colEnd ?>"
                                        title="<?= htmlspecialchars($hours . ' · ' . $label, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <span class="visually-hidden"><?= htmlspecialchars($hours, ENT_QUOTES, 'UTF-8') ?>, </span>
                                        <span class="timeline__label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="visually-hidden">, <?= htmlspecialchars($statusLabels[$booking['status']], ENT_QUOTES, 'UTF-8') ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                    <p class="timeline__now">
                        <span class="visually-hidden">Teraz: </span>
                        <span class="timeline__now-label"><?= htmlspecialchars($currentTime['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </p>
                </div>
            </div>
            <ul class="timeline-legend">
                <?php foreach (['ready', 'in_progress', 'waiting', 'planned'] as $legendStatus): ?>
                    <li class="timeline-legend__item timeline-legend__item--<?= str_replace('_', '-', $legendStatus) ?>"><?= htmlspecialchars($statusLabels[$legendStatus], ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <div class="board__bottom">
            <section class="orders" aria-labelledby="orders-heading">
                <h2 class="visually-hidden" id="orders-heading">Zlecenia</h2>
                <nav class="orders__filters" aria-label="Filtr zleceń">
                    <ul>
                        <?php foreach ($orderFilters as $filter): ?>
                            <li class="orders__filter orders__filter--<?= htmlspecialchars($filter['visibility'], ENT_QUOTES, 'UTF-8') ?>">
                                <a href="#"<?= $filter['current'] ? ' aria-current="true"' : '' ?>>
                                    <?= htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="orders__count"><?= (int) $filter['count'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <table class="orders__table">
                    <thead>
                        <tr>
                            <th scope="col">Godz.</th>
                            <th scope="col">Pojazd</th>
                            <th scope="col">Usługa</th>
                            <th scope="col"><abbr title="Stanowisko">St.</abbr></th>
                            <th scope="col">Status</th>
                            <th scope="col">Kwota</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr class="orders__row<?= $order['selected'] ? ' orders__row--selected' : '' ?>"<?= $order['selected'] ? ' aria-current="true"' : '' ?>>
                                <td><?= htmlspecialchars($order['time'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="orders__vehicle">
                                    <strong><?= htmlspecialchars($order['plate'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span><?= htmlspecialchars($order['car'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td><?= htmlspecialchars($order['service'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $order['station'] ?></td>
                                <td><span class="status status--<?= htmlspecialchars(str_replace('_', '-', $order['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$order['status']], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="orders__amount"><?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Na telefonie te same zlecenia jako lista dwuwierszowa; kliknięcie otwiera arkusz zmiany statusu (prototyp Mobile 05) -->
                <ol class="orders__list">
                    <?php foreach ($orders as $order): ?>
                        <li class="orders__item"<?= $order['selected'] ? ' aria-current="true"' : '' ?>>
                            <a class="orders__link" href="#zlecenie-<?= htmlspecialchars($orderSlug($order), ENT_QUOTES, 'UTF-8') ?>">
                            <p class="orders__item-main">
                                <span><?= htmlspecialchars($order['time'], ENT_QUOTES, 'UTF-8') ?>&ensp;<?= htmlspecialchars($order['plate'] . ' · ' . $order['service'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="orders__item-amount"><?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                            <p class="orders__item-meta">
                                <span><?= htmlspecialchars($order['car'], ENT_QUOTES, 'UTF-8') ?> · stanowisko <?= (int) $order['station'] ?></span>
                                <span class="status status--<?= htmlspecialchars(str_replace('_', '-', $order['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$order['status']], ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>

                <a class="orders__more" href="#">Pokaż wszystkie 10</a>
            </section>

            <aside class="order" aria-labelledby="order-heading">
                <div class="order__heading">
                    <h2 class="order__title" id="order-heading"><?= htmlspecialchars($selectedOrder['plate'] . ' · ' . $selectedOrder['car'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="order__meta"><?= htmlspecialchars($selectedOrder['client'] . ' · ' . $selectedOrder['phone'] . ' · ' . $selectedOrder['number'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <ul class="order__photos">
                    <?php foreach ($selectedOrder['photos'] as $photo): ?>
                        <li>
                            <img
                                src="<?= htmlspecialchars($photo['src'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($photo['alt'], ENT_QUOTES, 'UTF-8') ?>"
                                width="80"
                                height="80"
                                loading="lazy"
                            >
                        </li>
                    <?php endforeach; ?>
                </ul>
                <blockquote class="order__issue">
                    <p><?= htmlspecialchars($selectedOrder['issue'], ENT_QUOTES, 'UTF-8') ?></p>
                </blockquote>
                <form class="order__form" action="/board" method="post">
                    <fieldset class="order__statuses">
                        <legend class="order__legend">Status</legend>
                        <?php foreach ($selectedOrder['statusOptions'] as $option): ?>
                            <label class="order__option">
                                <input type="radio" name="status" value="<?= htmlspecialchars($option['value'], ENT_QUOTES, 'UTF-8') ?>"<?= $option['checked'] ? ' checked' : '' ?>>
                                <span class="status status--<?= htmlspecialchars(str_replace('_', '-', $option['value']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$option['value']], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ($option['note'] !== ''): ?>
                                    <small class="order__note"><?= htmlspecialchars($option['note'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <div class="order__estimate">
                        <h3 class="order__estimate-heading">Kosztorys</h3>
                        <table class="order__estimate-table">
                            <tbody>
                                <?php foreach ($selectedOrder['estimate'] as $row): ?>
                                    <tr<?= $row['pending'] ? ' class="order__pending"' : '' ?>>
                                        <th scope="row"><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></th>
                                        <td><?= htmlspecialchars($row['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="order__total">
                                    <th scope="row">Razem</th>
                                    <td><?= htmlspecialchars($selectedOrder['total'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- TODO: Odblokować po dodaniu trasy POST /board i warstwy modelu -->
                    <button class="button button--dark" type="submit" disabled>Zapisz i powiadom klienta</button>
                    <p class="order__notice"><?= htmlspecialchars($selectedOrder['notice'], ENT_QUOTES, 'UTF-8') ?></p>
                </form>
            </aside>
        </div>

        <!-- Arkusze zmiany statusu na telefonie, po jednym na zlecenie z listy (prototyp Mobile 05) -->
        <?php $statusChoices = array_column($selectedOrder['statusOptions'], 'value'); ?>
        <?php foreach ($orders as $order): ?>
            <?php $slug = $orderSlug($order); $sheetId = 'zlecenie-' . $slug; ?>
            <section class="order-sheet" id="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>-title">
                <a class="order-sheet__backdrop" href="#zamknij" aria-label="Zamknij"></a>
                <div class="order-sheet__panel">
                    <span class="order-sheet__handle" aria-hidden="true"></span>
                    <div class="order__heading">
                        <h2 class="order__title" id="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>-title"><?= htmlspecialchars($order['plate'] . ' · ' . $order['car'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="order__meta"><?= htmlspecialchars($order['service'], ENT_QUOTES, 'UTF-8') ?> · stanowisko <?= (int) $order['station'] ?></p>
                    </div>
                    <form class="order__form" action="/board" method="post">
                        <fieldset class="order__statuses">
                            <legend class="order__legend">Status</legend>
                            <?php foreach ($statusChoices as $value): ?>
                                <label class="order__option">
                                    <input type="radio" name="status-<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"<?= $value === $order['status'] ? ' checked' : '' ?>>
                                    <span class="status status--<?= htmlspecialchars(str_replace('_', '-', $value), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$value], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($value === $order['status']): ?>
                                        <small class="order__note">obecny</small>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="order-sheet__total">
                            <span>Kosztorys</span>
                            <strong><?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>
                        <!-- TODO: Odblokować po dodaniu trasy POST /board i warstwy modelu -->
                        <button class="button button--dark" type="submit" disabled>Zapisz i powiadom klienta</button>
                        <p class="order__notice">Klient dostanie e-mail z kosztorysem: <?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?>.</p>
                    </form>
                </div>
            </section>
        <?php endforeach; ?>
    </main>
</body>
</html>
