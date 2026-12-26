<?php
declare(strict_types=1);

$panelLinks = [
    'board' => ['label' => 'Tablica', 'href' => '/board'],
    'orders' => ['label' => 'Zlecenia', 'href' => '/orders'],
    'clients' => ['label' => 'Klienci', 'href' => '/clients'],
    'estimates' => ['label' => 'Kosztorysy', 'href' => '/estimates'],
    'revenue' => ['label' => 'Przychody', 'href' => '/revenue'],
    'cron' => ['label' => 'Zadania CRON', 'href' => '/revenue#cron'],
];
$searchPlaceholder = 'Szukaj: numer rejestracyjny, klient, MS-…';
// Strona klienta lub kosztorysu należy do zakładki, ale nią nie jest, więc zamiast „page” dostaje „true”.
$currentLinkAttribute = ($isPanelSubpage ?? false) ? 'aria-current="true"' : 'aria-current="page"';
?>
<!-- Pasek boczny panelu warsztatu (od tabletu) -->
<header class="panel">
    <a class="panel__brand" href="/board">
        <img src="/images/logo.svg" alt="" width="22" height="22">
        MotoService
    </a>
    <p class="panel__workshop">Warsztat Dietla</p>
    <nav class="panel__nav" aria-label="Panel warsztatu">
        <ul class="panel__links">
            <?php foreach ($panelLinks as $key => $link): ?>
                <li>
                    <a
                        class="panel__link"
                        href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $activePanelLink === $key ? $currentLinkAttribute : '' ?>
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
    <?php if (isset($logoutToken)) { require __DIR__ . '/logout-form.html.php'; } ?>
    <?php $themeTogglePlace = 'panel-bar'; require __DIR__ . '/theme-toggle.html.php'; ?>
</header>

<form class="panel-search" role="search" method="get">
    <label class="visually-hidden" for="panel-search-input">Szukaj</label>
    <svg class="icon panel-search__icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/images/icons.svg#search"></use></svg>
    <input class="panel-search__input" id="panel-search-input" type="search" name="q" placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>">
    <kbd class="panel-search__key" aria-hidden="true">Ctrl K</kbd>
</form>

<!-- Przełącznik motywu na komputerze: w wierszu wyszukiwarki, przy prawej krawędzi -->
<?php $themeTogglePlace = 'panel-top'; require __DIR__ . '/theme-toggle.html.php'; ?>

<!-- Górny pasek panelu na telefonie (prototyp Mobile 05); menu i wyszukiwarka otwierają się bez JavaScriptu -->
<header class="panel-appbar">
    <details class="panel-appbar__menu">
        <summary class="panel-appbar__button" aria-label="Menu">
            <svg class="icon" width="22" height="22" aria-hidden="true" focusable="false"><use href="/images/icons.svg#menu"></use></svg>
        </summary>
        <nav class="panel-appbar__drop" aria-label="Panel warsztatu">
            <ul class="panel__links">
                <?php foreach ($panelLinks as $key => $link): ?>
                    <li>
                        <a
                            class="panel__link"
                            href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= $activePanelLink === $key ? $currentLinkAttribute : '' ?>
                        ><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (isset($logoutToken)) { require __DIR__ . '/logout-form.html.php'; } ?>
        </nav>
    </details>
    <p class="panel-appbar__title"><?= htmlspecialchars($panelScreenTitle, ENT_QUOTES, 'UTF-8') ?></p>
    <?php $themeTogglePlace = 'panel-appbar'; require __DIR__ . '/theme-toggle.html.php'; ?>
    <details class="panel-appbar__find">
        <summary class="panel-appbar__button" aria-label="Szukaj">
            <svg class="icon" width="22" height="22" aria-hidden="true" focusable="false"><use href="/images/icons.svg#search-large"></use></svg>
        </summary>
        <form class="panel-appbar__drop" role="search" method="get">
            <label class="visually-hidden" for="panel-search-input-phone">Szukaj</label>
            <input class="panel-search__input" id="panel-search-input-phone" type="search" name="q" placeholder="<?= htmlspecialchars($searchPlaceholder, ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </details>
</header>
