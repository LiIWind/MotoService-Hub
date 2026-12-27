<?php

declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use RuntimeException;

final class ClientRequestException extends RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(int $status, private readonly array $errors = [])
    {
        if (!in_array($status, [404, 409, 422], true)) {
            throw new InvalidArgumentException('Nieprawidłowy status żądania klienta.');
        }
        parent::__construct('Nie można zrealizować żądania klienta.', $status);
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
