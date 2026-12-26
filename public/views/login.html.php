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
<body class="auth-page">
    <?php require __DIR__ . '/partials/client-header.html.php'; ?>

    <main class="auth">
        <?php
        $authPhoto = ['src' => '/images/workshop-archive.jpg', 'width' => 1000, 'height' => 745, 'caption' => 'Hala napraw, 1943'];
        require __DIR__ . '/partials/auth-photo.html.php';
        ?>

        <section class="auth__side" aria-labelledby="login-heading">
            <h1 class="auth__title" id="login-heading">Zaloguj się</h1>
            <p class="auth__lead">Status naprawy, historia wizyt i rezerwacje w jednym miejscu.</p>

            <form class="auth__form" action="/login" method="post">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="field">
                    <label class="field__label" for="login-email">E-mail</label>
                    <span class="field__box"><input class="field__input" id="login-email" type="email" name="email" autocomplete="email" required></span>
                </div>

                <div class="field">
                    <label class="field__label" for="login-password">Hasło</label>
                    <span class="field__box"><input class="field__input" id="login-password" type="password" name="password" autocomplete="current-password" required></span>
                </div>

                <button class="button auth__submit" type="submit">Zaloguj się</button>
            </form>

            <p class="auth__switch">Pierwszy raz u nas? <a class="auth__switch-link" href="/register">Załóż konto</a></p>
        </section>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
