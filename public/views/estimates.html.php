<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/estimates.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main>
        <div class="panel-head">
            <div class="panel-head__intro">
                <h1 class="panel-title">Kosztorysy</h1>
                <p class="panel-head__summary"><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <?php if ($estimate === null): ?>
            <p>Brak kosztorysów.</p>
        <?php else: ?>
            <div class="split<?= $isOpen ? ' split--open' : '' ?>">
                <nav class="split__list estimate-groups" aria-label="Lista kosztorysów">
                    <?php foreach ($estimateGroups as $group): ?>
                        <section>
                            <h2 class="order__label"><?= htmlspecialchars($group['heading'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <ol class="panel-list">
                                <?php
                                foreach ($group['rows'] as $row) {
                                    require __DIR__ . '/partials/panel-row.html.php';
                                }
                                ?>
                            </ol>
                        </section>
                    <?php endforeach; ?>
                </nav>

                <article class="split__detail" aria-labelledby="estimate-heading">
                    <?php $backUrl = '/estimates'; $backLabel = 'Wszystkie kosztorysy'; require __DIR__ . '/partials/split-back.html.php'; ?>

                    <div class="order__heading">
                        <h2 class="order__title" id="estimate-heading"><?= htmlspecialchars($order['number'] . ' · ' . $order['plate'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="order__meta">
                            <?= htmlspecialchars($order['car'] . ' · ' . $order['service'], ENT_QUOTES, 'UTF-8') ?> ·
                            <a href="<?= htmlspecialchars($order['boardUrl'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="visually-hidden">Tablica dnia </span><?= htmlspecialchars($order['date'] . ', ' . $order['time'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </p>
                    </div>

                    <p class="estimate__client">
                        <a href="<?= htmlspecialchars($order['clientUrl'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($order['client'], ENT_QUOTES, 'UTF-8') ?></a>
                        <a href="tel:<?= htmlspecialchars($dial, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($clientPhone, ENT_QUOTES, 'UTF-8') ?></a>
                    </p>

                    <div class="estimate__state">
                        <p class="status status--<?= htmlspecialchars($estimate['state'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($estimate['stateLabel'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="order__meta"><?= htmlspecialchars($estimate['updated'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <?php if ($estimate['note'] !== ''): ?>
                        <blockquote class="order__issue">
                            <p><?= htmlspecialchars($estimate['note'], ENT_QUOTES, 'UTF-8') ?></p>
                        </blockquote>
                    <?php endif; ?>

                    <table class="estimate__table">
                        <thead>
                            <tr>
                                <th scope="col">Pozycja</th>
                                <th scope="col">Kwota brutto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estimate['items']['agreed'] as $item): ?>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></th>
                                    <td><?= htmlspecialchars($item['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="estimate__total">
                                <th scope="row">Razem</th>
                                <td><?= htmlspecialchars($estimate['total'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <?php foreach ($estimate['items']['pending'] as $item): ?>
                                <tr class="estimate__extra">
                                    <th scope="row"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>, czeka na zgodę</th>
                                    <td><?= htmlspecialchars($item['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($estimate['totalWithExtra'] !== null): ?>
                                <tr class="estimate__extra">
                                    <th scope="row">Razem po zgodzie</th>
                                    <td><?= htmlspecialchars($estimate['totalWithExtra'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($estimate['items']['declined'] as $item): ?>
                                <tr class="estimate__extra">
                                    <th scope="row"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>, klient odmówił</th>
                                    <td><?= htmlspecialchars($item['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if ($estimate['action'] !== null): ?>
                        <button class="button button--dark estimate__action" type="button" disabled><?= htmlspecialchars($estimate['action'], ENT_QUOTES, 'UTF-8') ?></button>
                    <?php endif; ?>
                </article>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
