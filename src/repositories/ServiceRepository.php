<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Service;
use PDO;
use PDOException;

final class ServiceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<Service> */
    public function findFeatured(int $limit): array
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT id, name, description, station_type, base_price, duration_minutes
                 FROM services
                 WHERE is_featured
                 ORDER BY id
                 LIMIT :limit'
            );
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();

            return array_map($this->mapRowToService(...), $statement->fetchAll());
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać wyróżnionych usług.', previous: $exception);
        }
    }

    public function countAll(): int
    {
        try {
            $statement = $this->pdo->prepare('SELECT COUNT(*) FROM services');
            $statement->execute();

            return (int) $statement->fetchColumn();
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się policzyć usług.', previous: $exception);
        }
    }

    private function mapRowToService(array $row): Service
    {
        return new Service(
            name: $row['name'],
            description: $row['description'],
            stationType: $row['station_type'],
            basePriceInGrosze: (int) $row['base_price'],
            durationMinutes: (int) $row['duration_minutes'],
            id: (int) $row['id'],
        );
    }
}
