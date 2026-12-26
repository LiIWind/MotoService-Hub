<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/theme.js" defer></script>
</head>
<body class="error-page">
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>
    <main class="site-main">
        <h1 class="page-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="error-lead">
            <?php if ($status === 403): ?>
                Formularz wygasł lub nie masz uprawnień do tej operacji.
            <?php endif; ?>
            <a class="text-link" href="/login">Przejdź do logowania lub swojego konta</a>
        </p>
    </main>
    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
