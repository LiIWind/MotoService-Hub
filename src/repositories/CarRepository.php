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

    /** @return list<Car> */
    public function findByOwnerId(int $clientId): array
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT id, owner_id, plate, make, model, production_year, mileage
                 FROM cars WHERE owner_id = :client ORDER BY id'
            );
            $statement->execute(['client' => $clientId]);

            return array_map($this->mapRowToCar(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać aut klienta.', previous: $exception);
        }
    }

    public function lockOwned(int $carId, int $clientId): bool
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT id FROM cars WHERE id = :car_id AND owner_id = :client_id FOR UPDATE'
            );
            $statement->execute(['car_id' => $carId, 'client_id' => $clientId]);

            return $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zablokować auta.', previous: $exception);
        }
    }

    public function createForOwner(Car $car): ?int
    {
        try {
            // Starsze rejestracje mogą zawierać spacje. Nowe chroni też ograniczenie unikalności.
            $statement = $this->pdo->prepare(<<<'SQL'
                INSERT INTO cars (owner_id, plate, make, model, production_year, mileage)
                SELECT :owner, :plate, :make, :model, :year, :mileage
                WHERE NOT EXISTS (SELECT 1 FROM cars WHERE replace(plate, ' ', '') = :canonical)
                ON CONFLICT ON CONSTRAINT cars_plate_unique DO NOTHING
                RETURNING id
                SQL);
            $statement->execute([
                'owner' => $car->getOwnerId(),
                'plate' => $car->getPlate(),
                'canonical' => $car->getPlate(),
                'make' => $car->getMake(),
                'model' => $car->getModel(),
                'year' => $car->getProductionYear(),
                'mileage' => $car->getMileage(),
            ]);
            $id = $statement->fetchColumn();

            return $id === false ? null : (int) $id;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zapisać auta.', previous: $exception);
        }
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
