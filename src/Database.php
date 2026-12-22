<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

final class Database
{
    public function connect(): PDO
    {
        $host = getenv('POSTGRES_HOST') ?: 'db';
        $name = $this->requiredVariable('POSTGRES_DB');
        $user = $this->requiredVariable('POSTGRES_USER');
        $password = $this->requiredVariable('POSTGRES_PASSWORD');

        try {
            return new PDO(
                "pgsql:host={$host};port=5432;dbname={$name};connect_timeout=3",
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się połączyć z bazą danych.', previous: $exception);
        }
    }

    private function requiredVariable(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new DatabaseException("Brakuje zmiennej środowiskowej {$name}.");
        }

        return $value;
    }
}
