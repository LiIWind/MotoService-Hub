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
            <p class="auth__lead">Zobaczysz status auta i dostaniesz przypomnienie dzień przed wizytą.</p>

            <form class="auth__form auth__form--register" action="/register" method="post">
                <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="field field--wide">
                    <label class="field__label" for="register-name">Imię i nazwisko</label>
                    <span class="field__box"><input class="field__input" id="register-name" type="text" name="name" autocomplete="name" required></span>
                </div>

                <div class="field">
                    <label class="field__label" for="register-email">E-mail</label>
                    <span class="field__box"><input class="field__input" id="register-email" type="email" name="email" autocomplete="email" required></span>
                </div>

                <div class="field">
                    <label class="field__label" for="register-phone">Telefon</label>
                    <span class="field__box"><input class="field__input" id="register-phone" type="tel" name="phone" autocomplete="tel" required></span>
                </div>

                <div class="field">
                    <label class="field__label" for="register-password">Hasło</label>
                    <span class="field__box"><input class="field__input" id="register-password" type="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required></span>
                    <p class="field__hint" id="password-hint">Co najmniej 8 znaków.</p>
                </div>

                <div class="field">
                    <label class="field__label" for="register-password-repeat">Powtórz hasło</label>
                    <span class="field__box"><input class="field__input" id="register-password-repeat" type="password" name="password_repeat" autocomplete="new-password" minlength="8" required></span>
                </div>

                <button class="button auth__submit" type="submit">Załóż konto</button>
            </form>

            <p class="auth__switch">Masz już konto? <a class="auth__switch-link" href="/login">Zaloguj się</a></p>
        </section>
    </main>

    <?php require __DIR__ . '/partials/client-footer.html.php'; ?>
</body>
</html>
