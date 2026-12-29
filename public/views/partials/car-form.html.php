<?php
declare(strict_types=1);

$carFields = [
    'plate' => 'Numer rejestracyjny',
    'make' => 'Marka',
    'model' => 'Model',
    'productionYear' => 'Rok produkcji',
    'mileage' => 'Przebieg (km)',
];
?>
<details class="car-entry"<?= !$car || $carErrors ? ' open' : '' ?>>
    <summary>Dodaj auto</summary>
    <form data-car-form class="car-form" action="/reservation/car" method="post" data-validate="car">
        <input type="hidden" name="csrfToken" value="<?= htmlspecialchars((string) $logoutToken, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($service): ?>
            <input type="hidden" name="serviceId" value="<?= htmlspecialchars((string) $service->getId(), ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <?php if ($day !== null): ?>
            <input type="hidden" name="day" value="<?= htmlspecialchars((string) $day, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <?php if ($carErrors): ?>
            <p class="field__error" data-validation-summary role="alert">
                Nie dodano auta. <?= htmlspecialchars(($carErrors['serviceId'] ?? $carErrors['day'] ?? 'Sprawdź zaznaczone pola.'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <?php foreach ($carFields as $name => $label): ?>
            <div class="field">
                <label class="field__label" for="car-<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></label>
                <input class="field__input" id="car-<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>" required
                    value="<?= htmlspecialchars(($carValues[$name] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    <?php if ($name === 'productionYear'): ?>
                        type="text" inputmode="numeric" pattern="[0-9]+" placeholder="1900–2100"
                    <?php elseif ($name === 'mileage'): ?>
                        type="text" inputmode="numeric" pattern="[0-9]+"
                    <?php else: ?>
                        type="text"<?= $name === 'plate' ? '' : ' maxlength="60"' ?>
                    <?php endif; ?>
                    <?php if (isset($carErrors[$name])): ?>
                        aria-invalid="true" aria-describedby="error-<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>"
                    <?php endif; ?>
                >
                <?php if (isset($carErrors[$name])): ?>
                    <p class="field__error" id="error-<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $carErrors[$name], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="button" type="submit">Zapisz auto</button>
    </form>
</details>
