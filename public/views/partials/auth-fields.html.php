<?php

declare(strict_types=1);

$registration = $activeNav === 'register';
$fields = [
    'name' => ['Imię i nazwisko', 'text', 'name'],
    'email' => ['E-mail', 'email', 'email'],
    'phone' => ['Telefon', 'tel', 'tel'],
    'password' => ['Hasło', 'password', $registration ? 'new-password' : 'current-password'],
    'password_repeat' => ['Powtórz hasło', 'password', 'new-password'],
];
if (!$registration) {
    unset($fields['name'], $fields['phone'], $fields['password_repeat']);
}
?>
<input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($errors): ?>
    <p class="auth__error" data-validation-summary role="alert">Popraw zaznaczone pola i wyślij formularz ponownie.</p>
<?php elseif ($invalidLogin): ?>
    <p class="auth__error" role="alert">Nieprawidłowy e-mail lub hasło</p>
<?php elseif ($registered): ?>
    <p class="auth__notice" role="status">Możesz teraz spróbować się zalogować. Jeśli konto już istniało, użyj dotychczasowego hasła.</p>
<?php endif; ?>

<?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
    <?php
    $id = $activeNav . '-' . str_replace('_', '-', $name);
    $passwordHint = $registration && $name === 'password';
    ?>
    <div class="field<?= $name === 'name' ? ' field--wide' : '' ?>">
        <label class="field__label" for="<?= $id ?>"><?= $label ?></label>
        <span class="field__box">
            <input class="field__input" id="<?= $id ?>" type="<?= $type ?>" name="<?= $name ?>"
                   autocomplete="<?= $autocomplete ?>" required
                <?php if ($type !== 'password'): ?>
                   value="<?= htmlspecialchars($values[$name] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                <?php elseif ($registration): ?>
                   minlength="8"
                <?php endif; ?>
                <?php if (isset($errors[$name])): ?>
                   aria-invalid="true" aria-describedby="<?= $id ?>-error<?= $passwordHint ? ' password-hint' : '' ?>"
                <?php elseif ($passwordHint): ?>
                   aria-describedby="password-hint"
                <?php endif; ?>
            >
        </span>
        <?php if (isset($errors[$name])): ?>
            <p class="field__error" id="<?= $id ?>-error"><?= htmlspecialchars($errors[$name], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($passwordHint): ?>
            <p class="field__hint" id="password-hint">Co najmniej 8 znaków.</p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
