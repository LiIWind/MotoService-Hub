<?php
declare(strict_types=1);

// Etapy rezerwacji. Widok ustawia $currentStep (1–3) tuż przed dołączeniem; wcześniejsze etapy są linkami,
// bieżący ma podkreślenie i aria-current, późniejsze to zwykły tekst.
$reservationSteps = [
    1 => ['label' => 'Usługa', 'href' => '/#uslugi'],
    2 => ['label' => 'Termin i opis', 'href' => '/reservation'],
    3 => ['label' => 'Podsumowanie', 'href' => null],
];
?>
<nav class="steps" aria-label="Etapy rezerwacji">
    <ol>
        <?php foreach ($reservationSteps as $number => $step): ?>
            <?php if ($number < $currentStep): ?>
                <li><a href="<?= htmlspecialchars($step['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php else: ?>
                <li<?= $number === $currentStep ? ' aria-current="step"' : '' ?>><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
<?php unset($currentStep, $reservationSteps, $number, $step); ?>
