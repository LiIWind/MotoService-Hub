<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Station;
use PDO;
use PDOException;

final class StationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<Station> */
    public function findAll(): array
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT id, number, type FROM stations ORDER BY number'
            );
            $statement->execute();

            return array_map($this->mapRowToStation(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać stanowisk.', previous: $exception);
        }
    }

    private function mapRowToStation(array $row): Station
    {
        return new Station(
            number: (int) $row['number'],
            type: $row['type'],
            id: (int) $row['id'],
        );
    }
}
