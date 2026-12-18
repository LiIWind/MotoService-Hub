<?php
// Dwuwierszowy wiersz listy w panelu (.panel-list). Oczekuje $row:
// title, value, meta, url (null = wiersz bez linku), status i statusLabel (null = bez statusu), current.
?>
<li class="panel-list__item">
    <a class="panel-list__link"<?= $row['url'] !== null ? ' href="' . htmlspecialchars($row['url'], ENT_QUOTES, 'UTF-8') . '"' : '' ?><?= $row['current'] ? ' aria-current="true"' : '' ?>>
        <p class="panel-list__main">
            <span><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="panel-list__value"><?= htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8') ?></span>
        </p>
        <p class="panel-list__meta">
            <span><?= htmlspecialchars($row['meta'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($row['status'] !== null): ?>
                <span class="status status--<?= htmlspecialchars(str_replace('_', '-', $row['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['statusLabel'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </p>
    </a>
</li>
