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

    public function signIn(int $userId): void
    {
        $this->reset();
        $_SESSION['user_id'] = $userId;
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
