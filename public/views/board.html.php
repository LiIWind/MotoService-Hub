<?php declare(strict_types=1); ?>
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
        <div class="panel-head">
            <div class="panel-head__intro">
                <h1 class="panel-title"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="panel-head__summary"><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="board__actions">
                <?php if ($selectedOrder !== null): ?>
                    <a class="board__call" href="tel:<?= htmlspecialchars($selectedOrder['dial'], ENT_QUOTES, 'UTF-8') ?>">Zadzwoń do klienta</a>
                <?php endif; ?>
                <button type="button" class="panel-action" disabled>Nowe zlecenie</button>
            </div>
        </div>

        <?php if ($timelineHours === []): ?>
            <p>Brak harmonogramu pracy warsztatu. <a href="/orders">Pokaż wszystkie zlecenia</a></p>
        <?php else: ?>
            <section class="board__schedule" aria-labelledby="schedule-heading">
                <h2 class="visually-hidden" id="schedule-heading">Harmonogram stanowisk, <?= htmlspecialchars($hoursLabel, ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="timeline" role="region" aria-labelledby="schedule-heading" tabindex="0">
                    <div class="timeline__inner" style="--hours: <?= count($timelineHours) ?>">
                        <ol class="timeline__hours" aria-hidden="true">
                            <?php foreach ($timelineHours as $hour): ?>
                                <li><?= htmlspecialchars($hour, ENT_QUOTES, 'UTF-8') ?></li>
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
                                        <li
                                            class="timeline__booking timeline__booking--<?= htmlspecialchars(str_replace('_', '-', $booking['status']), ENT_QUOTES, 'UTF-8') ?>"
                                            style="--col-start: <?= (int) $booking['start'] ?>; --col-end: <?= (int) $booking['end'] ?>"
                                            title="<?= htmlspecialchars($booking['hours'] . ' · ' . $booking['label'], ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <span class="visually-hidden"><?= htmlspecialchars($booking['hours'], ENT_QUOTES, 'UTF-8') ?>, </span>
                                            <span class="timeline__label"><?= htmlspecialchars($booking['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="visually-hidden">, <?= htmlspecialchars($statusLabels[$booking['status']], ENT_QUOTES, 'UTF-8') ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($marker !== null): ?>
                            <p class="timeline__now" style="--now: <?= round($marker, 5) ?>">
                                <span class="visually-hidden">Teraz: </span>
                                <span class="timeline__now-label"><?= htmlspecialchars($currentTime, ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <ul class="timeline-legend">
                    <?php foreach (['ready', 'in_progress', 'waiting', 'planned', 'picked_up'] as $legendStatus): ?>
                        <li class="timeline-legend__item timeline-legend__item--<?= str_replace('_', '-', $legendStatus) ?>"><?= htmlspecialchars($statusLabels[$legendStatus], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <div class="board__bottom">
                <section class="orders" aria-labelledby="orders-heading">
                    <h2 class="visually-hidden" id="orders-heading">Zlecenia</h2>
                    <?php require __DIR__ . '/partials/order-filters.html.php'; ?>

                    <?php if ($orders === []): ?>
                        <p>Brak zleceń dla wybranego dnia i filtra. <a href="/orders">Pokaż wszystkie zlecenia</a></p>
                    <?php else: ?>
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
                                        <td><span class="status status--<?= htmlspecialchars(str_replace('_', '-', $order['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="orders__amount"><?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Na telefonie te same zlecenia jako lista dwuwierszowa; kliknięcie otwiera arkusz zmiany statusu (prototyp Mobile 05) -->
                        <ol class="panel-list">
                            <?php
                            foreach ($orders as $order) {
                                $row = [
                                    'title' => $order['time'] . "\u{2002}" . $order['plate'] . ' · ' . $order['service'],
                                    'value' => $order['amount'],
                                    'meta' => $order['car'] . ' · stanowisko ' . $order['station'],
                                    'url' => '#zlecenie-' . $order['id'],
                                    'status' => $order['status'],
                                    'statusLabel' => $order['statusLabel'],
                                    'current' => $order['selected'],
                                ];
                                require __DIR__ . '/partials/panel-row.html.php';
                            }
                            ?>
                        </ol>
                        <a class="orders__more" href="/orders">Pokaż wszystkie zlecenia</a>
                    <?php endif; ?>
                </section>

                <?php if ($selectedOrder !== null): ?>
                    <aside class="order" aria-labelledby="order-heading">
                        <div class="order__heading">
                            <h2 class="order__title" id="order-heading"><?= htmlspecialchars($selectedOrder['plate'] . ' · ' . $selectedOrder['car'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="order__meta"><?= htmlspecialchars($selectedOrder['client'] . ' · ' . $selectedOrder['phone'] . ' · ' . $selectedOrder['number'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <?php if ($selectedOrder['photos'] !== []): ?>
                            <ul class="order__photos">
                                <?php foreach ($selectedOrder['photos'] as $photo): ?>
                                    <li>
                                        <img
                                            src="<?= htmlspecialchars($photo['path'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars($photo['alt'], ENT_QUOTES, 'UTF-8') ?>"
                                            width="80"
                                            height="80"
                                            loading="lazy"
                                        >
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($selectedOrder['issue'] !== ''): ?>
                            <blockquote class="order__issue">
                                <p><?= htmlspecialchars($selectedOrder['issue'], ENT_QUOTES, 'UTF-8') ?></p>
                            </blockquote>
                        <?php endif; ?>
                        <form class="order__form" action="/board" method="post">
                            <?php $statusOrder = $selectedOrder; require __DIR__ . '/partials/board-statuses.html.php'; ?>

                            <div class="order__estimate">
                                <h3 class="order__label">Kosztorys</h3>
                                <?php if ($selectedOrder['estimateUrl'] === null): ?>
                                    <p>Brak kosztorysu.</p>
                                <?php else: ?>
                                    <table class="order__estimate-table">
                                        <tbody>
                                            <?php foreach ($selectedOrder['estimate'] as $row): ?>
                                                <tr<?= !$row['agreed'] ? ' class="order__pending"' : '' ?>>
                                                    <th scope="row"><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></th>
                                                    <td><?= htmlspecialchars($row['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr class="order__total">
                                                <th scope="row">Razem</th>
                                                <td><?= htmlspecialchars($selectedOrder['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                            <button class="button button--dark" type="submit" disabled>Zapisz i powiadom klienta</button>
                            <p class="order__notice">Zmiana statusu i wysyłka powiadomień są niedostępne.</p>
                        </form>
                    </aside>
                <?php endif; ?>
            </div>

            <!-- Arkusze zmiany statusu na telefonie, po jednym na zlecenie z listy (prototyp Mobile 05) -->
            <?php foreach ($orders as $order): ?>
                <?php $sheetId = 'zlecenie-' . $order['id']; ?>
                <section class="order-sheet" id="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>-title">
                    <a class="order-sheet__backdrop" href="#zamknij" aria-label="Zamknij"></a>
                    <div class="order-sheet__panel">
                        <span class="order-sheet__handle" aria-hidden="true"></span>
                        <div class="order__heading">
                            <h2 class="order__title" id="<?= htmlspecialchars($sheetId, ENT_QUOTES, 'UTF-8') ?>-title"><?= htmlspecialchars($order['plate'] . ' · ' . $order['car'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="order__meta"><?= htmlspecialchars($order['number'] . ' · ' . $order['service'], ENT_QUOTES, 'UTF-8') ?> · stanowisko <?= (int) $order['station'] ?></p>
                        </div>
                        <form class="order__form" action="/board" method="post">
                            <?php $statusOrder = $order; require __DIR__ . '/partials/board-statuses.html.php'; ?>
                            <p class="order-sheet__total">
                                <span>Kosztorys</span>
                                <strong><?= $order['estimateUrl'] === null ? 'Brak' : htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </p>
                            <button class="button button--dark" type="submit" disabled>Zapisz i powiadom klienta</button>
                            <p class="order__notice">Zmiana statusu i wysyłka powiadomień są niedostępne.</p>
                        </form>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
