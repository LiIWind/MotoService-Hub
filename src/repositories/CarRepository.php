<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Car;
use PDO;
use PDOException;

final class CarRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<int, list<Car>> */
    public function findGroupedByClient(): array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                SELECT c.id, c.owner_id, c.plate, c.make, c.model, c.production_year, c.mileage
                FROM cars c
                JOIN users u ON u.id = c.owner_id
                WHERE u.role = 'client'
                ORDER BY c.owner_id, c.id
                SQL);
            $statement->execute();

            $byClient = [];
            while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
                $car = $this->mapRowToCar($row);
                $byClient[$car->getOwnerId()][] = $car;
            }

            return $byClient;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać aut klientów.', previous: $exception);
        }
    }

    private function mapRowToCar(array $row): Car
    {
        return new Car(
            ownerId: (int) $row['owner_id'],
            plate: $row['plate'],
            make: $row['make'],
            model: $row['model'],
            productionYear: (int) $row['production_year'],
            mileage: (int) $row['mileage'],
            id: (int) $row['id'],
        );
    }
}
