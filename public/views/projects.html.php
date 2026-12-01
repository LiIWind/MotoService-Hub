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
<body>
    <?php $themeTogglePlace = 'floating'; require __DIR__ . '/partials/theme-toggle.html.php'; ?>

    <main>
        <h1>Strona do prezentacji listy wszystkich projektów</h1>
        <!-- TODO: Lista projektów wyświetlona w pętli -->
    </main>
</body>
</html>