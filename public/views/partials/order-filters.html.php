<?php
// Zakładki filtrów zleceń (tablica i lista zleceń). Oczekuje $orderFilters: label, count, url, current, visibility.
?>
<nav class="orders__filters" aria-label="Filtr zleceń">
    <ul>
        <?php foreach ($orderFilters as $filter): ?>
            <li class="orders__filter orders__filter--<?= htmlspecialchars($filter['visibility'], ENT_QUOTES, 'UTF-8') ?>">
                <a href="<?= htmlspecialchars($filter['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $filter['current'] ? ' aria-current="true"' : '' ?>>
                    <?= htmlspecialchars($filter['label'], ENT_QUOTES, 'UTF-8') ?>
                    <span class="orders__count"><?= (int) $filter['count'] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
