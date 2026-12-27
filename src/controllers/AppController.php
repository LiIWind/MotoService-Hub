<?php

declare(strict_types=1);

namespace App\Controller;

abstract class AppController
{
    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    // Twarde spacje trzymają kwotę z walutą w jednej linii.
    protected function formatMoney(int $grosze, bool $showZeroGrosze = true): string
    {
        $decimals = $showZeroGrosze || $grosze % 100 !== 0 ? 2 : 0;

        return number_format($grosze / 100, $decimals, ',', "\u{00A0}") . "\u{00A0}zł";
    }

    // Liczba z odmienionym rzeczownikiem: 1 auto, 3 auta, 12 aut.
    protected function pluralize(int $count, string $one, string $few, string $many): string
    {
        $lastDigit = $count % 10;
        $isTeen = intdiv($count % 100, 10) === 1;

        $noun = match (true) {
            $count === 1 => $one,
            !$isTeen && $lastDigit >= 2 && $lastDigit <= 4 => $few,
            default => $many,
        };

        return $count . ' ' . $noun;
    }

    protected function positiveId(mixed $value): ?int
    {
        if (!is_string($value) || !preg_match('/\A[0-9]+\z/', $value)) {
            return null;
        }

        return filter_var(ltrim($value, '0'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) ?: null;
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    protected function renderNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
        ]);
    }
}
