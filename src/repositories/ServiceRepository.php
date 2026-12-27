<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Service;
use PDO;
use PDOException;
use PDOStatement;

final class ServiceRepository
{
    private const SELECT_SERVICE = 'SELECT id, name, short_name, description, station_type,
                                          base_price, duration_minutes, is_featured
                                   FROM services';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<Service> */
    public function findAll(): array
    {
        try {
            $statement = $this->pdo->prepare(self::SELECT_SERVICE . ' ORDER BY name, id');
            $statement->execute();

            return array_map($this->mapRowToService(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać usług.', previous: $exception);
        }
    }

    /** @return list<Service> */
    public function findFeatured(int $limit): array
    {
        try {
            $statement = $this->pdo->prepare(self::SELECT_SERVICE . ' WHERE is_featured ORDER BY id LIMIT :limit');
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();

            return array_map($this->mapRowToService(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać wyróżnionych usług.', previous: $exception);
        }
    }

    public function findById(int $id): ?Service
    {
        return $this->fetchService($id, false);
    }

    public function findForBooking(int $id): ?Service
    {
        return $this->fetchService($id, true);
    }

    private function fetchService(int $id, bool $forBooking): ?Service
    {
        try {
            $lock = $forBooking ? ' FOR SHARE' : '';
            $statement = $this->pdo->prepare(self::SELECT_SERVICE . ' WHERE id = :id' . $lock);
            $statement->execute(['id' => $id]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : $this->mapRowToService($row);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać usługi.', previous: $exception);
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

    public function create(Service $service): int
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                INSERT INTO services (name, short_name, description, station_type, base_price, duration_minutes, is_featured)
                VALUES (:name, :short_name, :description, :station_type, :base_price, :duration_minutes, :is_featured)
                RETURNING id
                SQL);
            $this->bindService($statement, $service);
            $statement->execute();

            return (int) $statement->fetchColumn();
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się dodać usługi.', previous: $exception);
        }
    }

    public function update(Service $service): bool
    {
        $id = $service->getId();
        if ($id === null) {
            throw new \InvalidArgumentException('Edycja usługi wymaga identyfikatora.');
        }

        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                UPDATE services
                SET name = :name, short_name = :short_name, description = :description,
                    station_type = :station_type, base_price = :base_price,
                    duration_minutes = :duration_minutes, is_featured = :is_featured
                WHERE id = :id
                SQL);
            $this->bindService($statement, $service);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            return $statement->rowCount() === 1;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zmienić usługi.', previous: $exception);
        }
    }

    public function delete(int $id): bool
    {
        try {
            $statement = $this->pdo->prepare('DELETE FROM services WHERE id = :id');
            $statement->execute(['id' => $id]);

            return $statement->rowCount() === 1;
        } catch (PDOException $exception) {
            $message = $exception->getCode() === '23503'
                ? 'Nie można usunąć usługi przypisanej do zlecenia.'
                : 'Nie udało się usunąć usługi.';

            throw new DatabaseException($message, previous: $exception);
        }
    }

    private function bindService(PDOStatement $statement, Service $service): void
    {
        $statement->bindValue(':name', $service->getName());
        $statement->bindValue(':short_name', $service->getShortName());
        $statement->bindValue(':description', $service->getDescription());
        $statement->bindValue(':station_type', $service->getStationType());
        $statement->bindValue(':base_price', $service->getBasePriceInGrosze(), PDO::PARAM_INT);
        $statement->bindValue(':duration_minutes', $service->getDurationMinutes(), PDO::PARAM_INT);
        $statement->bindValue(':is_featured', $service->isFeatured(), PDO::PARAM_BOOL);
    }

    private function mapRowToService(array $row): Service
    {
        return new Service(
            name: $row['name'],
            shortName: $row['short_name'],
            description: $row['description'],
            stationType: $row['station_type'],
            basePriceInGrosze: (int) $row['base_price'],
            durationMinutes: (int) $row['duration_minutes'],
            isFeatured: (bool) $row['is_featured'],
            id: (int) $row['id'],
        );
    }
}
