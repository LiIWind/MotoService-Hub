<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/revenue.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main class="revenue">
        <div class="revenue__head">
            <div class="revenue__intro">
                <h1 class="panel-title">Przychody · 2026</h1>
                <p class="revenue__summary">Październik zamknęliśmy na 48 920 zł: najlepszy miesiąc roku, o 5 310 zł więcej niż wrzesień.</p>
            </div>
            <div class="revenue__actions">
                <p class="revenue__source">Widok <code>v_monthly_revenue</code> · odświeżono 31.10, 14:00</p>
                <a class="panel-action" href="#">Eksportuj CSV</a>
            </div>
        </div>

        <section aria-label="Najważniejsze liczby">
            <dl class="revenue-kpis">
                <?php foreach ($kpis as $kpi): ?>
                    <div class="revenue-kpi">
                        <dt class="revenue-kpi__label">
                            <?= htmlspecialchars($kpi['label'], ENT_QUOTES, 'UTF-8') ?>
                            <small class="revenue-kpi__note"><?= htmlspecialchars($kpi['note'], ENT_QUOTES, 'UTF-8') ?></small>
                        </dt>
                        <dd class="revenue-kpi__value"><?= htmlspecialchars($kpi['value'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="revenue-chart" aria-labelledby="chart-heading">
            <h2 class="revenue__subtitle" id="chart-heading">Przychód miesięczny, zł brutto</h2>
            <figure class="revenue-chart__figure">
                <!-- Wysokość słupka i położenie podziałki: --value = kwota / maksimum osi (0–1) -->
                <ol class="revenue-chart__ticks" aria-hidden="true">
                    <?php foreach ($chartTicks as $tick): ?>
                        <li class="revenue-chart__tick" style="--value: <?= sprintf('%.3F', $tick['value'] / $chartMax) ?>"><?= htmlspecialchars($tick['label'], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ol>
                <ol class="revenue-chart__bars">
                    <?php foreach ($monthlyRevenue as $month): ?>
                        <?php
                        $hasData = $month['amount'] !== null;
                        $amountText = $hasData ? number_format($month['amount'], 0, ',', "\u{a0}") : '';
                        $description = $month['monthName'] . ': ' . ($hasData ? $amountText . "\u{a0}zł" : 'brak danych');
                        $modifier = ($month['current'] ? ' revenue-chart__month--current' : '') . ($hasData ? '' : ' revenue-chart__month--empty');
                        $valueStyle = $hasData ? sprintf(' style="--value: %.3F"', $month['amount'] / $chartMax) : '';
                        ?>
                        <li class="revenue-chart__month<?= $modifier ?>"<?= $valueStyle ?> title="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($hasData): ?>
                                <span class="revenue-chart__bar" aria-hidden="true">
                                    <?php if ($month['current']): ?>
                                        <span class="revenue-chart__value"><?= htmlspecialchars($amountText, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span class="revenue-chart__dash" aria-hidden="true">—</span>
                            <?php endif; ?>
                            <span class="revenue-chart__label" aria-hidden="true"><?= htmlspecialchars($month['month'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="visually-hidden"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <figcaption class="revenue-chart__caption">Listopad i grudzień: brak danych, miesiące jeszcze trwają.</figcaption>
            </figure>
        </section>

        <aside class="cron" id="cron" aria-labelledby="cron-heading">
            <h2 class="revenue__subtitle" id="cron-heading">Zadania CRON</h2>
            <?php foreach ($cronJobs as $job): ?>
                <article class="cron-job">
                    <h3 class="cron-job__name"><?= htmlspecialchars($job['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="cron-job__state status status--ready"><?= htmlspecialchars($job['state'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="cron-job__schedule"><?= htmlspecialchars($job['schedule'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="cron-job__last"><?= htmlspecialchars($job['lastRun'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="cron-job__next">Następne uruchomienie <?= htmlspecialchars($job['nextRun'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
            <?php endforeach; ?>
            <p class="cron__total">Anulowane przez CRON w październiku: <?= (int) $cronCancelledThisMonth ?></p>
        </aside>

        <section class="revenue-summary" aria-labelledby="summary-heading">
            <h2 class="revenue__subtitle" id="summary-heading">Zestawienie miesięczne</h2>
            <div class="revenue-summary__scroll" role="region" tabindex="0" aria-labelledby="summary-heading">
                <table class="revenue-summary__table">
                    <thead>
                        <tr>
                            <th scope="col">Miesiąc</th>
                            <th scope="col">Zlecenia</th>
                            <th scope="col">Przychód brutto</th>
                            <th scope="col">Średnia wartość</th>
                            <th scope="col">Anulowane</th>
                            <th scope="col">Zmiana m/m</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlySummary as $row): ?>
                            <tr class="revenue-summary__row">
                                <th scope="row"><?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= (int) $row['orders'] ?></td>
                                <td><?= htmlspecialchars($row['revenue'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['average'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $row['cancelled'] ?></td>
                                <td class="revenue-summary__change revenue-summary__change--<?= htmlspecialchars($row['trend'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['change'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
