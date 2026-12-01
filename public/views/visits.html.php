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

    <!-- Pasek ekranu wizyty na telefonie, zamiast nawigacji serwisu (prototyp Mobile 04) -->
    <nav class="visit-appbar" aria-label="Wizyta">
        <a class="visit-appbar__back" href="/" aria-label="Wróć">
            <svg class="icon" width="24" height="24" aria-hidden="true" focusable="false"><use href="/images/icons.svg#chevron-left"></use></svg>
        </a>
        <p class="visit-appbar__title">Wizyta <?= htmlspecialchars($visitNumber, ENT_QUOTES, 'UTF-8') ?></p>
        <?php $themeTogglePlace = 'visit-appbar'; require __DIR__ . '/partials/theme-toggle.html.php'; ?>
    </nav>

    <main class="visit">
        <div class="visit__intro">
            <h1 class="visit__title">
                <span class="text-wide">Corolla czeka na Twoją decyzję</span>
                <span class="text-phone">Wymienić tarcze za 410,00&nbsp;zł?</span>
            </h1>
            <p class="visit__lead">Mechanik zatrzymał pracę na stanowisku 2 o 10:25 i pyta o wymianę tarcz. Bez Twojej zgody skończy tylko klocki.</p>
        </div>

        <div class="visit__board">
            <section class="visit-decision" aria-label="Pytanie mechanika">
                <figure class="visit-decision__quote">
                    <figcaption class="visit-decision__author">
                        <?= htmlspecialchars($mechanicQuestion['author'], ENT_QUOTES, 'UTF-8') ?> ·
                        <time datetime="<?= htmlspecialchars($mechanicQuestion['datetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mechanicQuestion['time'], ENT_QUOTES, 'UTF-8') ?></time>
                    </figcaption>
                    <blockquote class="visit-decision__text">
                        <p>
                            <span class="text-wide"><?= htmlspecialchars($mechanicQuestion['quote'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-phone"><?= htmlspecialchars($mechanicQuestion['quoteShort'], ENT_QUOTES, 'UTF-8') ?></span>
                        </p>
                    </blockquote>
                </figure>
                <img
                    class="visit-decision__photo"
                    src="<?= htmlspecialchars($mechanicQuestion['photo']['src'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($mechanicQuestion['photo']['alt'], ENT_QUOTES, 'UTF-8') ?>"
                    width="668"
                    height="1000"
                >
                <form class="visit-decision__form" action="/visits" method="post">
                    <p class="visit-decision__cost"><?= htmlspecialchars($mechanicQuestion['costLine'], ENT_QUOTES, 'UTF-8') ?></p>
                    <dl class="visit-decision__totals">
                        <?php foreach ($mechanicQuestion['totals'] as $total): ?>
                            <div class="visit-decision__total<?= $total['emphasis'] ? ' visit-decision__total--strong' : '' ?>">
                                <dt><?= htmlspecialchars($total['label'], ENT_QUOTES, 'UTF-8') ?></dt>
                                <dd><?= htmlspecialchars($total['amount'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <div class="visit-decision__actions">
                        <!-- TODO: Odblokować po dodaniu trasy POST /visits i warstwy modelu -->
                        <button class="button" type="submit" name="decision" value="accept" disabled>
                            <span class="text-wide"><?= htmlspecialchars($mechanicQuestion['acceptLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-phone"><?= htmlspecialchars($mechanicQuestion['acceptLabelShort'], ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                        <button class="button button--outline" type="submit" name="decision" value="decline" disabled><?= htmlspecialchars($mechanicQuestion['declineLabel'], ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </form>
            </section>

            <figure class="visit-photo">
                <img
                    class="visit-photo__image"
                    src="<?= htmlspecialchars($mechanicQuestion['photo']['src'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($mechanicQuestion['photo']['alt'], ENT_QUOTES, 'UTF-8') ?>"
                    width="668"
                    height="1000"
                >
                <figcaption class="visit-photo__caption"><?= htmlspecialchars($mechanicQuestion['photo']['caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
            </figure>

            <section class="visit-progress" aria-labelledby="status-heading">
                <h2 class="visually-hidden" id="status-heading">Status naprawy</h2>
                <ol class="visit-progress__list">
                    <?php foreach ($statusSteps as $step): ?>
                        <li class="visit-progress__step"<?= $step['current'] ? ' aria-current="step"' : '' ?>>
                            <h3 class="visit-progress__title"><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="visit-progress__detail">
                                <span class="text-wide"><?= htmlspecialchars($step['detail'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="text-phone"><?= htmlspecialchars($step['detailShort'], ENT_QUOTES, 'UTF-8') ?></span>
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>

            <section class="visit-estimate" aria-labelledby="estimate-heading">
                <h2 class="visit-estimate__heading" id="estimate-heading">Kosztorys</h2>
                <table class="visit-estimate__table">
                    <tbody>
                        <?php foreach ($estimate as $row): ?>
                            <tr class="visit-estimate__row visit-estimate__row--<?= htmlspecialchars($row['kind'], ENT_QUOTES, 'UTF-8') ?>">
                                <th scope="row"><?= htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= htmlspecialchars($row['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <article class="visit-email" aria-labelledby="email-heading">
                <p class="visit-email__meta">Ostatni e-mail · <?= htmlspecialchars($lastEmail['sentAt'], ENT_QUOTES, 'UTF-8') ?></p>
                <h2 class="visit-email__subject" id="email-heading"><?= htmlspecialchars($lastEmail['subject'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="visit-email__body"><?= htmlspecialchars($lastEmail['body'], ENT_QUOTES, 'UTF-8') ?></p>
            </article>

            <section class="visit-history" aria-labelledby="history-heading">
                <h2 class="visit-history__heading" id="history-heading">Historia serwisowa</h2>
                <div class="visit-history__scroll" role="region" aria-labelledby="history-heading" tabindex="0">
                <table class="visit-history__table">
                    <thead>
                        <tr>
                            <th scope="col">Data</th>
                            <th scope="col">Usługa</th>
                            <th scope="col">Mechanik</th>
                            <th scope="col">Status</th>
                            <th scope="col">Koszt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($serviceHistory as $visit): ?>
                            <tr class="visit-history__row">
                                <td><time datetime="<?= htmlspecialchars($visit['datetime'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($visit['date'], ENT_QUOTES, 'UTF-8') ?></time></td>
                                <td class="visit-history__service"><?= htmlspecialchars($visit['service'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($visit['mechanic'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="status status--<?= htmlspecialchars(str_replace('_', '-', $visit['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($visit['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="visit-history__cost"><?= htmlspecialchars($visit['cost'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
