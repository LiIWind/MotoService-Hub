<?php
// Powrót ze szczegółów do listy, tam gdzie widać tylko jedno z nich (telefon i tablet). Oczekuje $backUrl i $backLabel.
?>
<a class="split__back" href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>">
    <svg class="icon" width="16" height="16" aria-hidden="true" focusable="false"><use href="/images/icons.svg#chevron-left"></use></svg>
    <?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>
</a>
