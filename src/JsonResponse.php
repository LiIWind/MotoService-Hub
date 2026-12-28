<?php

declare(strict_types=1);

namespace App;

final class JsonResponse
{
    public static function send(int $status, array $payload): void
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo $json;
    }

    /** @param array<string, string> $errors */
    public static function error(int $status, array $errors = []): void
    {
        $message = match ($status) {
            400 => 'Nieprawidłowa treść żądania.',
            401 => 'Zaloguj się, aby kontynuować.',
            403 => 'Brak dostępu.',
            404 => 'Nie znaleziono zasobu.',
            409 => 'Dane uległy zmianie. Odśwież widok.',
            415 => 'Wymagany jest format JSON.',
            422 => 'Sprawdź podane dane.',
            503 => 'Usługa jest chwilowo niedostępna.',
            default => 'Wystąpił błąd serwera.',
        };
        self::send($status, ['message' => $message, 'errors' => (object) $errors]);
    }

    public static function noContent(): void
    {
        http_response_code(204);
        header('Cache-Control: no-store');
    }
}
