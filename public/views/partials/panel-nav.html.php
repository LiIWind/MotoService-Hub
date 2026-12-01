<?php
$panelLinks = [
    'board' => ['label' => 'Tablica', 'href' => '/board'],
    'orders' => ['label' => 'Zlecenia', 'href' => '#'],
    'clients' => ['label' => 'Klienci', 'href' => '#'],
    'estimates' => ['label' => 'Kosztorysy', 'href' => '#'],
    'revenue' => ['label' => 'Przychody', 'href' => '/revenue'],
    'cron' => ['label' => 'Zadania CRON', 'href' => '/revenue#cron'],
];
$searchPlaceholder = 'Szukaj: numer rejestracyjny, klient, MS-…';
?>
<!-- Pasek boczny panelu warsztatu (od tabletu) -->
<header class="panel">
    <a class="panel__brand" href="/board">
        <img src="/images/logo.svg" alt="" width="22" height="22">
        MotoService
    </a>
    <p class="panel__workshop">Warsztat Dietla · 4 stanowiska</p>
    <nav class="panel__nav" aria-label="Panel warsztatu">
        <ul class="panel__links">
            <?php foreach ($panelLinks as $key => $link): ?>
                <li>
                    <a
                        class="panel__link"
                        href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $activePanelLink === $key ? 'aria-current="page"' : '' ?>
                    ><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <p class="panel__user">
        <span class="panel__avatar panel__avatar--<?= htmlspecialchars($panelUserKind, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"><?= htmlspecialchars($panelUserInitials, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="panel__user-name"><?= htmlspecialchars($panelUserName, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="panel__user-role"><?= htmlspecialchars($panelUserRole, ENT_QUOTES, 'UTF-8') ?></span>
    </p>
</header>

<form class="panel-search" role="search" method="get">
    <label class="visually-hidden" for="panel-search-input">Szukaj</label>
    <img class="panel-search__icon" src="/images/icon-search.svg" alt="" width="16" height="16">
    <input class="panel-search__input" id="panel-search-input" type="search" name="q" placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>">
    <kbd class="panel-search__key" aria-hidden="true">Ctrl K</kbd>
</form>

<!-- Górny pasek panelu na telefonie (prototyp Mobile 05); menu i wyszukiwarka otwierają się bez JavaScriptu -->
<header class="panel-appbar">
    <details class="panel-appbar__menu">
        <summary class="panel-appbar__button" aria-label="Menu">
            <img src="/images/icon-menu.svg" alt="" width="22" height="22">
        </summary>
        <nav class="panel-appbar__drop" aria-label="Panel warsztatu">
            <ul class="panel__links">
                <?php foreach ($panelLinks as $key => $link): ?>
                    <li>
                        <a
                            class="panel__link"
                            href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= $activePanelLink === $key ? 'aria-current="page"' : '' ?>
                        ><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </details>
    <p class="panel-appbar__title"><?= htmlspecialchars($panelScreenTitle, ENT_QUOTES, 'UTF-8') ?></p>
    <details class="panel-appbar__find">
        <summary class="panel-appbar__button" aria-label="Szukaj">
            <img src="/images/icon-search-large.svg" alt="" width="22" height="22">
        </summary>
        <form class="panel-appbar__drop" role="search" method="get">
            <label class="visually-hidden" for="panel-search-input-phone">Szukaj</label>
            <input class="panel-search__input" id="panel-search-input-phone" type="search" name="q" placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </details>
</header>
