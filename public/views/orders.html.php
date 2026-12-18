<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/orders.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main class="orders-page">
        <div class="panel-head">
            <div class="panel-head__intro">
                <h1 class="panel-title">Zlecenia</h1>
                <p class="panel-head__summary"><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <a class="panel-action" href="#">Nowe zlecenie</a>
        </div>

        <?php require __DIR__ . '/partials/order-filters.html.php'; ?>

        <?php if ($days === []): ?>
            <p class="orders-page__empty">Nie ma teraz zleceń z tym statusem. <a href="/orders">Pokaż wszystkie</a></p>
        <?php else: ?>
            <table class="orders__table">
                <thead>
                    <tr>
                        <th scope="col">Godz.</th>
                        <th scope="col">Pojazd</th>
                        <th scope="col">Klient</th>
                        <th scope="col">Usługa</th>
                        <th scope="col"><abbr title="Stanowisko">St.</abbr></th>
                        <th scope="col">Status</th>
                        <th scope="col">Kwota</th>
                    </tr>
                </thead>
                <?php foreach ($days as $day => $orders): ?>
                    <tbody>
                        <tr>
                            <th class="orders-page__day" scope="rowgroup" colspan="7"><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['time'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="orders__vehicle">
                                    <strong><?= htmlspecialchars($order['plate'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span><?= htmlspecialchars($order['car'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td><a class="orders-page__link" href="<?= htmlspecialchars($order['clientUrl'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['client'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($order['service'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $order['station'] ?></td>
                                <td><span class="status status--<?= htmlspecialchars(str_replace('_', '-', $order['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="orders__amount">
                                    <?php if ($order['estimateUrl'] !== null): ?>
                                        <a class="orders-page__link" href="<?= htmlspecialchars($order['estimateUrl'], ENT_QUOTES, 'UTF-8') ?>"><span class="visually-hidden">Kosztorys <?= htmlspecialchars($order['number'], ENT_QUOTES, 'UTF-8') ?>: </span><?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($order['amount'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>

            <!-- Na telefonie te same zlecenia jako listy dwuwierszowe; wiersz prowadzi do kosztorysu -->
            <div class="orders-page__days">
                <?php foreach ($days as $day => $orders): ?>
                    <section>
                        <h2 class="orders-page__heading"><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></h2>
                        <ol class="panel-list">
                            <?php
                            foreach ($orders as $order) {
                                $row = [
                                    'title' => $order['time'] . "\u{2002}" . $order['plate'] . ' · ' . $order['service'],
                                    'value' => $order['amount'],
                                    'meta' => $order['client'] . ' · ' . $order['car'],
                                    'url' => $order['estimateUrl'],
                                    'status' => $order['status'],
                                    'statusLabel' => $order['statusLabel'],
                                    'current' => false,
                                ];
                                require __DIR__ . '/partials/panel-row.html.php';
                            }
                            ?>
                        </ol>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
