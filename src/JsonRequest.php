<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use JsonException;

final class JsonRequest
{
    public static function parse(string $contentType, string $raw): array
    {
        $type = strtolower(trim(explode(';', $contentType, 2)[0]));
        if ($type !== 'application/json') {
            throw new InvalidArgumentException('Wymagany jest format JSON.', 415);
        }

        try {
            $body = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new InvalidArgumentException('Nieprawidłowy JSON.', 400, $error);
        }
        if (!is_object($body)) {
            throw new InvalidArgumentException('Wymagany jest obiekt JSON.', 400);
        }

        return get_object_vars($body);
    }
}
