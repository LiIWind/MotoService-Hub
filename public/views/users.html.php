<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/users.css">
    <script src="/js/theme.js" defer></script>
    <script type="module" src="/js/users.js"></script>
</head>
<body class="panel-page">
    <?php require __DIR__ . '/partials/panel-nav.html.php'; ?>

    <main class="users">
        <header class="panel-head users__head">
            <div class="panel-head__intro">
                <h1 class="panel-title">Użytkownicy</h1>
                <p class="users__status" role="status"></p>
            </div>
            <button type="button" class="panel-action users__button" data-refresh disabled>
                <svg class="icon" width="18" height="18" aria-hidden="true"><use href="/images/icons.svg#refresh"></use></svg>
                Odśwież
            </button>
        </header>
        <p class="users__error" role="alert"></p>
        <noscript>Włącz JavaScript, aby przeglądać konta i zarządzać dostępem.</noscript>
        <ul class="panel-list" aria-label="Konta użytkowników" data-users></ul>

        <template data-user-row>
            <li class="panel-list__item users__row">
                <div class="users__identity">
                    <span class="users__name" data-name></span>
                    <span class="users__email" data-email></span>
                </div>
                <span class="users__role" data-role></span>
                <span class="status" data-state></span>
                <div class="users__actions" data-actions>
                    <button class="panel-action users__button" type="button" data-action="block">
                        <svg class="icon" width="18" height="18" aria-hidden="true"><use></use></svg>
                        <span data-label></span>
                    </button>
                    <button class="panel-action users__button users__button--delete" type="button" data-action="delete">
                        <svg class="icon" width="18" height="18" aria-hidden="true"><use href="/images/icons.svg#trash"></use></svg>
                        Usuń
                    </button>
                </div>
            </li>
        </template>
    </main>
</body>
</html>
