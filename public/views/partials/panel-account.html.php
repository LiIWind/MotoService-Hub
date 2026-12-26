<?php declare(strict_types=1); ?>
<p class="panel__user">
    <span class="panel__avatar panel__avatar--<?= htmlspecialchars($panelUserKind, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"><?= htmlspecialchars($panelUserInitials, ENT_QUOTES, 'UTF-8') ?></span>
    <span class="panel__user-name"><?= htmlspecialchars($panelUserName, ENT_QUOTES, 'UTF-8') ?></span>
    <span class="panel__user-role"><?= htmlspecialchars($panelUserRole, ENT_QUOTES, 'UTF-8') ?></span>
</p>
<?php require __DIR__ . '/logout-form.html.php'; ?>
