<?php // Przebieg naprawy w czterech etapach (Moje wizyty, podsumowanie rezerwacji); widok przekazuje $statusSteps z kontrolera ?>
<section class="visit-progress" aria-labelledby="status-heading">
    <h2 class="visually-hidden" id="status-heading">Status naprawy</h2>
    <ol class="visit-progress__list">
        <?php foreach ($statusSteps as $step): ?>
            <li class="visit-progress__step"<?= $step['current'] ? ' aria-current="step"' : '' ?>>
                <h3 class="visit-progress__title"><?= htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="visit-progress__detail">
                    <span class="text-wide"><?= htmlspecialchars($step['detail'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-phone"><?= htmlspecialchars($step['detailShort'], ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
