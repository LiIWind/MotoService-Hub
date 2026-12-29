<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

final class SessionService
{
    public function __construct(bool $https)
    {
        $started = session_start([
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'use_cookies' => 1,
            'cookie_path' => '/',
            'cookie_httponly' => true,
            'cookie_secure' => $https,
            'cookie_samesite' => 'Lax',
        ]);
        if (!$started) {
            throw new RuntimeException('Nie udało się rozpocząć sesji.');
        }
        header('Cache-Control: no-store');
    }

    public function userId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function verifyCsrfToken(mixed $token): void
    {
        if (!is_string($token) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
            throw new AccessDenied(403);
        }
    }

    public function authVersion(): ?int
    {
        return $_SESSION['auth_version'] ?? null;
    }

    public function signIn(int $userId, int $authVersion): void
    {
        $this->reset();
        $_SESSION['user_id'] = $userId;
        $_SESSION['auth_version'] = $authVersion;
    }

    // Po utracie dostępu pozostaje nowa anonimowa sesja dla formularza logowania.
    public function reset(): void
    {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Nie udało się odnowić sesji.');
        }
        $this->csrfToken();
    }

    public function markRegistration(): void
    {
        $_SESSION['registered'] = true;
    }

    // Po konflikcie GET zmienia dzień wizyty. Opis zostaje po stronie serwera.
    public function rememberIssue(int $carId, int $serviceId, string $issue): string
    {
        $key = bin2hex(random_bytes(16));
        $_SESSION['reservationRetry'] = compact('key', 'carId', 'serviceId', 'issue');

        return $key;
    }

    public function previousIssue(string $key, int $carId, int $serviceId): ?string
    {
        $retry = $_SESSION['reservationRetry'] ?? null;
        if ($retry === null || $retry['carId'] !== $carId || $retry['serviceId'] !== $serviceId
            || !hash_equals($retry['key'], $key)) {
            return null;
        }

        return $retry['issue'];
    }

    public function forgetIssue(): void
    {
        unset($_SESSION['reservationRetry']);
    }

    public function consumeRegistration(): bool
    {
        $registered = $_SESSION['registered'] ?? false;
        unset($_SESSION['registered']);

        return $registered;
    }

    public function logout(): void
    {
        $_SESSION = [];
        $options = session_get_cookie_params();
        unset($options['lifetime']);
        setcookie(session_name(), '', ['expires' => time() - 3600] + $options);
        session_destroy();
    }
}
