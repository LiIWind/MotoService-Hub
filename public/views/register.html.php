<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/register.css">
    <script src="/js/theme.js" defer></script>
    <script type="module" src="/js/form-validation.js"></script>
</head>
<body class="auth-page">
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <main class="auth">
        <?php
        $authPhoto = ['src' => '/images/workshop-tools.jpg', 'width' => 1000, 'height' => 668, 'caption' => 'Ściana narzędzi'];
        require __DIR__ . '/partials/auth-photo.html.php';
        ?>

        <section class="auth__side" aria-labelledby="register-heading">
            <h1 class="auth__title" id="register-heading">Załóż konto</h1>
            <p class="auth__lead">Utwórz konto klienta, aby przejść do swoich wizyt.</p>

            <form class="auth__form auth__form--register" action="/register" method="post" data-validate="register">
                <?php require __DIR__ . '/partials/auth-fields.html.php'; ?>
                <button class="button auth__submit" type="submit">Załóż konto</button>
            </form>

            <p class="auth__switch">Masz już konto? <a class="auth__switch-link" href="/login">Zaloguj się</a></p>
        </section>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
