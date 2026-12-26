<?php declare(strict_types=1); ?>
<fieldset class="order__statuses">
    <legend class="order__legend">Status</legend>
    <?php foreach ($statusLabels as $value => $label): ?>
        <label class="order__option">
            <input type="radio" name="status" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"<?= $value === $statusOrder['status'] ? ' checked' : '' ?>>
            <span class="status status--<?= htmlspecialchars(str_replace('_', '-', $value), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($value === $statusOrder['status']): ?>
                <small class="order__note">
                    obecny<?php if (isset($statusOrder['since'])): ?>, od <?= htmlspecialchars($statusOrder['since'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                </small>
            <?php endif; ?>
        </label>
    <?php endforeach; ?>
</fieldset>
